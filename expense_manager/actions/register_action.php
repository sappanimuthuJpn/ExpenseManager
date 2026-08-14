<?php
// ERROR REPORTING: 500 error-க்கு பதிலாக உண்மையான பிழையை திரையில் காட்டும்
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/../config/db.php'; // DB Connection

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = trim($_POST['password'] ?? '');

    // 1. Validation
    if (empty($full_name) || empty($email) || empty($password)) {
        die("Error: All fields are required.");
    }

    try {
        // 2. Check if Email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            die("Error: This email is already registered.");
        }

        // 3. Hash Password
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);

        // 4. Insert into Database
        // முக்கியம்: உங்கள் டேபிளில் உள்ள column பெயர்கள் இதோடு ஒத்துப்போகிறதா என்று பாருங்கள்
        $sql = "INSERT INTO users (full_name, email, password) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if ($stmt->execute([$full_name, $email, $hashed_password])) {
            header("Location: ../index.php?success=" . urlencode("Account created! Please login."));
            exit();
        } else {
            die("Error: Failed to register user.");
        }

    } catch (PDOException $e) {
        die("Database Error: " . $e->getMessage());
    }
} else {
    header("Location: ../register.php");
    exit();
}