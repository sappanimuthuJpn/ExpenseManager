<?php
session_start();
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['group_id'])) {
        header("Location: ../index.php");
        exit;
    }

    $group_id   = $_SESSION['group_id'];
    $group_code = $_SESSION['group_code'];
    $user_email = trim($_POST['user_email']);

    if (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../group_dashboard.php?error=Invalid email address");
        exit;
    }

    // Member already added-ah nu check pannu
    $check = $conn->prepare("SELECT id FROM group_members WHERE group_id = ? AND user_email = ?");
    $check->execute([$group_id, $user_email]);

    if ($check->fetch()) {
        header("Location: ../group_dashboard.php?error=Member already in this group");
        exit;
    }

    // Add Member
    $stmt = $conn->prepare("INSERT INTO group_members (group_id, user_email, status) VALUES (?, ?, 'accepted')");
    if ($stmt->execute([$group_id, $user_email])) {
        
        // Automated Email Notification (InfinityFree standard mail or SMTP)
        $subject = "Group Invitation - Expense Manager";
        $message = "Hello,\n\nYou have been added to the expense group on Expense Manager!\n\nGroup Code: " . $group_code . "\nLogin using your group code to manage shared expenses.";
        $headers = "From: no-reply@" . $_SERVER['SERVER_NAME'];

        @mail($user_email, $subject, $message, $headers);

        header("Location: ../group_dashboard.php?success=Member added & invited successfully");
        exit;
    }
}