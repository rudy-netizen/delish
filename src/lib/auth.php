<?php

function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: /admin.php?page=login');
        exit;
    }
}

function login(string $username, string $password): bool {
    $pdo = get_db_connection();

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Regenerate session ID to prevent session fixation
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        return true;
    }

    return false;
}

function logout(): void {
    // Unset all session variables
    $_SESSION = [];

    // Destroy the session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    session_destroy();
}

function current_user_role(): ?string {
    return $_SESSION['role'] ?? null;
}

function has_role(string $role): bool {
    return current_user_role() === $role;
}

// A simple utility to hash a password. You would run this from a command-line script
// to create your first admin user. E.g., php -r "require 'src/lib/auth.php'; echo hash_password('your_password');"
function hash_password(string $password): string {
    return password_hash($password, PASSWORD_DEFAULT);
}
