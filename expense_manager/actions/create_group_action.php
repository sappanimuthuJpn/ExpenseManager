<?php
// Error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_name     = trim($_POST['admin_name'] ?? '');
    $admin_email    = trim($_POST['admin_email'] ?? '');
    $group_name     = trim($_POST['group_name'] ?? '');
    $group_code     = strtoupper(trim($_POST['group_code'] ?? ''));
    $group_password = trim($_POST['group_password'] ?? '');

    // Validation
    if (empty($admin_name) || empty($admin_email) || empty($group_name) || empty($group_code) || empty($group_password)) {
        header("Location: ../register.php?type=group&error=" . urlencode("All fields are required."));
        exit();
    }

    try {
        // 1. Check if Group Code already exists
        $stmt_check = $conn->prepare("SELECT id FROM groups WHERE group_code = ?");
        $stmt_check->execute([$group_code]);
        if ($stmt_check->fetch()) {
            header("Location: ../register.php?type=group&error=" . urlencode("Group Code already taken. Choose another."));
            exit();
        }

        // 2. Check if admin email already exists in users table or create new user
        $stmt_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt_email->execute([$admin_email]);
        $existing_user = $stmt_email->fetch(PDO::FETCH_ASSOC);

        if ($existing_user) {
            $user_id = $existing_user['id'];
        } else {
            $hashed_password = password_hash($group_password, PASSWORD_BCRYPT);
            $stmt_user = $conn->prepare("INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)");
            $stmt_user->execute([$admin_name, $admin_email, $hashed_password]);
            $user_id = $conn->lastInsertId();
        }

        // 3. Insert into groups table matching your columns: (group_name, group_code, password, created_by)
        $hashed_group_password = password_hash($group_password, PASSWORD_BCRYPT);
        $stmt_group = $conn->prepare("INSERT INTO groups (group_name, group_code, password, created_by) VALUES (?, ?, ?, ?)");
        $stmt_group->execute([$group_name, $group_code, $hashed_group_password, $user_id]);
        $group_id = $conn->lastInsertId();

        // 4. Set Session variables for group and user
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $admin_name;
        $_SESSION['group_id'] = $group_id;
        $_SESSION['group_code'] = $group_code;
        $_SESSION['group_name'] = $group_name;

        // Redirect to dashboard
        header("Location: ../dashboard.php");
        exit();

    } catch (PDOException $e) {
        header("Location: ../register.php?type=group&error=" . urlencode("Database Error: " . $e->getMessage()));
        exit();
    }
} else {
    header("Location: ../register.php?type=group");
    exit();
}