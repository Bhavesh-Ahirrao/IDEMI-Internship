<?php
// auth.php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        header("Location: login.php?error=empty");
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_user'] = $user['username'];
            $_SESSION['admin_name'] = $user['full_name'];
            $_SESSION['admin_role'] = $user['role']; // Store role (admin or staff)
            header("Location: admin_dashboard.php");
            exit;
        } else {
            header("Location: login.php?error=invalid");
            exit;
        }
    } catch (Exception $e) {
        header("Location: login.php?error=system");
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}
?>