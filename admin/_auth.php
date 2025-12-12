<?php
session_start();

function requireLogin() {
    if (!isset($_SESSION['user_logged_in'])) {
        header('Location: login.php');
        exit;
    }
}

function login($password) {
    global $pdo;

    // Fetch the hashed password from the database
    $stmt = $pdo->prepare("SELECT key_value FROM configurations WHERE key_name = 'admin_password'");
    $stmt->execute();
    $hashed_password = $stmt->fetchColumn();

    if ($hashed_password && password_verify($password, $hashed_password)) {
        $_SESSION['user_logged_in'] = true;
        return true;
    }

    return false;
}

function logout() {
    session_start();
    session_destroy();
    header('Location: login.php');
    exit;
}
