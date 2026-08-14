<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function check_solo_auth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php?error=Please login first");
        exit;
    }
}

function check_group_auth() {
    if (!isset($_SESSION['group_id'])) {
        header("Location: index.php?error=Please login to group first");
        exit;
    }
}
?>