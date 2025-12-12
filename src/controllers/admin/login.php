<?php

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if (login($username, $password)) {
        header('Location: /admin.php?page=dashboard');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}

// Load the login view
require __DIR__ . '/../../../templates/admin/login.php';
