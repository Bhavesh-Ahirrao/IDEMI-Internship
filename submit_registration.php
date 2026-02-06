<?php
error_reporting(0); // Disable HTML error output for JSON API
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once 'db_connect.php';

// Helper to save Base64 Image
function saveBase64Image($base64, $prefix)
{
    if (!$base64)
        return null;

    // Remove data URI scheme prefix if present
    if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
        $base64 = substr($base64, strpos($base64, ',') + 1);
        $type = strtolower($type[1]); // jpg, png, gif

        if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png'])) {
            return null;
        }
        $base64 = str_replace(' ', '+', $base64);
        $imgData = base64_decode($base64);

        if ($imgData === false)
            return null;

        $uploadDir = 'images/uploads/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }

        $fileName = $prefix . '_' . date('YmdHis') . '_' . uniqid() . '.' . $type;
        $filePath = $uploadDir . $fileName;

        if (@file_put_contents($filePath, $imgData)) {
            return $filePath;
        }
    }
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!$data) {
        echo json_encode(['success' => false, 'error' => 'Invalid data input']);
        exit;
    }

    try {
        // ID Generation Logic (Manual Mode)
        $isManual = empty($data['enquiryId']);
        $enquiryId = $data['enquiryId'];

        if ($isManual) {
            // Generate sequential Enquiry ID (e.g., ENQ-2026-001)
            $year = date('Y');
            $idPrefix = "ENQ-$year-";
            $stmt = $pdo->prepare("SELECT enquiry_id FROM enquiries WHERE enquiry_id LIKE ? ORDER BY enquiry_id DESC LIMIT 1");
            $stmt->execute([$idPrefix . '%']);
            $lastId = $stmt->fetchColumn();

            $nextNum = 1;
            if ($lastId) {
                $parts = explode('-', $lastId);
                $nextNum = intval(end($parts)) + 1;
            }
            $enquiryId = $idPrefix . sprintf('%03d', $nextNum);
            $data['enquiryId'] = $enquiryId;
        }

        // Process Images Locally
        $localPhotoPath = saveBase64Image($data['photo'] ?? '', 'photo');
        $localSignPath = saveBase64Image($data['signature'] ?? '', 'sign');

        // Create/Update Batch Allocation Logic
        $course = $data['course'] ?? '';
        $selectedBatchId = $data['batchId'] ?? null;
        $batchId = null;

        if ($selectedBatchId) {
            // Use and validate the student's selected batch
            $stmtBatch = $pdo->prepare("SELECT batch_id, max_trainees, total_enrolled, status FROM batches WHERE batch_id = ?");
            $stmtBatch->execute([$selectedBatchId]);
            $batch = $stmtBatch->fetch(PDO::FETCH_ASSOC);

            if ($batch && $batch['status'] === 'Open' && $batch['total_enrolled'] < $batch['max_trainees']) {
                $batchId = $batch['batch_id'];

                // Increment Enrollment Count
                $newCount = $batch['total_enrolled'] + 1;
                $newStatus = ($newCount >= $batch['max_trainees']) ? 'Full' : 'Open';

                $updateBatch = $pdo->prepare("UPDATE batches SET total_enrolled = ?, status = ? WHERE batch_id = ?");
                $updateBatch->execute([$newCount, $newStatus, $batchId]);
            }
        }

        if (!$batchId && $course) {
            $prefTiming = $data['preferredTiming'] ?? null;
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
                $batchId = $matched_batch['batch_id'];
                $newCount = $matched_batch['total_enrolled'] + 1;
                $newStatus = ($newCount >= $matched_batch['max_trainees']) ? 'Full' : 'Open';

                $updateBatch = $pdo->prepare("UPDATE batches SET total_enrolled = ?, status = ? WHERE batch_id = ?");
                $updateBatch->execute([$newCount, $newStatus, $batchId]);
            }
        }
        $data['batchId'] = $batchId; // Store for SQL insert

        // Enrollment Generation Logic (Sequential STU-YYYY-XXX)
        $enrollmentNo = $data['enrollmentNo'];
        if (empty($enrollmentNo)) {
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
            $enrollmentNo = $enrollPrefix . sprintf('%03d', $nextEnrollNum);
            $data['enrollmentNo'] = $enrollmentNo; // Add to data for Sheets
        }

        // 1. MySQL Operations (Backup/Dashboard)
        $pdo->beginTransaction();

        if ($isManual) {
            // INSERT New Enquiry
            $sqlEnq = "INSERT INTO enquiries 
                       (enquiry_id, enrollment_no, first_name, middle_name, surname, father_name, mother_name, 
                        full_name, dob, gender, category, identity_doc, address, training_objective, 
                        photo_path, signature_path, status, email, phone, phone_home, course, preferred_timing, batch_id, submission_date, is_direct_registration)
                       VALUES 
                       (:enquiry_id, :enrollment_no, :first_name, :middle_name, :surname, :father_name, :mother_name, 
                        :full_name, :dob, :gender, :category, :identity_doc, :address, :training_objective, 
                        :photo_path, :signature_path, 'Admitted', :email, :phone, :phone_home, :course, :preferred_timing, :batch_id, CURDATE(), 1)";

            $fullName = trim(($data['surname'] ?? '') . ' ' . ($data['firstName'] ?? '') . ' ' . ($data['middleName'] ?? ''));
            $identityDoc = ($data['identityType'] ?? '') . ': ' . ($data['identityNo'] ?? '');

            // Sync fields for Google Sheets
            $data['identityDoc'] = $identityDoc;
            $data['phoneHome'] = $data['altMobile'] ?? '';

            $stmt = $pdo->prepare($sqlEnq);
            $stmt->execute([
                'enquiry_id' => $enquiryId,
                'enrollment_no' => $enrollmentNo,
                'first_name' => $data['firstName'] ?? null,
                'middle_name' => $data['middleName'] ?? null,
                'surname' => $data['surname'] ?? null,
                'father_name' => $data['fatherName'] ?? null,
                'mother_name' => $data['motherName'] ?? null,
                'full_name' => $fullName,
                'dob' => $data['dob'] ?? null,
                'gender' => $data['gender'] ?? null,
                'category' => $data['category'] ?? null,
                'identity_doc' => $identityDoc,
                'address' => $data['address'] ?? null,
                'training_objective' => $data['trainingObjective'] ?? null,
                'photo_path' => $localPhotoPath,
                'signature_path' => $localSignPath,
                'email' => $data['email'] ?? '',
                'phone' => $data['phoneMobile'] ?? '',
                'phone_home' => $data['altMobile'] ?? '',
                'course' => $data['course'] ?? '',
                'preferred_timing' => $data['preferredTiming'] ?? null,
                'batch_id' => $data['batchId'] ?? null
            ]);

            // INSERT New Admission Record (Fee Tracking)
            $sqlAdm = "INSERT INTO admissions (enrolment_no, enquiry_id, student_name, admission_date, total_fees, paid_fees, fee_status, is_registered)
                       VALUES (:enrolment_no, :enquiry_id, :student_name, CURDATE(), 0.00, 0.00, 'Unpaid', 1)";

            $stmtAdm = $pdo->prepare($sqlAdm);
            $stmtAdm->execute([
                'enrolment_no' => $enrollmentNo,
                'enquiry_id' => $enquiryId,
                'student_name' => $fullName
            ]);

        } else {
            // 1. UPDATE Existing Enquiry (Promotion Logic)
            $sql = "UPDATE enquiries SET 
                    enrollment_no = :enrollment_no,
                    first_name = :first_name,
                    middle_name = :middle_name,
                    surname = :surname,
                    father_name = :father_name,
                    mother_name = :mother_name,
                    dob = :dob,
                    gender = :gender,
                    category = :category,
                    identity_doc = :identity_doc,
                    address = :address,
                    training_objective = :training_objective,
                    photo_path = :photo_path,
                    signature_path = :signature_path,
                    phone = :phone,
                    phone_home = :phone_home,
                    course = :course,
                    preferred_timing = :preferred_timing,
                    batch_id = :batch_id,
                    status = 'Admitted'
                    WHERE enquiry_id = :enquiry_id";

            $identityDoc = ($data['identityType'] ?? '') . ': ' . ($data['identityNo'] ?? '');

            // Update data array for Google Sheets Sync downstream
            $data['identityDoc'] = $identityDoc;
            $data['phoneHome'] = $data['altMobile'] ?? '';

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                'enrollment_no' => $enrollmentNo,
                'first_name' => $data['firstName'] ?? null,
                'middle_name' => $data['middleName'] ?? null,
                'surname' => $data['surname'] ?? null,
                'father_name' => $data['fatherName'] ?? null,
                'mother_name' => $data['motherName'] ?? null,
                'dob' => $data['dob'] ?? null,
                'gender' => $data['gender'] ?? null,
                'category' => $data['category'] ?? null,
                'identity_doc' => $identityDoc,
                'address' => $data['address'] ?? null,
                'training_objective' => $data['trainingObjective'] ?? null,
                'photo_path' => $localPhotoPath,
                'signature_path' => $localSignPath,
                'phone' => $data['phoneMobile'] ?? '',
                'phone_home' => $data['altMobile'] ?? '',
                'course' => $data['course'] ?? '',
                'preferred_timing' => $data['preferredTiming'] ?? null,
                'batch_id' => $data['batchId'] ?? null,
                'enquiry_id' => $enquiryId
            ]);

            // 2. INSERT Admission Record (Fee Tracking) for existing enquiry
            $fullName = trim(($data['surname'] ?? '') . ' ' . ($data['firstName'] ?? '') . ' ' . ($data['middleName'] ?? ''));
            $sqlAdm = "INSERT INTO admissions (enrolment_no, enquiry_id, student_name, admission_date, total_fees, paid_fees, fee_status, is_registered)
                       VALUES (:enrolment_no, :enquiry_id, :student_name, CURDATE(), 0.00, 0.00, 'Unpaid', 1)
                       ON DUPLICATE KEY UPDATE student_name = :student_name_update, is_registered = 1";

            $stmtAdm = $pdo->prepare($sqlAdm);
            $stmtAdm->execute([
                'enrolment_no' => $enrollmentNo,
                'enquiry_id' => $enquiryId,
                'student_name' => $fullName,
                'student_name_update' => $fullName
            ]);
        }

        $pdo->commit();

        // 2. Sync to Google Sheets (Registration Sheet) - PRIMARY
        $google_script_url = "https://script.google.com/macros/s/AKfycbz_7B4j_9y4_u_g_O_7_v_f_f_g_h_i_j_k_l_m_n_o_p/exec"; // Placeholder
        $script_content = @file_get_contents('script.js');
        if ($script_content && preg_match('/SCRIPT_URL\s*=\s*[\'"]([^\'"]+)[\'"]/', $script_content, $matches)) {
            $google_script_url = $matches[1];
        }

        $options = [
            'http' => [
                'header' => "Content-type: application/json\r\n",
                'method' => 'POST',
                'content' => json_encode($data),
                'timeout' => 15
            ]
        ];

        $context = stream_context_create($options);
        $sheet_result = @file_get_contents($google_script_url, false, $context);

        echo json_encode(['success' => true, 'redirect' => 'admin_dashboard.php']);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>