<?php
require_once 'db_connect.php';
session_start();

if (!isset($_SESSION['admin_id'])) {
    die("Unauthorized access.");
}

$id = $_GET['id'] ?? '';
if (!$id) {
    die("Enquiry ID required.");
}

try {
    $stmt = $pdo->prepare("SELECT * FROM enquiries WHERE enquiry_id = ?");
    $stmt->execute([$id]);
    $enq = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$enq) {
        die("Enquiry not found.");
    }
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Enquiry Form -
        <?php echo $enq['enquiry_id']; ?>
    </title>
    <style>
        :root {
            --primary-color: #333;
            --border-color: #666;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 40px;
            color: var(--primary-color);
            background: #fff;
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
            font-size: 18px;
            font-weight: bold;
            margin: 15px 0;
            text-decoration: underline;
            text-transform: uppercase;
        }

        .student-photo {
            float: right;
            width: 120px;
            height: 150px;
            border: 1px solid var(--border-color);
            margin-left: 20px;
            text-align: center;
        }

        .student-photo img {
            max-width: 100%;
            max-height: 100%;
        }

        .info-section {
            margin-bottom: 20px;
            clear: both;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .info-item {
            display: flex;
            border-bottom: 1px dotted #ccc;
            padding: 5px 0;
        }

        .label {
            font-weight: bold;
            width: 160px;
        }

        .value {
            flex: 1;
        }

        .full-width {
            grid-column: span 2;
        }

        .footer {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
        }

        .sig-box {
            text-align: center;
            width: 200px;
        }

        .sig-line {
            border-top: 1px solid var(--primary-color);
            margin-top: 50px;
            padding-top: 5px;
        }

        @media print {
            .no-print {
                display: none;
            }

            body {
                padding: 20px;
            }

            @page {
                margin: 1cm;
            }
        }
    </style>
</head>

<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 10px 20px; cursor: pointer;">Print Form</button>
        <button onclick="window.close()" style="padding: 10px 20px; cursor: pointer;">Close</button>
    </div>

    <div class="header">
        <div class="header-logo">
            <img src="images/idemi_logo.png" alt="IDEMI Logo">
        </div>
        <div class="header-center">
            <h1>INSTITUTE FOR DESIGN OF ELECTRICAL MEASURING INSTRUMENTS</h1>
            <p>Mumbai - 22</p>
            <p>MSME - Technology Center</p>
            <div class="form-title">ENQUIRY FORM</div>
        </div>
    </div>
    <hr style="border: 0.5px solid #000; margin-bottom: 20px;">

    <div class="student-photo">
        <?php if ($enq['photo_path']): ?>
            <img src="<?php echo $enq['photo_path']; ?>" alt="Photo">
        <?php else: ?>
            <div style="padding-top: 60px;">PHOTO</div>
        <?php endif; ?>
    </div>

    <div class="info-section">
        <div class="info-grid">
            <div class="info-item">
                <span class="label">Enquiry ID:</span>
                <span class="value">
                    <?php echo $enq['enquiry_id']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Date:</span>
                <span class="value">
                    <?php echo date('d-m-Y', strtotime($enq['submission_date'] ?? $enq['created_at'])); ?>
                </span>
            </div>
            <div class="info-item full-width">
                <span class="label">Full Name:</span>
                <span class="value">
                    <?php echo $enq['full_name']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Email:</span>
                <span class="value">
                    <?php echo $enq['email']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Mobile:</span>
                <span class="value">
                    <?php echo $enq['phone']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Qualification:</span>
                <span class="value">
                    <?php echo $enq['qualification']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Category:</span>
                <span class="value">
                    <?php echo $enq['category']; ?>
                </span>
            </div>
            <div class="info-item full-width">
                <span class="label">Address:</span>
                <span class="value">
                    <?php echo $enq['address']; ?>
                </span>
            </div>
        </div>
    </div>

    <div class="info-section">
        <div class="form-title" style="background:#f9f9f9; text-align:left;">COURSE PREFERENCES</div>
        <div class="info-grid">
            <div class="info-item">
                <span class="label">Interested Course:</span>
                <span class="value">
                    <?php echo $enq['course']; ?>
                </span>
            </div>
            <div class="info-item">
                <span class="label">Preferred Timing:</span>
                <span class="value">
                    <?php echo $enq['preferred_timing'] ?? 'N/A'; ?>
                </span>
            </div>
            <div class="info-item full-width">
                <span class="label">Source:</span>
                <span class="value">
                    <?php echo $enq['reference']; ?>
                </span>
            </div>
        </div>
    </div>

    <div class="footer">
        <div class="sig-box">
            <div class="sig-line">Counselor Signature</div>
        </div>
        <div class="sig-box">
            <?php if ($enq['signature_path']): ?>
                <img src="<?php echo $enq['signature_path']; ?>" alt="Signature" style="max-height: 40px;"><br>
            <?php endif; ?>
            <div class="sig-line">Student Signature</div>
        </div>
    </div>

    <script>
        // Auto-print option
        // window.onload = () => window.print();
    </script>
</body>

</html>