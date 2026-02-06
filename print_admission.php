<?php
require_once 'db_connect.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    die("Unauthorized access.");
}

$enrollment_no = $_GET['enrollment_no'] ?? '';
if (!$enrollment_no) {
    die("Enrollment Number required.");
}

try {
    // Join admissions with enquiries and batches for full report
    $stmt = $pdo->prepare("
        SELECT a.*, e.*, b.course_name as batch_course, b.time_slot, b.start_date as batch_start
        FROM admissions a
        JOIN enquiries e ON a.enquiry_id = e.enquiry_id
        LEFT JOIN batches b ON e.batch_id = b.batch_id
        WHERE a.enrolment_no = ?
    ");
    $stmt->execute([$enrollment_no]);
    $stu = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$stu) {
        die("Student record not found.");
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Admission Form -
        <?php echo $stu['enrolment_no']; ?>
    </title>
    <style>
        :root {
            --primary-color: #000;
            --secondary-color: #444;
            --border-color: #000;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 40px;
            color: var(--primary-color);
            background: #fff;
            line-height: 1.4;
        }

        .header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 10px;
        }

        .header-logo {
            width: 80px;
        }

        .header-logo img {
            max-width: 100%;
            height: auto;
        }

        .header-center {
            flex: 1;
            text-align: center;
            padding: 0 20px;
        }

        .header-center h1 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
            font-weight: bold;
        }

        .header-center p {
            margin: 2px 0;
            font-size: 15px;
            font-weight: bold;
        }

        .header-right {
            width: 180px;
            border: 1px solid #000;
            padding: 5px;
            font-size: 11px;
            text-align: left;
            line-height: 1.4;
        }

        .form-title {
            text-align: center;
            font-size: 20px;
            font-weight: bold;
            margin: 15px 0;
            text-decoration: underline;
            text-transform: uppercase;
        }

        .meta-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .student-photo {
            float: right;
            width: 130px;
            height: 160px;
            border: 2px solid var(--border-color);
            margin-left: 20px;
            margin-bottom: 20px;
            text-align: center;
        }

        .student-photo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }

        .section {
            margin-bottom: 25px;
            clear: both;
        }

        .section-header {
            background: #f2f2f2;
            padding: 5px 10px;
            font-weight: bold;
            border-left: 5px solid var(--primary-color);
            margin-bottom: 10px;
            text-transform: uppercase;
            font-size: 14px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 30px;
            padding: 0 10px;
        }

        .info-item {
            display: flex;
            border-bottom: 1px solid #eee;
            padding: 4px 0;
        }

        .label {
            font-weight: bold;
            width: 150px;
            font-size: 13px;
        }

        .value {
            flex: 1;
            font-size: 13px;
        }

        .full-width {
            grid-column: span 2;
        }

        .fee-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .fee-table th,
        .fee-table td {
            border: 1px solid var(--border-color);
            padding: 8px;
            text-align: left;
            font-size: 13px;
        }

        .fee-table th {
            background: #f9f9f9;
        }

        .footer {
            margin-top: 60px;
            display: flex;
            justify-content: space-between;
            padding: 0 20px;
        }

        .sig-box {
            text-align: center;
            width: 180px;
        }

        .sig-line {
            border-top: 1px solid var(--primary-color);
            margin-top: 45px;
            padding-top: 5px;
            font-size: 12px;
            font-weight: bold;
        }

        .terms {
            margin-top: 40px;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }

        @media print {
            .no-print {
                display: none;
            }

            body {
                padding: 10px;
            }

            @page {
                size: A4;
                margin: 1.5cm;
            }
        }
    </style>
</head>

<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()"
            style="padding: 10px 20px; cursor: pointer; background: #333; color: #fff; border: none; border-radius: 4px;">Print
            Admission Letter</button>
        <button onclick="window.close()"
            style="padding: 10px 20px; cursor: pointer; border: 1px solid #333; border-radius: 4px; margin-left:10px;">Close
            Window</button>
    </div>

    <div class="header">
        <div class="header-logo">
            <img src="images/idemi_logo.png" alt="IDEMI Logo">
        </div>
        <div class="header-center">
            <h1>INSTITUTE FOR DESIGN OF ELECTRICAL MEASURING INSTRUMENTS</h1>
            <p>Mumbai - 22</p>
            <p>MSME - Technology Center</p>
            <div class="form-title">ADMISSION FORM</div>
        </div>
    </div>
    <hr style="border: 0.5px solid #000; margin-bottom: 20px;">

    <div class="meta-info">
        <span>Enrollment No:
            <?php echo $stu['enrolment_no']; ?>
        </span>
        <span>Date of Admission:
            <?php echo date('d-M-Y', strtotime($stu['admission_date'])); ?>
        </span>
    </div>

    <div class="student-photo">
        <?php if ($stu['photo_path']): ?>
            <img src="<?php echo $stu['photo_path']; ?>" alt="Photo">
        <?php else: ?>
            <div style="padding-top: 65px; font-size: 12px; color: #aaa;">STUDENT<br>PHOTO</div>
        <?php endif; ?>
    </div>

    <div class="section">
        <div class="section-header">Personal Information</div>
        <div class="info-grid">
            <div class="info-item full-width">
                <span class="label">Full Name:</span>
                <span class="value">
                    <?php echo $stu['full_name']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Date of Birth:</span>
                <span class="value">
                    <?php echo date('d-m-Y', strtotime($stu['dob'])); ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Gender / Category:</span>
                <span class="value">
                    <?php echo $stu['gender'] . ' / ' . $stu['category']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Primary Mobile:</span>
                <span class="value">
                    <?php echo $stu['phone']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Email ID:</span>
                <span class="value">
                    <?php echo $stu['email']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Father's Name:</span>
                <span class="value">
                    <?php echo $stu['father_name'] ?? 'N/A'; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Mother's Name:</span>
                <span class="value">
                    <?php echo $stu['mother_name'] ?? 'N/A'; ?>
                </span>
            </div>
            <div class="info-item full-width">
                <span class="label">Permanent Address:</span>
                <span class="value">
                    <?php echo $stu['address']; ?>
                </span>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-header">Course & Batch Details</div>
        <div class="info-grid">
            <div class="info-item full-width">
                <span class="label">Course Admitted:</span>
                <span class="value">
                    <?php echo $stu['course']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Batch ID:</span>
                <span class="value">#
                    <?php echo $stu['batch_id'] ?? 'Not Assigned'; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Batch Time:</span>
                <span class="value">
                    <?php echo $stu['time_slot'] ?? 'Pending'; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Batch Start Date:</span>
                <span class="value">
                    <?php echo $stu['batch_start'] ? date('d-M-Y', strtotime($stu['batch_start'])) : 'TBD'; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Identity Proof:</span>
                <span class="value">
                    <?php echo $stu['identity_doc'] ?? 'N/A'; ?>
                </span>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-header">Fee Structure & Payment Status</div>
        <table class="fee-table">
            <thead>
                <tr>
                    <th>Particulars</th>
                    <th>Amount (INR)</th>
                    <th>Payment Status</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Total Course Fees</td>
                    <td>₹
                        <?php echo number_format($stu['total_fees'], 2); ?>
                    </td>
                    <td rowspan="3" style="vertical-align: middle; text-align: center; font-weight: bold;">
                        <?php echo strtoupper($stu['fee_status']); ?>
                    </td>
                    <td>Authorized Allocation</td>
                </tr>
                <tr>
                    <td>Fees Paid To Date</td>
                    <td>₹
                        <?php echo number_format($stu['paid_fees'], 2); ?>
                    </td>
                    <td>Via ERP / Admin</td>
                </tr>
                <tr>
                    <td>Balance Outstanding</td>
                    <td style="color: <?php echo ($stu['total_fees'] - $stu['paid_fees'] > 0) ? 'red' : 'green'; ?>;">
                        ₹
                        <?php echo number_format($stu['total_fees'] - $stu['paid_fees'], 2); ?>
                    </td>
                    <td>Net Payable</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="footer">
        <div class="sig-box">
            <div class="sig-line">Director / Principal</div>
        </div>
        <div class="sig-box">
            <div class="sig-line">Academic Coordinator</div>
        </div>
        <div class="sig-box">
            <?php if ($stu['signature_path']): ?>
                <img src="<?php echo $stu['signature_path']; ?>" alt="Signature" style="max-height: 40px; width: auto;"><br>
            <?php endif; ?>
            <div class="sig-line">Student Signature</div>
        </div>
    </div>

    <div class="terms">
        <strong>Terms & Conditions:</strong>
        <ol>
            <li>Admission is provisional subject to verification of certificates and payment of balance fees.</li>
            <li>Fees once paid are non-refundable under any circumstances.</li>
            <li>The institute reserves the right to change batch timings or reschedule classes.</li>
            <li>Student must maintain at least 75% attendance for certification eligibility.</li>
        </ol>
    </div>
</body>

</html>