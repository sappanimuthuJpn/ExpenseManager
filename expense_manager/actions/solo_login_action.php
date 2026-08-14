<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        header("Location: ../index.php?error=" . urlencode("Please fill in all fields."));
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../index.php?error=" . urlencode("Invalid email format."));
        exit();
    }

    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            header("Location: ../index.php?error=" . urlencode("Account does not exist with this email address."));
            exit();
        }

        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_name']  = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];

            header("Location: ../dashboard.php");
            exit();
        } else {
            header("Location: ../index.php?error=" . urlencode("Incorrect password."));
            exit();
        }

    } catch (PDOException $e) {
        header("Location: ../index.php?error=" . urlencode("DB Error: " . $e->getMessage()));
        exit();
    }
} else {
    header("Location: ../index.php");
    exit();
}