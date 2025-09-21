<?php

/**
 * Qgenda Scheduler Application
 * Main script that queries Qgenda API and sends contrast coverage notifications
 */

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include required classes
require_once __DIR__ . '/src/ConfigManager.php';
require_once __DIR__ . '/src/Logger.php';
require_once __DIR__ . '/src/QgendaClient.php';
require_once __DIR__ . '/src/EmailService.php';

/**
 * Main Scheduler Class
 */
class QgendaScheduler
{
    private $config;
    private $logger;
    private $qgendaClient;
    private $emailService;
    private $startTime;

    public function __construct()
    {
        $this->startTime = microtime(true);
        
        try {
            // Initialize configuration
            $configManager = new ConfigManager();
            $this->config = $configManager->get();
            
            // Validate configuration
            $configErrors = $configManager->validate();
            if (!empty($configErrors)) {
                throw new Exception('Configuration errors: ' . implode(', ', $configErrors));
            }

            // Initialize logger
            $this->logger = new Logger($this->config);
            $this->logger->info('=== Qgenda Scheduler Starting ===');
            
            // Set timezone
            if (!empty($this->config['app']['timezone'])) {
                date_default_timezone_set($this->config['app']['timezone']);
                $this->logger->info('Timezone set to: ' . $this->config['app']['timezone']);
            }

            // Initialize services
            $this->qgendaClient = new QgendaClient($this->config, $this->logger);
            $this->emailService = new EmailService($this->config, $this->logger);
            
        } catch (Exception $e) {
            if (isset($this->logger)) {
                $this->logger->error('Initialization failed: ' . $e->getMessage());
            } else {
                echo "Fatal error during initialization: " . $e->getMessage() . "\n";
            }
            exit(1);
        }
    }

    /**
     * Main execution method
     */
    public function run()
    {
        try {
            $this->logger->info('Starting daily contrast coverage notification process');

            // Step 1: Authenticate with Qgenda
            if (!$this->authenticateQgenda()) {
                throw new Exception('Failed to authenticate with Qgenda API');
            }

            // Step 2: Get today's schedule
            $scheduleData = $this->getScheduleData();
            if (!$scheduleData) {
                throw new Exception('Failed to retrieve schedule data');
            }

            // Step 3: Filter for contrast coverage assignments
            $contrastAssignments = $this->qgendaClient->getContrastCoverage($scheduleData);
            if (empty($contrastAssignments)) {
                $this->logger->info('No contrast coverage assignments found for today');
                $this->logCompletion(true);
                return;
            }

            // Step 4: Get resident information
            $residents = $this->getResidentData();
            if (!$residents) {
                throw new Exception('Failed to retrieve resident data');
            }

            // Step 5: Send notifications
            $this->sendNotifications($contrastAssignments, $residents);

            $this->logCompletion(true);

        } catch (Exception $e) {
            $this->logger->error('Scheduler execution failed: ' . $e->getMessage());
            $this->logCompletion(false);
            exit(1);
        }
    }

    /**
     * Authenticate with Qgenda API
     */
    private function authenticateQgenda()
    {
        $this->logger->info('Authenticating with Qgenda API');
        
        $maxRetries = $this->config['security']['max_retry_attempts'];
        $attempt = 1;

        while ($attempt <= $maxRetries) {
            try {
                if ($this->qgendaClient->authenticate()) {
                    $this->logger->info('Successfully authenticated with Qgenda API');
                    return true;
                }
            } catch (Exception $e) {
                $this->logger->warning("Authentication attempt {$attempt} failed: " . $e->getMessage());
            }

            if ($attempt < $maxRetries) {
                $delay = $attempt * 2; // Progressive delay
                $this->logger->info("Retrying authentication in {$delay} seconds...");
                sleep($delay);
            }
            $attempt++;
        }

        $this->logger->error("Failed to authenticate after {$maxRetries} attempts");
        return false;
    }

    /**
     * Get schedule data for today
     */
    private function getScheduleData()
    {
        $today = date('Y-m-d');
        $this->logger->info("Retrieving schedule data for: {$today}");

        $maxRetries = $this->config['security']['max_retry_attempts'];
        $attempt = 1;

        while ($attempt <= $maxRetries) {
            try {
                $scheduleData = $this->qgendaClient->getSchedule($today);
                if ($scheduleData) {
                    $totalAssignments = isset($scheduleData['data']) ? count($scheduleData['data']) : 0;
                    $this->logger->info("Retrieved {$totalAssignments} total assignments");
                    return $scheduleData;
                }
            } catch (Exception $e) {
                $this->logger->warning("Schedule retrieval attempt {$attempt} failed: " . $e->getMessage());
            }

            if ($attempt < $maxRetries) {
                $delay = $attempt * 2;
                $this->logger->info("Retrying schedule retrieval in {$delay} seconds...");
                sleep($delay);
            }
            $attempt++;
        }

        $this->logger->error("Failed to retrieve schedule after {$maxRetries} attempts");
        return false;
    }

    /**
     * Get resident/staff data
     */
    private function getResidentData()
    {
        $this->logger->info('Retrieving resident data');

        try {
            $residents = $this->qgendaClient->getStaff();
            if ($residents && isset($residents['data'])) {
                $residentCount = count($residents['data']);
                $this->logger->info("Retrieved {$residentCount} residents");
                return $residents['data'];
            }
        } catch (Exception $e) {
            $this->logger->error("Failed to retrieve resident data: " . $e->getMessage());
        }

        return false;
    }

    /**
     * Send notifications to residents with contrast coverage
     */
    private function sendNotifications($contrastAssignments, $residents)
    {
        $this->logger->info('Processing contrast coverage notifications');

        // Create a lookup array for residents
        $residentLookup = [];
        foreach ($residents as $resident) {
            $residentId = $resident['StaffId'] ?? $resident['Id'] ?? null;
            if ($residentId) {
                $residentLookup[$residentId] = $resident;
            }
        }

        $successCount = 0;
        $failureCount = 0;
        $processedResidents = [];

        foreach ($contrastAssignments as $assignment) {
            try {
                // Get resident ID from assignment
                $residentId = $assignment['StaffId'] ?? $assignment['UserId'] ?? null;
                
                if (!$residentId) {
                    $this->logger->warning('No resident ID found in assignment: ' . json_encode($assignment));
                    $failureCount++;
                    continue;
                }

                // Skip if already processed this resident (prevent duplicates)
                if (in_array($residentId, $processedResidents)) {
                    $this->logger->info("Resident ID {$residentId} already processed, skipping duplicate assignment");
                    continue;
                }

                // Find resident data
                if (!isset($residentLookup[$residentId])) {
                    $this->logger->warning("Resident data not found for ID: {$residentId}");
                    $failureCount++;
                    continue;
                }

                $resident = $residentLookup[$residentId];
                $residentName = trim(($resident['FirstName'] ?? '') . ' ' . ($resident['LastName'] ?? ''));
                
                $this->logger->info("Processing notification for: {$residentName} (ID: {$residentId})");

                // Send notification
                if ($this->emailService->sendContrastNotification($resident, $assignment)) {
                    $successCount++;
                    $processedResidents[] = $residentId;
                } else {
                    $failureCount++;
                }

                // Rate limiting delay
                if (isset($this->config['security']['api_rate_limit_delay'])) {
                    sleep($this->config['security']['api_rate_limit_delay']);
                }

            } catch (Exception $e) {
                $this->logger->error('Error processing assignment: ' . $e->getMessage());
                $failureCount++;
            }
        }

        $this->logger->info("Notification summary - Success: {$successCount}, Failed: {$failureCount}");

        if ($failureCount > 0 && $successCount === 0) {
            throw new Exception("All email notifications failed");
        }
    }

    /**
     * Log completion summary
     */
    private function logCompletion($success)
    {
        $status = $success ? 'SUCCESS' : 'FAILED';
        $this->logger->info("=== Qgenda Scheduler Completed: {$status} ===");
        $this->logger->logExecutionTime($this->startTime, 'Full scheduler process');
        
        if ($success) {
            $this->logger->info('Next scheduled run: ' . $this->getNextRunTime());
        }
    }

    /**
     * Get next run time
     */
    private function getNextRunTime()
    {
        $scheduleTime = $this->config['app']['schedule_time'] ?? '06:00';
        $tomorrow = new DateTime('tomorrow');
        $nextRun = DateTime::createFromFormat('Y-m-d H:i', $tomorrow->format('Y-m-d') . ' ' . $scheduleTime);
        return $nextRun->format('Y-m-d H:i:s T');
    }

    /**
     * Send test email (for configuration testing)
     */
    public function testEmail($email)
    {
        $this->logger->info("Testing email configuration by sending to: {$email}");
        
        if ($this->emailService->validateConfiguration()) {
            return $this->emailService->sendTestEmail($email);
        }
        
        return false;
    }

    /**
     * Validate configuration without running the full process
     */
    public function validateConfig()
    {
        $this->logger->info('Validating application configuration');
        
        $errors = [];
        
        // Test Qgenda authentication
        $this->logger->info('Testing Qgenda API connection...');
        if (!$this->authenticateQgenda()) {
            $errors[] = 'Qgenda API authentication failed';
        }
        
        // Test email configuration
        $this->logger->info('Testing email configuration...');
        if (!$this->emailService->validateConfiguration()) {
            $errors[] = 'Email configuration validation failed';
        }
        
        if (empty($errors)) {
            $this->logger->info('Configuration validation completed successfully');
            return true;
        } else {
            $this->logger->error('Configuration validation failed: ' . implode(', ', $errors));
            return false;
        }
    }
}

// Script execution
if (php_sapi_name() === 'cli') {
    // Command line execution
    $options = getopt('', ['test-email:', 'validate-config', 'help']);
    
    if (isset($options['help'])) {
        echo "Qgenda Scheduler - Usage:\n";
        echo "  php scheduler.php                    Run daily scheduler\n";
        echo "  php scheduler.php --test-email=EMAIL Test email configuration\n";
        echo "  php scheduler.php --validate-config  Validate configuration\n";
        echo "  php scheduler.php --help             Show this help\n";
        exit(0);
    }
    
    $scheduler = new QgendaScheduler();
    
    if (isset($options['test-email'])) {
        $result = $scheduler->testEmail($options['test-email']);
        exit($result ? 0 : 1);
    }
    
    if (isset($options['validate-config'])) {
        $result = $scheduler->validateConfig();
        exit($result ? 0 : 1);
    }
    
    // Default: run scheduler
    $scheduler->run();
    
} else {
    // Web execution
    try {
        $scheduler = new QgendaScheduler();
        
        // Check for web test parameters
        if (isset($_GET['test-email']) && !empty($_GET['test-email'])) {
            $email = filter_var($_GET['test-email'], FILTER_VALIDATE_EMAIL);
            if ($email) {
                $result = $scheduler->testEmail($email);
                echo json_encode(['success' => $result, 'message' => $result ? 'Test email sent' : 'Test email failed']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid email address']);
            }
            exit;
        }
        
        if (isset($_GET['validate'])) {
            $result = $scheduler->validateConfig();
            echo json_encode(['success' => $result, 'message' => $result ? 'Configuration valid' : 'Configuration invalid']);
            exit;
        }
        
        // Default: run scheduler
        $scheduler->run();
        echo json_encode(['success' => true, 'message' => 'Scheduler completed successfully']);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
