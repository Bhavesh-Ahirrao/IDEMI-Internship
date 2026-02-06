<?php
// process_signup.php
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = $_POST['full_name'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($full_name) || empty($username) || empty($password)) {
        header("Location: signup.php?error=empty");
        exit;
    }

    try {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            header("Location: signup.php?error=exists");
            exit;
        }

        // Hash password and insert
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (username, password, full_name, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$username, $hashedPassword, $full_name]);

        // Success - redirect to login
        header("Location: login.php?success=registered");
        exit;

    } catch (Exception $e) {
        header("Location: signup.php?error=system");
        exit;
    }
} else {
    header("Location: signup.php");
    exit;
}
?>