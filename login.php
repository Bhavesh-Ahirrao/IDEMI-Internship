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
    <title>Admin Login - Training System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="admin-body">

    <div class="theme-toggle">
        <button id="themeBtn" title="Switch Theme">🌙</button>
    </div>

    <script>
        // Inline Theme Logic for Login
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
            <header class="modern-header" style="justify-content: center;">
                <div class="header-content" style="text-align: center;">
                    <img src="images/idemi_logo.png" alt="IDEMI Logo" class="header-logo"
                        style="margin: 0 auto 20px auto;">
                    <h1>Admin Login</h1>
                    <p>Training Enquiry & Admission System</p>
                </div>
            </header>

            <form id="loginForm" method="POST" action="auth.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" required placeholder="Enter your username"
                        autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required placeholder="Enter your password"
                        autocomplete="current-password">
                </div>

                <?php if (isset($_GET['error'])): ?>
                    <p class="error-text">⚠️ Invalid username or password.</p>
                <?php endif; ?>

                <?php if (isset($_GET['success'])): ?>
                    <p class="success-text" style="color: #4ade80; margin-bottom: 15px;">✅ Registration successful! Please
                        login.</p>
                <?php endif; ?>

                <div class="form-footer">
                    <button type="submit" class="btn-primary">Sign In</button>
                </div>
            </form>
        </div>
    </div>
</body>

</html>