<?php

/**
 * Logger Class
 * Handles application logging with rotation and level filtering
 */
class Logger
{
    const DEBUG = 'DEBUG';
    const INFO = 'INFO';
    const WARNING = 'WARNING';
    const ERROR = 'ERROR';
    
    private $logFile;
    private $logLevel;
    private $maxLogFiles;
    private $logDir;
    
    private $logLevels = [
        self::DEBUG => 0,
        self::INFO => 1,
        self::WARNING => 2,
        self::ERROR => 3,
    ];

    public function __construct($config)
    {
        $this->logLevel = $config['app']['log_level'] ?? self::INFO;
        $this->maxLogFiles = $config['app']['max_log_files'] ?? 30;
        $this->logDir = __DIR__ . '/../logs';
        
        // Ensure logs directory exists
        if (!is_dir($this->logDir)) {
            mkdir($this->logDir, 0755, true);
        }
        
        // Set current log file
        $this->logFile = $this->logDir . '/scheduler_' . date('Y-m-d') . '.log';
        
        // Clean old log files
        $this->cleanOldLogs();
    }

    /**
     * Log debug message
     */
    public function debug($message, $context = [])
    {
        $this->log(self::DEBUG, $message, $context);
    }

    /**
     * Log info message
     */
    public function info($message, $context = [])
    {
        $this->log(self::INFO, $message, $context);
    }

    /**
     * Log warning message
     */
    public function warning($message, $context = [])
    {
        $this->log(self::WARNING, $message, $context);
    }

    /**
     * Log error message
     */
    public function error($message, $context = [])
    {
        $this->log(self::ERROR, $message, $context);
    }

    /**
     * Log message with level
     */
    private function log($level, $message, $context = [])
    {
        // Check if message should be logged based on level
        if ($this->logLevels[$level] < $this->logLevels[$this->logLevel]) {
            return;
        }
        
        // Prepare log entry
        $timestamp = date('Y-m-d H:i:s T');
        $contextStr = !empty($context) ? ' ' . json_encode($context) : '';
        $logEntry = "[{$timestamp}] {$level}: {$message}{$contextStr}" . PHP_EOL;
        
        // Write to log file
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // Also output to console if running in CLI
        if (php_sapi_name() === 'cli') {
            echo $logEntry;
        }
    }

    /**
     * Clean old log files
     */
    private function cleanOldLogs()
    {
        $files = glob($this->logDir . '/scheduler_*.log');
        
        if (count($files) <= $this->maxLogFiles) {
            return;
        }
        
        // Sort files by modification time (oldest first)
        usort($files, function($a, $b) {
            return filemtime($a) - filemtime($b);
        });
        
        // Remove oldest files
        $filesToRemove = array_slice($files, 0, count($files) - $this->maxLogFiles);
        foreach ($filesToRemove as $file) {
            unlink($file);
        }
    }

    /**
     * Get current log file path
     */
    public function getLogFile()
    {
        return $this->logFile;
    }

    /**
     * Log execution time
     */
    public function logExecutionTime($startTime, $operation = 'Operation')
    {
        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 3);
        $this->info("{$operation} completed in {$executionTime} seconds");
    }

    /**
     * Log API request
     */
    public function logApiRequest($method, $endpoint, $statusCode = null, $responseTime = null)
    {
        $message = "API Request: {$method} {$endpoint}";
        if ($statusCode !== null) {
            $message .= " - Status: {$statusCode}";
        }
        if ($responseTime !== null) {
            $message .= " - Time: {$responseTime}s";
        }
        
        $this->info($message);
    }

    /**
     * Log email sent
     */
    public function logEmailSent($recipient, $subject, $success = true)
    {
        $status = $success ? 'SUCCESS' : 'FAILED';
        $this->info("Email {$status}: To={$recipient}, Subject={$subject}");
    }
}
