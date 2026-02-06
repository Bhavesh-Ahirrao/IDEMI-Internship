<?php
session_start();
if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign Up - Training System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="admin-body">

    <div class="theme-toggle">
        <button id="themeBtn" title="Switch Theme">🌙</button>
    </div>

    <script>
        // Inline Theme Logic for Signup
        (function () {
            const savedTheme = localStorage.getItem('theme') || 'dark';
            document.documentElement.setAttribute('data-theme', savedTheme);

            document.addEventListener('DOMContentLoaded', () => {
                const btn = document.getElementById('themeBtn');
                if (btn) {
                    btn.textContent = (savedTheme === 'dark') ? '🌙' : '☀️';

                    btn.addEventListener('click', () => {
                        const current = document.documentElement.getAttribute('data-theme');
                        const newTheme = (current === 'dark') ? 'light' : 'dark';
                        document.documentElement.setAttribute('data-theme', newTheme);
                        localStorage.setItem('theme', newTheme);
                        btn.textContent = (newTheme === 'dark') ? '🌙' : '☀️';
                    });
                }
            });
        })();
    </script>

    <div class="container login-container">
        <div class="form-card login-card">
            <header class="modern-header">
                <img src="images/idemi_logo.png" alt="IDEMI Logo" class="header-logo">
                <h1>Admin Sign Up</h1>
                <p>Register a new administrator account</p>
            </header>

            <form id="signupForm" method="POST" action="process_signup.php">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" name="full_name" id="full_name" required placeholder="Enter full name">
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" required placeholder="Choose a username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required placeholder="Choose a password">
                </div>
                <?php if (isset($_GET['error'])): ?>
                    <p class="error-text">
                        <?php
                        if ($_GET['error'] == 'exists')
                            echo "Username already exists.";
                        else if ($_GET['error'] == 'empty')
                            echo "Please fill all fields.";
                        else
                            echo "System error occurred.";
                        ?>
                    </p>
                <?php endif; ?>
                <div class="form-footer">
                    <button type="submit" class="btn-primary">Register Account</button>
                    <p class="switch-text">Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </form>
        </div>
    </div>
</body>

</html>