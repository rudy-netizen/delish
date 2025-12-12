<?php
session_start();

require_once __DIR__ . '/../src/lib/database.php';
require_once __DIR__ . '/../src/lib/auth.php';

// Simple routing for the admin panel
$page = $_GET['page'] ?? 'dashboard';

// All admin pages except for the login page require authentication.
if ($page !== 'login' && !is_logged_in()) {
    header('Location: /admin.php?page=login');
    exit;
}

// Handle logout action
if ($page === 'logout') {
    logout();
    header('Location: /admin.php?page=login');
    exit;
}

// Load the appropriate controller based on the 'page' parameter
$controllerPath = __DIR__ . "/../src/controllers/admin/{$page}.php";

if (file_exists($controllerPath)) {
    require $controllerPath;
} else {
    // Handle 404 - Page not found
    http_response_code(404);
    echo "<h1>404 - Page Not Found</h1>";
    // In a real app, you would have a nicer 404 template.
}
