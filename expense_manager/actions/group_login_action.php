<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $group_code = strtoupper(trim($_POST['group_code'] ?? ''));
    $password   = trim($_POST['password'] ?? '');

    // 1. Empty Check
    if (empty($group_code) || empty($password)) {
        header("Location: ../index.php?error=" . urlencode("Please enter both Group Code and Password."));
        exit;
    }

    try {
        // 2. Query Database for Group
        $stmt = $conn->prepare("SELECT * FROM groups WHERE group_code = ?");
        $stmt->execute([$group_code]);
        $group = $stmt->fetch();

        // 3. Check if Group Exists
        if (!$group) {
            header("Location: ../index.php?error=" . urlencode("Group Code does not exist. Please check the code or create a new group."));
            exit;
        }

        // 4. Password Verification
        if (password_verify($password, $group['password'])) {
            $_SESSION['group_id']   = $group['id'];
            $_SESSION['group_name'] = $group['group_name'];
            $_SESSION['group_code'] = $group['group_code'];

            header("Location: ../group_dashboard.php");
            exit;
        } else {
            header("Location: ../index.php?error=" . urlencode("Incorrect Group Password. Please try again."));
            exit;
        }

    } catch (PDOException $e) {
        header("Location: ../index.php?error=" . urlencode("Database Error: " . $e->getMessage()));
        exit;
    }
} else {
    header("Location: ../index.php");
    exit;
}