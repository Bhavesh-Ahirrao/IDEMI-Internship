<?php
// communications.php
require_once 'config.php';

/**
 * Sends an email via Google Apps Script.
 */
function sendGASMail($to, $subject, $body)
{
    if (!defined('SCRIPT_URL') || SCRIPT_URL === '')
        return ['result' => 'error', 'message' => 'SCRIPT_URL not defined'];

    $payload = json_encode([
        'action' => 'sendEmail',
        'to' => $to,
        'subject' => $subject,
        'body' => $body
    ]);

    $ch = curl_init(SCRIPT_URL);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $result = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error)
        return ['result' => 'error', 'message' => $error];
    return json_decode($result, true) ?: ['result' => 'error', 'message' => 'Invalid JSON from GAS: ' . $result];
}

/**
 * Sends an SMS via Fast2SMS.
 */
function sendFast2SMS($phone, $message)
{
    if (!defined('SMS_API_KEY') || SMS_API_KEY === 'YOUR_FAST2SMS_API_KEY_HERE') {
        return ['return' => false, 'message' => 'API Key not set'];
    }

    $url = "https://www.fast2sms.com/dev/bulkV2?authorization=" . SMS_API_KEY . "&route=q&message=" . urlencode($message) . "&flash=0&numbers=" . urlencode($phone);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $result = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error)
        return ['return' => false, 'message' => $error];
    return json_decode($result, true) ?: ['return' => false, 'message' => 'Invalid response from SMS API'];
}
?>