<?php
/**
 * Configuration file for Qgenda Scheduler
 * Copy this file to config.php and update with your actual values
 */

return [
    // Qgenda API Configuration
    'qgenda' => [
        'base_url' => 'https://api.qgenda.com',
        'email' => '', // Your Qgenda login email
        'password' => '', // Your Qgenda password
        'company_key' => '', // Your company key
        'timeout' => 30, // API timeout in seconds
    ],
    
    // Email Configuration
    'email' => [
        'smtp_host' => 'smtp.gmail.com', // Change to your SMTP server
        'smtp_port' => 587,
        'smtp_username' => '', // Your email username
        'smtp_password' => '', // Your email password or app password
        'smtp_encryption' => 'tls', // tls or ssl
        'from_email' => '', // From email address
        'from_name' => 'Radiology Scheduler', // From name
        'subject_template' => 'Contrast Coverage Assignment - {date}',
    ],
    
    // Application Configuration
    'app' => [
        'timezone' => 'America/Los_Angeles', // Pacific Time
        'log_level' => 'INFO', // DEBUG, INFO, WARNING, ERROR
        'max_log_files' => 30, // Keep logs for 30 days
        'schedule_time' => '06:00', // Time to run daily (24-hour format)
    ],
    
    // Contrast Coverage Configuration
    'coverage' => [
        'contrast_keywords' => [
            'contrast',
            'CT with contrast',
            'MR with contrast',
            'contrast study',
            'IV contrast',
        ],
        'locations' => [
            // Add your facility locations
            'Main Hospital',
            'Outpatient Center',
            'Emergency Department',
        ],
    ],
    
    // Security
    'security' => [
        'max_retry_attempts' => 3,
        'api_rate_limit_delay' => 1, // seconds between API calls
        'enable_ssl_verification' => true,
    ],
];
