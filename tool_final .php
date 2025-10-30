<?php
/**
 * tool_final.php - Liên Quân Account Checker
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Clean output buffer
    while (ob_get_level()) ob_end_clean();
    ob_start();
    
    header('Content-Type: application/json; charset=utf-8');
    
    $account = isset($_POST['account']) ? trim($_POST['account']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $endpoint = isset($_POST['endpoint']) ? trim($_POST['endpoint']) : '';
    
    // Default endpoint - SỬA PATH
    if (empty($endpoint)) {
        $endpoint = 'checkliquisun.php';
    }
    
    if (empty($account) || empty($password)) {
        ob_clean();
        echo json_encode([
            'status' => false, 
            'message' => 'Thiếu tài khoản hoặc mật khẩu'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    try {
        // Prepare request
        $postData = http_build_query([
            'account' => $account,
            'password' => $password
        ]);
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $endpoint,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        
        $headers = [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded'
        ];
        
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        // Clean output before response
        ob_clean();
        
        if ($response === false) {
            echo json_encode([
                'status' => false,
                'message' => 'CURL Error: ' . $curlError
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // Validate JSON
        $jsonData = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode([
                'status' => false,
                'message' => 'Invalid JSON from endpoint: ' . substr($response, 0, 200)
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // Return the response
        echo $response;
        
    } catch (Exception $e) {
        ob_clean();
        echo json_encode([
            'status' => false,
            'message' => 'System Error: ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// If not POST request
echo json_encode([
    'status' => false,
    'message' => 'Invalid request method. Use POST.'
], JSON_UNESCAPED_UNICODE);