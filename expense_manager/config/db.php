<?php
// InfinityFree Database Details
$host     = "sql211.infinityfree.com"; // Control Panel-la irukura MySQL Hostname
$db_name  = "if0_42218126_teams";            // Database Name
$username = "if0_42218126";            // MySQL Username
$password = "ls7104ls7104";    // Ungal VPanel Password-a inge podungga

try {
    // new mysqli-ku badhula new PDO irukkanum
    $conn = new PDO("mysql:host=" . $host . ";dbname=" . $db_name . ";charset=utf8mb4", $username, $password);
    
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Connection Error: " . $e->getMessage());
}
?>