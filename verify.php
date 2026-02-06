<?php
session_start();
require_once 'db_connect.php'; // Ensure you have this or standard connection

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['enquiry_id'] ?? '';
    $mobile = $_POST['mobile'] ?? '';
    $email = $_POST['email'] ?? '';

    if ($id && $mobile && $email) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM enquiries WHERE enquiry_id = ? AND phone = ? AND email = ?");
            $stmt->execute([$id, $mobile, $email]);
            $enquiry = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($enquiry) {
                // Success! Store in session and redirect
                $_SESSION['verified_enquiry'] = $enquiry;
                header("Location: registration.php");
                exit;
            } else {
                $error = "Verification Failed: Details do not match our records.";
            }
        } catch (Exception $e) {
            $error = "System Error: " . $e->getMessage();
        }
    } else {
        $error = "All fields are required.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Verification - IDEMI</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        .verify-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-body);
            padding: 20px;
        }

        .verify-card {
            background: var(--bg-card);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            border: 1px solid var(--border-glass);
            width: 100%;
            max-width: 450px;
            text-align: center;
        }

        .verify-logo {
            width: 80px;
            /* Reduced specific logo size */
            margin-bottom: 20px;
        }

        .verify-title {
            color: var(--text-primary);
            font-size: 24px;
            margin-bottom: 10px;
        }

        .verify-desc {
            color: var(--text-secondary);
            font-size: 14px;
            margin-bottom: 30px;
            line-height: 1.5;
        }

        .error-msg {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <div class="theme-toggle">
        <button id="themeBtn" title="Toggle Light/Dark Mode">🌓</button>
    </div>

    <div class="verify-container">
        <div class="verify-card">
            <img src="images/idemi_logo.png" alt="IDEMI" class="verify-logo">
            <h1 class="verify-title">Student Verification</h1>
            <p class="verify-desc">Please verify your identity to access the admission form. These details must match
                your enquiry record.</p>

            <?php if ($error): ?>
                <div class="error-msg">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group" style="text-align: left;">
                    <label>Enquiry ID</label>
                    <input type="text" name="enquiry_id" placeholder="ENQ-202X-XX" required
                        value="<?php echo htmlspecialchars($_POST['enquiry_id'] ?? ''); ?>">
                </div>

                <div class="form-group" style="text-align: left;">
                    <label>Registered Mobile</label>
                    <input type="tel" name="mobile" placeholder="98765 43210" required
                        value="<?php echo htmlspecialchars($_POST['mobile'] ?? ''); ?>">
                </div>

                <div class="form-group" style="text-align: left;">
                    <label>Registered Email</label>
                    <input type="email" name="email" placeholder="student@example.com" required
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; margin-top: 10px;">
                    Verify & Proceed →
                </button>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
</body>

</html>