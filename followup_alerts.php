<?php
// followup_alerts.php
// This script checks for overdue follow-ups and logs/notifies the admin.
// It can be scheduled as a daily cron job.

require_once 'db_connect.php';
require_once 'communications.php';

echo "[Follow-Up Monitor] Starting check for " . date('Y-m-d') . "...\n";

try {
    $today = date('Y-m-d');
    $overdue = [];

    // 1. Scan Enquiries
    $stmtEnq = $pdo->prepare("SELECT enquiry_id as id, full_name, course, phone, email, follow_up_count, 'Enquiry' as type 
                            FROM enquiries 
                            WHERE next_follow_up_date <= ? 
                            AND status NOT IN ('Admitted', 'Not Interested')");
    $stmtEnq->execute([$today]);
    $overdue = array_merge($overdue, $stmtEnq->fetchAll(PDO::FETCH_ASSOC));

    // 2. Scan Admissions
    $stmtAdm = $pdo->prepare("SELECT id, student_name as full_name, enquiry_id as course, '' as phone, '' as email, follow_up_count, 'Admission' as type 
                            FROM admissions 
                            WHERE next_follow_up_date <= ?");
    $stmtAdm->execute([$today]);
    $overdue = array_merge($overdue, $stmtAdm->fetchAll(PDO::FETCH_ASSOC));

    if (empty($overdue)) {
        echo "No overdue follow-ups found today. All caught up!\n";
        exit;
    }

    echo "Found " . count($overdue) . " items requiring follow-up.\n";

    $logFile = 'communication_log.txt';
    $report = "--- Integrated Follow-Up Alert Report (" . $today . ") ---\n";

    foreach ($overdue as $item) {
        $report .= "[{$item['type']}] ID: {$item['id']} | Name: {$item['full_name']} | Count: {$item['follow_up_count']}\n";

        // Automated Sending Logic
        $recipientEmail = $item['email'] ?: null;
        $recipientPhone = $item['phone'] ?: null;
        $success = false;
        $msg = "No Contact Info";

        if ($recipientEmail) {
            $subject = "Follow-up Notification: " . $item['course'];
            $body = "Hello " . $item['full_name'] . ",\n\nThis is a friendly follow-up regarding your " . $item['type'] . " for " . $item['course'] . ".\n\nPlease contact us if you have any questions.\n\nRegards,\nTraining Center";
            $res = sendGASMail($recipientEmail, $subject, $body);
            $success = ($res['result'] === 'success');
            $msg = $success ? "Email Sent" : ("Email Error: " . ($res['message'] ?? 'Unknown'));
        }

        // Optional: SMS fallback if email fails or is missing (Uncomment if needed)
        /*
        if (!$success && $recipientPhone) {
            $smsMsg = "Hello " . $item['full_name'] . ", follow-up regarding your " . $item['course'] . ". Contact us for details.";
            $res = sendFast2SMS($recipientPhone, $smsMsg);
            $success = ($res['return'] === true);
            $msg = $success ? "SMS Sent" : ("SMS Error: " . ($res['message'] ?? 'Unknown'));
        }
        */

        $logMessage = "[" . date('Y-m-d H:i:s') . "] AUTOMATED FOLLOW-UP: Sent to {$item['full_name']} | Type: {$item['type']} | Result: $msg\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);

        // Increment follow-up count if a communication was attempted (or sent)
        $tableName = ($item['type'] === 'Admission') ? 'admissions' : 'enquiries';
        $idCol = ($item['type'] === 'Admission') ? 'id' : 'enquiry_id';
        $stmtUpdate = $pdo->prepare("UPDATE $tableName SET follow_up_count = follow_up_count + 1 WHERE $idCol = ?");
        $stmtUpdate->execute([$item['id']]);
    }
    $report .= "--------------------------------------------------------\n";

    file_put_contents('follow_up_alerts.log', $report, FILE_APPEND);
    echo "Alert report generated. Automated communications logged to communication_log.txt\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>