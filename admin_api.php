<?php
// admin_api.php
ob_start();
session_start();
require_once 'db_connect.php';
require_once 'config.php';

require_once 'communications.php';

// --- Helper Functions ---

// Helper to promote Google-only records to local DB
function promoteToLocalEnquiry($pdo, $data)
{
    if (!$data || !is_array($data) || !isset($data['enquiry_id']))
        return false;

    try {
        $stmt = $pdo->prepare("SELECT id FROM enquiries WHERE enquiry_id = ?");
        $stmt->execute([$data['enquiry_id']]);
        if ($stmt->fetch())
            return true;

        $stmt = $pdo->prepare("INSERT INTO enquiries (enquiry_id, full_name, email, phone, course, status, submission_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['enquiry_id'],
            $data['full_name'] ?? 'Unknown',
            $data['email'] ?? '',
            isset($data['phone']) ? $data['phone'] : (isset($data['mobile']) ? $data['mobile'] : ''),
            $data['course'] ?? '',
            $data['status'] ?? 'New',
            $data['submission_date'] ?? date('Y-m-d')
        ]);
        return true;
    } catch (Exception $e) {
        file_put_contents('promotion_error.log', "[" . date('Y-m-d H:i:s') . "] Promotion Failed for " . ($data['enquiry_id'] ?? 'Unknown') . ": " . $e->getMessage() . "\n", FILE_APPEND);
        return false;
    }
}

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if (!isset($_SESSION['admin_id'])) {
    // Allow public access to getCourses (for enquiry form) 
    // and restricted access to getAvailableBatches (for verified students)
    if ($action === 'getCourses') {
        // Allowed publicly
    } elseif ($action === 'getAvailableBatches' && isset($_SESSION['verified_enquiry'])) {
        // Allowed for verified students
    } else {
        ob_clean();
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
}

switch ($action) {
    case 'getEnquiries':
        try {
            // 1. Fetch from Local MySQL - Strictly filter out Admitted and Not Interested
            $stmt = $pdo->query("SELECT * FROM enquiries WHERE LOWER(status) NOT IN ('admitted', 'not interested') ORDER BY created_at DESC");
            $localData = $stmt->fetchAll();

            // 2. Fetch from Google Sheets
            $googleUrl = SCRIPT_URL;

            $googleData = [];
            if ($googleUrl) {
                $ch = curl_init($googleUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                $response = curl_exec($ch);
                curl_close($ch);

                if ($response) {
                    $decoded = json_decode($response, true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $row) {
                            $entry = [];
                            $entry['enquiry_id'] = trim($row['enquiry_id'] ?? 'GS-Old');
                            $entry['full_name'] = $row['full_name'] ?? 'Unknown';
                            $entry['email'] = $row['email'] ?? 'N/A';
                            $entry['phone'] = $row['mobile'] ?? ($row['phone_mobile'] ?? ($row['phone'] ?? 'N/A'));
                            $entry['phone_home'] = $row['_home_alt_mobile_no'] ?? ($row['home_phone'] ?? ($row['phone_home'] ?? 'N/A'));
                            $entry['qualification'] = $row['qualification'] ?? 'N/A';
                            $entry['course'] = $row['course'] ?? 'N/A';
                            $entry['preferred_timing'] = $row['preferred_timing'] ?? ($row['preferred_batch'] ?? 'N/A');
                            $entry['category'] = $row['category'] ?? 'N/A';
                            $entry['address'] = $row['address'] ?? 'N/A';
                            $entry['reference'] = $row['sources'] ?? ($row['reference'] ?? 'N/A');
                            $entry['submission_date'] = $row['timestamp'] ?? '';
                            $entry['photo_path'] = $row['photo_url'] ?? ($row['photo'] ?? null);
                            $entry['signature_path'] = $row['signature_url'] ?? ($row['signature'] ?? null);
                            $entry['status'] = $row['status'] ?? ($row['Status'] ?? ($row[''] ?? 'New (Sheets)'));
                            $entry['is_google'] = true;

                            // Filter out Admitted/Not Interested from Google Sheets
                            $statusCheck = strtolower($entry['status']);
                            if ($statusCheck === 'admitted' || $statusCheck === 'not interested') {
                                continue;
                            }

                            $googleData[] = $entry;
                        }
                    }
                }
            }

            // 3. Deduplicate: Filter out Google Sheets records that exist locally
            $googleIds = array_map(function ($id) {
                return strtolower(trim($id));
            }, array_column($googleData, 'enquiry_id'));

            foreach ($localData as &$localRow) {
                $localId = strtolower(trim($localRow['enquiry_id']));
                if (in_array($localId, $googleIds)) {
                    $localRow['exists_in_google'] = true;
                }
            }
            unset($localRow);

            // Fetch ALL local IDs to ensure we don't show Google records that are already Processed In Backup
            $allLocalIdsStmt = $pdo->query("SELECT enquiry_id FROM enquiries");
            $allLocalIds = array_map(function ($id) {
                return strtolower(trim($id));
            }, $allLocalIdsStmt->fetchAll(PDO::FETCH_COLUMN));

            $googleData = array_filter($googleData, function ($item) use ($allLocalIds) {
                return !in_array(strtolower(trim($item['enquiry_id'])), $allLocalIds);
            });

            $merged = array_merge($localData, $googleData);
            ob_clean();
            echo json_encode(['success' => true, 'data' => $merged]);

        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'updateStatus':
        $data = json_decode(file_get_contents('php://input'), true);
        $enquiry_id = $data['id'] ?? '';
        $status = $data['status'] ?? '';
        $totalFees = $data['totalFees'] ?? 0;
        $fullData = $data['fullData'] ?? null;

        try {
            $pdo->beginTransaction();

            $enrollment_no = null;
            $batch_id = null;

            // Fetch current state
            $stmtCurrent = $pdo->prepare("SELECT enrollment_no, batch_id, status FROM enquiries WHERE enquiry_id = ?");
            $stmtCurrent->execute([$enquiry_id]);
            $currentData = $stmtCurrent->fetch(PDO::FETCH_ASSOC);

            if ($status === 'Admitted') {
                if ($currentData && $currentData['enrollment_no']) {
                    $enrollment_no = $currentData['enrollment_no'];
                } else {
                    $year = date('Y');
                    $enrollPrefix = "STU-$year-";
                    $stmt = $pdo->prepare("SELECT enrollment_no FROM enquiries WHERE enrollment_no LIKE ? ORDER BY enrollment_no DESC LIMIT 1");
                    $stmt->execute([$enrollPrefix . '%']);
                    $lastEnroll = $stmt->fetchColumn();

                    $nextEnrollNum = 1;
                    if ($lastEnroll) {
                        $parts = explode('-', $lastEnroll);
                        $nextEnrollNum = intval(end($parts)) + 1;
                    }
                    $enrollment_no = $enrollPrefix . sprintf('%03d', $nextEnrollNum);
                }
            }

            // --- AUTO-BATCH ALLOCATION & SYNC ---
            if ($status === 'Admitted') {
                if ($currentData && $currentData['batch_id']) {
                    $batch_id = $currentData['batch_id'];
                } else {
                    $stmtData = $pdo->prepare("SELECT course, preferred_timing FROM enquiries WHERE enquiry_id = ?");
                    $stmtData->execute([$enquiry_id]);
                    $studentData = $stmtData->fetch(PDO::FETCH_ASSOC);

                    $courseForBatch = $studentData['course'] ?? ($fullData['course'] ?? '');
                    $prefTiming = $studentData['preferred_timing'] ?? ($fullData['preferred_timing'] ?? '');

                    if ($courseForBatch) {
                        // Match course & timing
                        if ($prefTiming) {
                            $stmtBatch = $pdo->prepare("SELECT batch_id, max_trainees, total_enrolled FROM batches 
                                                      WHERE course_name = ? AND time_slot = ? AND status = 'Open' AND total_enrolled < max_trainees 
                                                      ORDER BY start_date ASC LIMIT 1");
                            $stmtBatch->execute([$courseForBatch, $prefTiming]);
                            $batch = $stmtBatch->fetch(PDO::FETCH_ASSOC);
                        }
                        // Fallback
                        if (!$batch) {
                            $stmtBatch = $pdo->prepare("SELECT batch_id, max_trainees, total_enrolled FROM batches 
                                                      WHERE course_name = ? AND status = 'Open' AND total_enrolled < max_trainees 
                                                      ORDER BY start_date ASC LIMIT 1");
                            $stmtBatch->execute([$courseForBatch]);
                            $batch = $stmtBatch->fetch(PDO::FETCH_ASSOC);
                        }

                        if ($batch) {
                            $batch_id = $batch['batch_id'];
                            $newCount = $batch['total_enrolled'] + 1;
                            $batchStatus = ($newCount >= $batch['max_trainees']) ? 'Full' : 'Open';
                            $pdo->prepare("UPDATE batches SET total_enrolled = ?, status = ? WHERE batch_id = ?")
                                ->execute([$newCount, $batchStatus, $batch_id]);
                        }
                    }
                }
            } else if ($currentData && $currentData['batch_id'] && $status !== $currentData['status']) {
                // If status changed AWAY from Admitted/Pending and they were in a batch, decrement old batch count
                $oldBatchId = $currentData['batch_id'];
                $stmtOld = $pdo->prepare("SELECT total_enrolled, max_trainees FROM batches WHERE batch_id = ?");
                $stmtOld->execute([$oldBatchId]);
                $oldBatch = $stmtOld->fetch();
                if ($oldBatch) {
                    $oldCount = max(0, $oldBatch['total_enrolled'] - 1);
                    $oldStatus = ($oldCount < $oldBatch['max_trainees']) ? 'Open' : 'Full';
                    $pdo->prepare("UPDATE batches SET total_enrolled = ?, status = ? WHERE batch_id = ?")
                        ->execute([$oldCount, $oldStatus, $oldBatchId]);
                }
                $batch_id = null; // Clear it for non-admitted
            }

            // Check if record exists locally
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM enquiries WHERE enquiry_id = ?");
            $stmt->execute([$enquiry_id]);
            $exists = $stmt->fetchColumn() > 0;

            if (!$exists && $fullData) {
                // "Promote" Google record only if NOT 'Not Interested'
                if (strtolower($status) !== 'not interested') {
                    $stmt = $pdo->prepare("INSERT INTO enquiries (enquiry_id, full_name, email, phone, phone_home, qualification, course, preferred_timing, category, address, reference, status, submission_date, enrollment_no, batch_id) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    // Convert ISO date to MySQL format
                    $submissionDate = $fullData['submission_date'] ?? date('Y-m-d H:i:s');
                    try {
                        $date = new DateTime($submissionDate);
                        $submissionDate = $date->format('Y-m-d H:i:s');
                    } catch (Exception $e) {
                        $submissionDate = date('Y-m-d H:i:s');
                    }

                    $stmt->execute([
                        $enquiry_id,
                        $fullData['full_name'],
                        $fullData['email'],
                        $fullData['phone'],
                        $fullData['phone_home'] ?? null,
                        $fullData['qualification'] ?? null,
                        $fullData['course'],
                        $fullData['preferred_timing'] ?? null,
                        $fullData['category'] ?? null,
                        $fullData['address'] ?? null,
                        $fullData['reference'] ?? null,
                        $status,
                        $submissionDate,
                        $enrollment_no,
                        $batch_id
                    ]);
                }
                // If status is 'Not Interested' and it doesn't exist locally,
                // we still want to proceed to the Google Sheets sync downstream.
                $exists = true; // Set to true so the downstream logic doesn't think it's a "promotion" case anymore
            } else {
                // Normal Logic: Update or Delete
                if (strtolower($status) === 'not interested') {
                    // Delete from admissions first (due to foreign key constraint), then enquiries
                    $stmt = $pdo->prepare("DELETE FROM admissions WHERE enquiry_id = ?");
                    $stmt->execute([$enquiry_id]);
                    $stmt = $pdo->prepare("DELETE FROM enquiries WHERE enquiry_id = ?");
                    $stmt->execute([$enquiry_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE enquiries SET status = ?, enrollment_no = ?, batch_id = ? WHERE enquiry_id = ?");
                    $stmt->execute([$status, $enrollment_no, $batch_id, $enquiry_id]);
                }
            }

            // Handle Admissions Table
            if ($status === 'Admitted') {
                // Get student name if not provided in fullData
                if (!$fullData) {
                    $stmt = $pdo->prepare("SELECT full_name FROM enquiries WHERE enquiry_id = ?");
                    $stmt->execute([$enquiry_id]);
                    $full_name = $stmt->fetchColumn();
                } else {
                    $full_name = $fullData['full_name'];
                }

                $stmt = $pdo->prepare("INSERT INTO admissions (enrolment_no, enquiry_id, student_name, admission_date, total_fees, fee_status) 
                                     VALUES (?, ?, ?, CURDATE(), ?, 'Unpaid')
                                     ON DUPLICATE KEY UPDATE total_fees = ?, enrolment_no = ?");
                $stmt->execute([$enrollment_no, $enquiry_id, $full_name, $totalFees, $totalFees, $enrollment_no]);
            }

            // --- SYNC TO GOOGLE SHEETS (PRIMARY DATABASE) ---
            if (defined('SCRIPT_URL') && SCRIPT_URL !== '') {
                $googleUrl = SCRIPT_URL;
                $syncAction = (strtolower($status) === 'not interested') ? 'delete' : 'update';
                $syncData = [
                    'action' => $syncAction,
                    'enquiryId' => $enquiry_id,
                    'status' => $status,
                    'enrollmentNo' => $enrollment_no
                ];

                $ch = curl_init($googleUrl);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($syncData));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_exec($ch);
                curl_close($ch);
            }
            // ------------------------------------------------

            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    case 'getAdmissions':
        try {
            $stmt = $pdo->query("
                SELECT a.*, e.course, 
                (a.total_fees - a.paid_fees) as balance
                FROM admissions a
                JOIN enquiries e ON a.enquiry_id = e.enquiry_id
                WHERE a.fee_status != 'Paid' OR a.is_registered = 0
                ORDER BY a.admission_date DESC
            ");
            $data = $stmt->fetchAll();
            ob_clean();
            echo json_encode(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'updateFeeStatus':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? '';
        $paymentAmount = floatval($data['paymentAmount'] ?? 0);

        try {
            $pdo->beginTransaction();

            // Fetch current paid fees and total fees
            $stmt = $pdo->prepare("SELECT total_fees, paid_fees FROM admissions WHERE id = ?");
            $stmt->execute([$id]);
            $adm = $stmt->fetch();

            if (!$adm)
                throw new Error("Admission record not found");

            $newPaid = $adm['paid_fees'] + $paymentAmount;
            $newStatus = ($newPaid >= $adm['total_fees']) ? 'Paid' : 'Partial';

            $stmtUpdate = $pdo->prepare("UPDATE admissions SET paid_fees = ?, fee_status = ? WHERE id = ?");
            $stmtUpdate->execute([$newPaid, $newStatus, $id]);

            // --- AUTO-ENROLLMENT ON FULL PAYMENT ---
            if ($newStatus === 'Paid') {
                $stmtStudent = $pdo->prepare("SELECT e.enquiry_id, e.course, e.preferred_timing, e.batch_id 
                                            FROM enquiries e 
                                            JOIN admissions a ON e.enquiry_id = a.enquiry_id 
                                            WHERE a.id = ?");
                $stmtStudent->execute([$id]);
                $student = $stmtStudent->fetch(PDO::FETCH_ASSOC);
                if ($student && empty($student['batch_id'])) {
                    $course = $student['course'];
                    $prefTiming = $student['preferred_timing'];
                    $enquiry_id = $student['enquiry_id'];
                    $matched_batch = null;

                    // Try matching preferred timing
                    if ($prefTiming) {
                        $stmtB = $pdo->prepare("SELECT batch_id, max_trainees, total_enrolled FROM batches 
                                              WHERE course_name = ? AND time_slot = ? AND status = 'Open' AND total_enrolled < max_trainees 
                                              ORDER BY start_date ASC LIMIT 1");
                        $stmtB->execute([$course, $prefTiming]);
                        $matched_batch = $stmtB->fetch(PDO::FETCH_ASSOC);
                    }

                    // Fallback to any open batch
                    if (!$matched_batch) {
                        $stmtB = $pdo->prepare("SELECT batch_id, max_trainees, total_enrolled FROM batches 
                                              WHERE course_name = ? AND status = 'Open' AND total_enrolled < max_trainees 
                                              ORDER BY start_date ASC LIMIT 1");
                        $stmtB->execute([$course]);
                        $matched_batch = $stmtB->fetch(PDO::FETCH_ASSOC);
                    }

                    if ($matched_batch) {
                        $newBatchId = $matched_batch['batch_id'];
                        $newCount = $matched_batch['total_enrolled'] + 1;
                        $newBStatus = ($newCount >= $matched_batch['max_trainees']) ? 'Full' : 'Open';

                        // Update Batch
                        $pdo->prepare("UPDATE batches SET total_enrolled = ?, status = ? WHERE batch_id = ?")
                            ->execute([$newCount, $newBStatus, $newBatchId]);

                        // Assign to Student
                        $pdo->prepare("UPDATE enquiries SET batch_id = ? WHERE enquiry_id = ?")
                            ->execute([$newBatchId, $enquiry_id]);
                    }
                }
            }

            $pdo->commit();
            ob_clean();
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'getConfirmedStudents':
        try {
            $stmt = $pdo->query("
                SELECT a.*, e.*, a.id as admission_id
                FROM admissions a
                JOIN enquiries e ON a.enquiry_id = e.enquiry_id
                WHERE a.fee_status = 'Paid' AND a.is_registered = 1
                ORDER BY a.admission_date DESC
            ");
            $data = $stmt->fetchAll();
            ob_clean();
            echo json_encode(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'clearDatabase':
        try {
            $pdo->beginTransaction();
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
            $pdo->exec("TRUNCATE TABLE admissions;");
            $pdo->exec("TRUNCATE TABLE enquiries;");
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
            $pdo->commit();

            if (defined('SCRIPT_URL') && SCRIPT_URL !== '') {
                $googleUrl = SCRIPT_URL;
                $ch = curl_init($googleUrl);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['action' => 'clearAll']));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_exec($ch);
                curl_close($ch);
            }
            ob_clean();
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'getStaff':
        if ($_SESSION['admin_role'] !== 'admin') {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Forbidden']);
            exit;
        }
        try {
            $stmt = $pdo->query("SELECT id, username, full_name, role, created_at FROM admins ORDER BY created_at DESC");
            $data = $stmt->fetchAll();
            ob_clean();
            echo json_encode(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'createStaff':
        if ($_SESSION['admin_role'] !== 'admin') {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Forbidden']);
            exit;
        }
        $data = json_decode(file_get_contents('php://input'), true);
        $full_name = $data['full_name'] ?? '';
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';
        $role = $data['role'] ?? 'staff';

        if (empty($full_name) || empty($username) || empty($password)) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'All fields are required']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                ob_clean();
                echo json_encode(['success' => false, 'error' => 'Username already exists']);
                exit;
            }

            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO admins (username, password, full_name, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $hashed, $full_name, $role]);
            ob_clean();
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'getEnquiryById':
        $id = $_GET['id'] ?? '';
        $mobile = $_GET['mobile'] ?? '';
        $email = $_GET['email'] ?? '';

        if (!$id || !$mobile || !$email) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Enquiry ID, Mobile Number, and Email are all required']);
            exit;
        }
        try {
            $stmt = $pdo->prepare("SELECT * FROM enquiries WHERE enquiry_id = ? AND phone = ? AND email = ?");
            $stmt->execute([$id, $mobile, $email]);
            $enquiry = $stmt->fetch(PDO::FETCH_ASSOC);
            ob_clean();
            if ($enquiry) {
                echo json_encode(['success' => true, 'data' => $enquiry]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Verification Failed: Details do not match our records.']);
            }
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'deleteStaff':
        if ($_SESSION['admin_role'] !== 'admin') {
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['id'] ?? '';

        if ($id == $_SESSION['admin_id']) {
            echo json_encode(['error' => 'You cannot delete your own account']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }
        break;

    // --- BATCH MASTER ENDPOINTS ---
    case 'getBatches':
        try {
            $stmt = $pdo->query("SELECT * FROM batches ORDER BY start_date DESC");
            $data = $stmt->fetchAll();
            ob_clean();
            echo json_encode(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'getAvailableBatches':
        $course = $_GET['course'] ?? '';
        try {
            if ($course) {
                $stmt = $pdo->prepare("SELECT * FROM batches WHERE course_name = ? AND status = 'Open' AND total_enrolled < max_trainees ORDER BY start_date ASC");
                $stmt->execute([$course]);
            } else {
                $stmt = $pdo->query("SELECT * FROM batches WHERE status = 'Open' AND total_enrolled < max_trainees ORDER BY start_date ASC");
            }
            $data = $stmt->fetchAll();
            ob_clean();
            echo json_encode(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'getStudentsByBatch':
        $batch_id = $_GET['batch_id'] ?? '';
        if (!$batch_id) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Batch ID required']);
            exit;
        }
        try {
            $stmt = $pdo->prepare("SELECT enquiry_id, enrollment_no, full_name, email, phone, status FROM enquiries WHERE batch_id = ? ORDER BY full_name ASC");
            $stmt->execute([$batch_id]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ob_clean();
            echo json_encode(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'getUnassignedStudents':
        $course = $_GET['course'] ?? '';
        $batch_id = $_GET['batch_id'] ?? '';
        try {
            $stmt = $pdo->prepare("SELECT enquiry_id, full_name, enrollment_no FROM enquiries WHERE course = ? AND status = 'Admitted' AND (batch_id != ? OR batch_id IS NULL) ORDER BY full_name ASC");
            $stmt->execute([$course, $batch_id]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            ob_clean();
            echo json_encode(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'assignStudentToBatch':
        $data = json_decode(file_get_contents('php://input'), true);
        $enquiry_id = $data['enquiry_id'] ?? '';
        $batch_id = $data['batch_id'] ?? '';
        if (!$enquiry_id || !$batch_id) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Enquiry ID and Batch ID required']);
            exit;
        }
        try {
            $pdo->beginTransaction();
            $stmtOld = $pdo->prepare("SELECT batch_id FROM enquiries WHERE enquiry_id = ?");
            $stmtOld->execute([$enquiry_id]);
            $oldBatchId = $stmtOld->fetchColumn();

            if ($oldBatchId) {
                $pdo->prepare("UPDATE batches SET total_enrolled = total_enrolled - 1, status = 'Open' WHERE batch_id = ?")->execute([$oldBatchId]);
            }
            $pdo->prepare("UPDATE enquiries SET batch_id = ? WHERE enquiry_id = ?")->execute([$batch_id, $enquiry_id]);

            $stmtBatch = $pdo->prepare("SELECT total_enrolled, max_trainees FROM batches WHERE batch_id = ?");
            $stmtBatch->execute([$batch_id]);
            $batch = $stmtBatch->fetch(PDO::FETCH_ASSOC);

            if ($batch) {
                $newCount = $batch['total_enrolled'] + 1;
                $newStatus = ($newCount >= $batch['max_trainees']) ? 'Full' : 'Open';
                $pdo->prepare("UPDATE batches SET total_enrolled = ?, status = ? WHERE batch_id = ?")->execute([$newCount, $newStatus, $batch_id]);
            }
            $pdo->commit();
            ob_clean();
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'removeStudentFromBatch':
        $data = json_decode(file_get_contents('php://input'), true);
        $enquiry_id = $data['enquiry_id'] ?? '';
        $batch_id = $data['batch_id'] ?? '';
        if (!$enquiry_id || !$batch_id) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Enquiry ID and Batch ID required']);
            exit;
        }
        try {
            $pdo->beginTransaction();
            $updEnq = $pdo->prepare("UPDATE enquiries SET batch_id = NULL WHERE enquiry_id = ? AND batch_id = ?");
            $updEnq->execute([$enquiry_id, $batch_id]);
            if ($updEnq->rowCount() > 0) {
                $pdo->prepare("UPDATE batches SET total_enrolled = total_enrolled - 1, status = 'Open' WHERE batch_id = ?")->execute([$batch_id]);
            }
            $pdo->commit();
            ob_clean();
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'createBatch':
        $data = json_decode(file_get_contents('php://input'), true);
        $course = $data['course_name'] ?? '';
        $start = $data['start_date'] ?? '';
        $slot = $data['time_slot'] ?? '';
        $max = $data['max_trainees'] ?? 20;
        $status = $data['status'] ?? 'Open';
        if (!$course || !$start || !$slot) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Missing required fields']);
            exit;
        }
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT IGNORE INTO courses (course_name) VALUES (?)")->execute([$course]);
            $pdo->prepare("INSERT INTO batches (course_name, start_date, time_slot, max_trainees, status) VALUES (?, ?, ?, ?, ?)")->execute([$course, $start, $slot, $max, $status]);
            $pdo->commit();
            ob_clean();
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'updateBatch':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['batch_id'] ?? '';
        $course = $data['course_name'] ?? '';
        $start = $data['start_date'] ?? '';
        $slot = $data['time_slot'] ?? '';
        $max = $data['max_trainees'] ?? 20;
        $status = $data['status'] ?? 'Open';
        if (!$id) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'Batch ID required']);
            exit;
        }
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT IGNORE INTO courses (course_name) VALUES (?)")->execute([$course]);
            $pdo->prepare("UPDATE batches SET course_name = ?, start_date = ?, time_slot = ?, max_trainees = ?, status = ? WHERE batch_id = ?")->execute([$course, $start, $slot, $max, $status, $id]);
            $pdo->commit();
            ob_clean();
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'deleteBatch':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['batch_id'] ?? '';
        try {
            $stmt = $pdo->prepare("DELETE FROM batches WHERE batch_id = ?");
            $stmt->execute([$id]);
            ob_clean();
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'getFollowUps':
        try {
            $stmt = $pdo->query("SELECT * FROM enquiries WHERE status NOT IN ('Admitted', 'Not Interested') ORDER BY next_follow_up_date ASC, created_at DESC");
            $data = $stmt->fetchAll();
            ob_clean();
            echo json_encode(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'updateFollowUp':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['enquiry_id'] ?? '';
        $notes = $data['follow_up_notes'] ?? '';
        $nextDate = $data['next_follow_up_date'] ?? null;
        $status = $data['status'] ?? null;
        $type = $data['type'] ?? 'enquiry';
        if (!$id) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => 'ID required']);
            exit;
        }
        try {
            $tableName = ($type === 'admission') ? 'admissions' : 'enquiries';
            $idColumn = ($type === 'admission') ? 'id' : 'enquiry_id';
            if ($type === 'enquiry')
                promoteToLocalEnquiry($pdo, $data['student_data'] ?? null);
            $sql = "UPDATE $tableName SET follow_up_notes = ?, next_follow_up_date = ?, follow_up_count = follow_up_count + 1";
            $params = [$notes, $nextDate];
            if ($status && $type === 'enquiry') {
                $sql .= ", status = ?";
                $params[] = $status;
            }
            $sql .= " WHERE $idColumn = ?";
            $params[] = $id;
            $pdo->prepare($sql)->execute($params);
            ob_clean();
            echo json_encode(['success' => true]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'sendFollowUpAlert':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = $data['enquiry_id'] ?? '';
        $type = $data['type'] ?? 'email';
        $isAdmission = $data['is_admission'] ?? false;
        try {
            $tableName = $isAdmission ? 'admissions' : 'enquiries';
            $idCol = $isAdmission ? 'id' : 'enquiry_id';
            $nameCol = $isAdmission ? 'student_name' : 'full_name';
            $tableName = $isAdmission ? 'admissions' : 'enquiries';
            $idCol = $isAdmission ? 'id' : 'enquiry_id';
            $nameCol = $isAdmission ? 'student_name' : 'full_name';

            if (!$isAdmission)
                promoteToLocalEnquiry($pdo, $data['student_data'] ?? null);

            // Fetch record. For admissions, we need to join with enquiries to get email/phone
            if ($isAdmission) {
                $stmt = $pdo->prepare("SELECT a.*, e.email, e.phone, a.student_name as full_name 
                                     FROM admissions a 
                                     JOIN enquiries e ON a.enquiry_id = e.enquiry_id 
                                     WHERE a.id = ?");
            } else {
                $stmt = $pdo->prepare("SELECT * FROM enquiries WHERE enquiry_id = ?");
            }

            $stmt->execute([$id]);
            $enq = $stmt->fetch();

            if (!$enq) {
                ob_clean();
                echo json_encode(['success' => false, 'error' => 'Record not found locally. Save follow-up first.']);
                exit;
            }
            $recipientEmail = $enq['email'] ?? '';
            $recipientPhone = $enq['phone'] ?? '';
            $systemName = "Training Institute";
            $success = false;
            $msg = "";

            if ($type == 'email') {
                if (empty($recipientEmail)) {
                    $msg = "Recipient email address is missing in the database.";
                } else {
                    $subject = "Follow-up regarding your enquiry for " . ($enq['course'] ?? 'Training');
                    $body = "Hello " . $enq[$nameCol] . ",\n\nWe wanted to follow up on your interest in " . ($enq['course'] ?? 'our courses') . ". Please let us know if you have any questions.\n\nRegards,\n" . $systemName;
                    $res = sendGASMail($recipientEmail, $subject, $body);
                    $success = ($res['result'] === 'success');
                    $msg = $success ? "Real Email Sent via Gmail" : "Email Error: " . ($res['message'] ?? $res['error'] ?? 'Unknown');
                }
            } else if ($type == 'sms') {
                if (empty($recipientPhone)) {
                    $msg = "Recipient phone number is missing in the database.";
                } else if (SMS_API_KEY === 'YOUR_FAST2SMS_API_KEY_HERE') {
                    $msg = "SMS API Key is not configured in config.php.";
                } else {
                    $smsBody = "Hello " . $enq[$nameCol] . ", follow-up from " . $systemName . " regarding your enquiry. Contact us for details.";
                    $res = sendFast2SMS($recipientPhone, $smsBody);
                    $success = ($res['return'] === true);
                    $msg = $success ? "Real SMS Sent" : "SMS Error: " . ($res['message'] ?? $res['error'] ?? 'Unknown');
                }
            } else {
                $msg = "Invalid alert type: $type";
            }

            $logMessage = "[" . date('Y-m-d H:i:s') . "] REAL-TIME ALERT ($type): Sent to " . $enq[$nameCol] . " | Result: " . ($success ? "Success" : "Failed ($msg)") . "\n";
            file_put_contents('communication_log.txt', $logMessage, FILE_APPEND);
            ob_clean();
            echo json_encode(['success' => $success, 'message' => $msg, 'error' => $success ? null : $msg]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    case 'getCourses':
        try {
            $stmt = $pdo->query("SELECT course_name FROM courses ORDER BY course_name ASC");
            $data = $stmt->fetchAll(PDO::FETCH_COLUMN);
            ob_clean();
            echo json_encode(['success' => true, 'data' => $data]);
        } catch (Throwable $e) {
            ob_clean();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        break;

    default:
        ob_clean();
        echo json_encode(['success' => false, 'error' => 'Invalid action: ' . $action]);
}