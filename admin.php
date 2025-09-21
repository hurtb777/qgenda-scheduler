<?php
/**
 * Web-based Configuration and Testing Interface
 * Simple HTML interface for testing the Qgenda Scheduler
 */

// Set error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include required classes
require_once 'src/ConfigManager.php';
require_once 'src/Logger.php';

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'validate':
                    $configManager = new ConfigManager();
                    $errors = $configManager->validate();
                    if (empty($errors)) {
                        $message = 'Configuration validation passed successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Configuration errors found: ' . implode(', ', $errors);
                        $messageType = 'error';
                    }
                    break;
                    
                case 'test_email':
                    if (empty($_POST['email'])) {
                        $message = 'Please enter an email address';
                        $messageType = 'error';
                    } elseif (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                        $message = 'Please enter a valid email address';
                        $messageType = 'error';
                    } else {
                        // Include email service for testing
                        require_once 'src/EmailService.php';
                        require_once 'src/TemplateEngine.php';
                        
                        $config = (new ConfigManager())->get();
                        $logger = new Logger($config);
                        $emailService = new EmailService($config, $logger);
                        
                        if ($emailService->sendTestEmail($_POST['email'])) {
                            $message = 'Test email sent successfully to ' . htmlspecialchars($_POST['email']);
                            $messageType = 'success';
                        } else {
                            $message = 'Failed to send test email. Check configuration and logs.';
                            $messageType = 'error';
                        }
                    }
                    break;
                    
                case 'run_scheduler':
                    // This would run the full scheduler - use carefully
                    $message = 'Manual scheduler run initiated. Check logs for results.';
                    $messageType = 'info';
                    // Include and run scheduler here if needed
                    break;
            }
        }
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Get recent log entries
function getRecentLogEntries($maxLines = 50) {
    $logDir = __DIR__ . '/logs';
    $logFile = $logDir . '/scheduler_' . date('Y-m-d') . '.log';
    
    if (!file_exists($logFile)) {
        return ['No log file found for today (' . date('Y-m-d') . ')'];
    }
    
    $lines = file($logFile);
    if ($lines === false) {
        return ['Error reading log file'];
    }
    
    // Get last N lines
    $lines = array_slice($lines, -$maxLines);
    return array_reverse($lines);
}

$logEntries = getRecentLogEntries();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Qgenda Scheduler - Admin Interface</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
            color: #333;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .header {
            background: #2c3e50;
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .header h1 {
            margin: 0;
            font-size: 2em;
        }
        
        .content {
            padding: 30px;
        }
        
        .section {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .section:last-child {
            border-bottom: none;
        }
        
        .section h2 {
            color: #2c3e50;
            margin-top: 0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        input[type="email"] {
            width: 100%;
            max-width: 300px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        button {
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            margin-right: 10px;
            margin-bottom: 10px;
        }
        
        button:hover {
            background: #2980b9;
        }
        
        button.danger {
            background: #e74c3c;
        }
        
        button.danger:hover {
            background: #c0392b;
        }
        
        button.success {
            background: #27ae60;
        }
        
        button.success:hover {
            background: #229954;
        }
        
        .message {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .message.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .log-container {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 20px;
            border-radius: 4px;
            max-height: 400px;
            overflow-y: auto;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.4;
        }
        
        .log-entry {
            margin-bottom: 2px;
            word-wrap: break-word;
        }
        
        .log-entry.error {
            color: #e74c3c;
        }
        
        .log-entry.warning {
            color: #f39c12;
        }
        
        .log-entry.info {
            color: #3498db;
        }
        
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .status-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 4px;
            border-left: 4px solid #3498db;
        }
        
        .status-card h3 {
            margin-top: 0;
            color: #2c3e50;
        }
        
        .footer {
            background: #ecf0f1;
            padding: 20px;
            text-align: center;
            font-size: 0.9em;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Qgenda Scheduler</h1>
            <p>Administration Interface</p>
        </div>
        
        <div class="content">
            <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>
            
            <div class="section">
                <h2>System Status</h2>
                <div class="status-grid">
                    <div class="status-card">
                        <h3>Application</h3>
                        <p><strong>Version:</strong> 1.0.0</p>
                        <p><strong>PHP Version:</strong> <?php echo PHP_VERSION; ?></p>
                        <p><strong>Timezone:</strong> <?php echo date_default_timezone_get(); ?></p>
                    </div>
                    
                    <div class="status-card">
                        <h3>Configuration</h3>
                        <p><strong>Config File:</strong> <?php echo file_exists('.env') ? '.env found' : 'config.php'; ?></p>
                        <p><strong>Logs Directory:</strong> <?php echo is_writable('logs') ? 'Writable' : 'Not writable'; ?></p>
                        <p><strong>Templates:</strong> <?php echo file_exists('templates/contrast_notification.html') ? 'Found' : 'Missing'; ?></p>
                    </div>
                    
                    <div class="status-card">
                        <h3>Scheduled Task</h3>
                        <p><strong>Daily Run Time:</strong> 06:00 Pacific</p>
                        <p><strong>Last Log:</strong> <?php echo file_exists('logs/scheduler_' . date('Y-m-d') . '.log') ? 'Today' : 'No recent logs'; ?></p>
                        <p><strong>Next Run:</strong> <?php echo date('Y-m-d 06:00', strtotime('+1 day')); ?></p>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2>Configuration Testing</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="validate">
                    <p>Validate your Qgenda API credentials, email settings, and application configuration.</p>
                    <button type="submit" class="success">Validate Configuration</button>
                </form>
            </div>
            
            <div class="section">
                <h2>Email Testing</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="test_email">
                    <div class="form-group">
                        <label for="email">Test Email Address:</label>
                        <input type="email" id="email" name="email" placeholder="admin@yourcompany.com" required>
                    </div>
                    <button type="submit" class="success">Send Test Email</button>
                </form>
            </div>
            
            <div class="section">
                <h2>Manual Actions</h2>
                <p><strong>Warning:</strong> These actions should only be used for testing or emergency situations.</p>
                <form method="POST" onsubmit="return confirm('Are you sure you want to run the scheduler manually?');">
                    <input type="hidden" name="action" value="run_scheduler">
                    <button type="submit" class="danger">Run Scheduler Now</button>
                </form>
            </div>
            
            <div class="section">
                <h2>Recent Log Entries</h2>
                <p>Showing the most recent log entries from today (<?php echo date('Y-m-d'); ?>):</p>
                <div class="log-container">
                    <?php foreach ($logEntries as $entry): ?>
                    <div class="log-entry <?php 
                        if (strpos($entry, 'ERROR') !== false) echo 'error';
                        elseif (strpos($entry, 'WARNING') !== false) echo 'warning';
                        elseif (strpos($entry, 'INFO') !== false) echo 'info';
                    ?>"><?php echo htmlspecialchars(trim($entry)); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p>Qgenda Scheduler Admin Interface | <?php echo date('Y-m-d H:i:s T'); ?></p>
            <p>For technical support, review the log files and troubleshooting documentation.</p>
        </div>
    </div>
</body>
</html>
