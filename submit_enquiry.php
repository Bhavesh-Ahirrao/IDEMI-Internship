<?php
// submit_enquiry.php
// Removed db_connect include - only Google Sheets is primary for new entries

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data) {
        echo json_encode(['result' => 'error', 'error' => 'No data received']);
        exit;
    }

    $action = $data['action'] ?? 'submit'; // default to submit

    try {
        if (!extension_loaded('curl')) {
            throw new Exception("PHP cURL extension is not enabled. Please enable it in your php.ini file.");
        }

        // --- Sync with Google Sheets (PRIMARY DATABASE) ---
        $googleUrl = 'https://script.google.com/macros/s/AKfycby2b_9iu-p2zaGA1AYkUYcdT9JnUAuj76WYcCcQ5TEU1AuDkD44R2RqTmozXDoVWxuP/exec'; // Fallback

        $script_content = @file_get_contents('script.js');
        if ($script_content && preg_match('/SCRIPT_URL\s*=\s*[\'"]([^\'"]+)[\'"]/', $script_content, $matches)) {
            $googleUrl = $matches[1];
        }

        // Proxy all data to Google Sheets
        $ch = curl_init($googleUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new Exception("Google Sync Error: " . $error);
        }

        $result = json_decode($response, true);

        // Handle cases where Google returns HTML (like error pages) instead of JSON
        if (json_last_error() !== JSON_ERROR_NONE) {
            $snippet = substr(strip_tags($response), 0, 100);
            throw new Exception("Google returned invalid JSON. Response snippet: " . $snippet);
        }

        if (!$result || !isset($result['result']) || $result['result'] !== 'success') {
            throw new Exception("Google Script Error: " . ($result['error'] ?? ($result['message'] ?? 'Unknown error')));
        }

        // Return same structure as Google
        echo json_encode($result);

    } catch (Throwable $e) {
        // Log the full error to the terminal/error log
        error_log("Enquiry Submission Error: " . $e->getMessage());

        // Clean output: Ensure no previous output/warnings interfere with the JSON
        if (ob_get_length())
            ob_clean();

        echo json_encode(['result' => 'error', 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['result' => 'error', 'error' => 'Invalid request method']);
}
?>