<?php
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id      = $_SESSION['user_id'];
    $expense_date = $_POST['expense_date'] ?? date('Y-m-d');
    $category     = trim($_POST['category'] ?? 'Other');
    $description  = trim($_POST['description'] ?? '');
    $pay_mode     = trim($_POST['pay_mode'] ?? 'Cash');
    $amount_type  = trim($_POST['amount_type'] ?? 'JPY');
    $amount       = (float)($_POST['amount'] ?? 0);
    $tax_rate     = (float)($_POST['tax_rate'] ?? 0);
    $paid_by      = trim($_POST['paid_by'] ?? '');
    $paid_to      = trim($_POST['paid_to'] ?? '');
    $type         = trim($_POST['type'] ?? 'Personal');
    $status       = trim($_POST['status'] ?? 'UnPaid');
    $notes        = trim($_POST['notes'] ?? '');

    // Total Amount Calculation with Tax
    $total_amount = $amount + ($amount * ($tax_rate / 100));

    try {
        $sql = "INSERT INTO expenses (user_id, expense_date, category, description, pay_mode, amount_type, amount, tax_rate, total_amount, paid_by, paid_to, type, status, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $user_id, $expense_date, $category, $description, $pay_mode, 
            $amount_type, $amount, $tax_rate, $total_amount, $paid_by, 
            $paid_to, $type, $status, $notes
        ]);

        header("Location: ../dashboard.php");
        exit();
    } catch (PDOException $e) {
        die("Error adding expense: " . $e->getMessage());
    }
}