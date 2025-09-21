<?php

/**
 * Qgenda API Client
 * Handles authentication and API requests to Qgenda
 */
class QgendaClient
{
    private $baseUrl;
    private $email;
    private $password;
    private $companyKey;
    private $timeout;
    private $accessToken = null;
    private $logger;
    private $config;

    public function __construct($config, $logger)
    {
        $this->config = $config;
        $this->logger = $logger;
        $this->baseUrl = $config['qgenda']['base_url'];
        $this->email = $config['qgenda']['email'];
        $this->password = $config['qgenda']['password'];
        $this->companyKey = $config['qgenda']['company_key'];
        $this->timeout = $config['qgenda']['timeout'];
    }

    /**
     * Authenticate with Qgenda API and get access token
     */
    public function authenticate()
    {
        $this->logger->info('Authenticating with Qgenda API');
        
        $authData = [
            'email' => $this->email,
            'password' => $this->password,
            'companyKey' => $this->companyKey
        ];

        try {
            $response = $this->makeRequest('POST', '/v2/login', $authData, false);
            
            if (isset($response['access_token'])) {
                $this->accessToken = $response['access_token'];
                $this->logger->info('Successfully authenticated with Qgenda API');
                return true;
            } else {
                $this->logger->error('Authentication failed: No access token received');
                return false;
            }
        } catch (Exception $e) {
            $this->logger->error('Authentication error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get schedule data for a specific date
     */
    public function getSchedule($date)
    {
        if (!$this->accessToken) {
            $this->logger->error('No access token available. Please authenticate first.');
            return false;
        }

        $this->logger->info("Fetching schedule for date: $date");
        
        $params = [
            'startDate' => $date,
            'endDate' => $date,
            'includeTaskShifts' => 'true',
            'includeAttributes' => 'true'
        ];

        try {
            $response = $this->makeRequest('GET', '/v2/schedule', $params, true);
            $this->logger->info('Successfully retrieved schedule data');
            return $response;
        } catch (Exception $e) {
            $this->logger->error('Failed to get schedule: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get staff/resident information
     */
    public function getStaff()
    {
        if (!$this->accessToken) {
            $this->logger->error('No access token available. Please authenticate first.');
            return false;
        }

        $this->logger->info('Fetching staff information');
        
        try {
            $response = $this->makeRequest('GET', '/v2/staff', [], true);
            $this->logger->info('Successfully retrieved staff data');
            return $response;
        } catch (Exception $e) {
            $this->logger->error('Failed to get staff data: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get locations information
     */
    public function getLocations()
    {
        if (!$this->accessToken) {
            $this->logger->error('No access token available. Please authenticate first.');
            return false;
        }

        $this->logger->info('Fetching locations information');
        
        try {
            $response = $this->makeRequest('GET', '/v2/location', [], true);
            $this->logger->info('Successfully retrieved location data');
            return $response;
        } catch (Exception $e) {
            $this->logger->error('Failed to get location data: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Filter schedule for contrast coverage assignments
     */
    public function getContrastCoverage($scheduleData)
    {
        if (!$scheduleData || !isset($scheduleData['data'])) {
            return [];
        }

        $contrastKeywords = $this->config['coverage']['contrast_keywords'];
        $contrastAssignments = [];

        foreach ($scheduleData['data'] as $assignment) {
            $taskName = strtolower($assignment['TaskName'] ?? '');
            $taskAbbreviation = strtolower($assignment['TaskAbbreviation'] ?? '');
            $notes = strtolower($assignment['Notes'] ?? '');
            
            // Check if assignment contains contrast keywords
            $isContrastAssignment = false;
            foreach ($contrastKeywords as $keyword) {
                $keyword = strtolower($keyword);
                if (strpos($taskName, $keyword) !== false || 
                    strpos($taskAbbreviation, $keyword) !== false ||
                    strpos($notes, $keyword) !== false) {
                    $isContrastAssignment = true;
                    break;
                }
            }

            if ($isContrastAssignment) {
                $contrastAssignments[] = $assignment;
            }
        }

        $this->logger->info('Found ' . count($contrastAssignments) . ' contrast coverage assignments');
        return $contrastAssignments;
    }

    /**
     * Make HTTP request to Qgenda API
     */
    private function makeRequest($method, $endpoint, $data = [], $requireAuth = true)
    {
        $url = $this->baseUrl . $endpoint;
        
        // Initialize cURL
        $ch = curl_init();
        
        // Set basic cURL options
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json'
            ],
            CURLOPT_SSL_VERIFYPEER => $this->config['security']['enable_ssl_verification'],
        ]);

        // Add authorization header if required
        if ($requireAuth && $this->accessToken) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, array_merge(
                curl_getopt($ch, CURLOPT_HTTPHEADER),
                ['Authorization: Bearer ' . $this->accessToken]
            ));
        }

        // Handle request data based on method
        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
            curl_setopt($ch, CURLOPT_URL, $url);
        } elseif (in_array($method, ['POST', 'PUT', 'PATCH']) && !empty($data)) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        // Execute request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        // Check for cURL errors
        if ($error) {
            throw new Exception("cURL Error: $error");
        }

        // Check for HTTP errors
        if ($httpCode >= 400) {
            throw new Exception("HTTP Error $httpCode: $response");
        }

        // Decode JSON response
        $decodedResponse = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Invalid JSON response: ' . json_last_error_msg());
        }

        // Add rate limiting delay
        if (isset($this->config['security']['api_rate_limit_delay'])) {
            sleep($this->config['security']['api_rate_limit_delay']);
        }

        return $decodedResponse;
    }

    /**
     * Get current access token (for debugging)
     */
    public function getAccessToken()
    {
        return $this->accessToken;
    }

    /**
     * Check if client is authenticated
     */
    public function isAuthenticated()
    {
        return !empty($this->accessToken);
    }
}
