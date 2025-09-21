<?php

/**
 * Configuration Manager
 * Handles loading and validation of application configuration
 */
class ConfigManager
{
    private $config;
    private $logger;

    public function __construct($configPath = null)
    {
        $this->loadConfiguration($configPath);
        $this->loadEnvironmentVariables();
    }

    /**
     * Load configuration from file
     */
    private function loadConfiguration($configPath = null)
    {
        if ($configPath === null) {
            $configPath = __DIR__ . '/../config/config.php';
        }

        if (!file_exists($configPath)) {
            throw new Exception("Configuration file not found: {$configPath}");
        }

        $this->config = require $configPath;
        
        if (!is_array($this->config)) {
            throw new Exception("Invalid configuration file format");
        }
    }

    /**
     * Load environment variables to override config
     */
    private function loadEnvironmentVariables()
    {
        $envFile = __DIR__ . '/../.env';
        if (file_exists($envFile)) {
            $this->loadEnvFile($envFile);
        }

        // Override config with environment variables
        $envMappings = [
            'QGENDA_EMAIL' => ['qgenda', 'email'],
            'QGENDA_PASSWORD' => ['qgenda', 'password'],
            'QGENDA_COMPANY_KEY' => ['qgenda', 'company_key'],
            'SMTP_HOST' => ['email', 'smtp_host'],
            'SMTP_PORT' => ['email', 'smtp_port'],
            'SMTP_USERNAME' => ['email', 'smtp_username'],
            'SMTP_PASSWORD' => ['email', 'smtp_password'],
            'SMTP_ENCRYPTION' => ['email', 'smtp_encryption'],
            'FROM_EMAIL' => ['email', 'from_email'],
            'FROM_NAME' => ['email', 'from_name'],
            'TIMEZONE' => ['app', 'timezone'],
            'LOG_LEVEL' => ['app', 'log_level'],
            'SCHEDULE_TIME' => ['app', 'schedule_time'],
        ];

        foreach ($envMappings as $envVar => $configPath) {
            $value = getenv($envVar);
            if ($value !== false && $value !== '') {
                $this->setConfigValue($configPath, $value);
            }
        }
    }

    /**
     * Load .env file
     */
    private function loadEnvFile($filePath)
    {
        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            $line = trim($line);
            if (strpos($line, '#') === 0) {
                continue; // Skip comments
            }
            
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value, '"\'');
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
            }
        }
    }

    /**
     * Set config value by path
     */
    private function setConfigValue($path, $value)
    {
        $config = &$this->config;
        foreach ($path as $key) {
            if (!isset($config[$key])) {
                $config[$key] = [];
            }
            if ($key === end($path)) {
                $config[$key] = $value;
            } else {
                $config = &$config[$key];
            }
        }
    }

    /**
     * Get configuration value
     */
    public function get($key = null, $default = null)
    {
        if ($key === null) {
            return $this->config;
        }

        $keys = explode('.', $key);
        $value = $this->config;

        foreach ($keys as $k) {
            if (!is_array($value) || !array_key_exists($k, $value)) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    /**
     * Validate configuration
     */
    public function validate()
    {
        $errors = [];

        // Required Qgenda configuration
        if (empty($this->get('qgenda.email'))) {
            $errors[] = 'Qgenda email is required';
        }
        if (empty($this->get('qgenda.password'))) {
            $errors[] = 'Qgenda password is required';
        }
        if (empty($this->get('qgenda.company_key'))) {
            $errors[] = 'Qgenda company key is required';
        }

        // Required email configuration
        if (empty($this->get('email.smtp_host'))) {
            $errors[] = 'SMTP host is required';
        }
        if (empty($this->get('email.smtp_port'))) {
            $errors[] = 'SMTP port is required';
        }
        if (empty($this->get('email.from_email'))) {
            $errors[] = 'From email is required';
        } elseif (!filter_var($this->get('email.from_email'), FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'From email is not valid';
        }

        // Validate timezone
        $timezone = $this->get('app.timezone');
        if ($timezone && !in_array($timezone, timezone_identifiers_list())) {
            $errors[] = "Invalid timezone: {$timezone}";
        }

        // Validate log level
        $logLevel = $this->get('app.log_level');
        $validLogLevels = ['DEBUG', 'INFO', 'WARNING', 'ERROR'];
        if ($logLevel && !in_array($logLevel, $validLogLevels)) {
            $errors[] = "Invalid log level: {$logLevel}";
        }

        return $errors;
    }

    /**
     * Check if running in debug mode
     */
    public function isDebug()
    {
        return $this->get('app.log_level') === 'DEBUG';
    }

    /**
     * Get timezone object
     */
    public function getTimezone()
    {
        $timezone = $this->get('app.timezone', 'America/Los_Angeles');
        return new DateTimeZone($timezone);
    }
}
