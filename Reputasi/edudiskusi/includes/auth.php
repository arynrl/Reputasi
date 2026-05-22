<?php
/**
 * EduDiskusi - Authentication Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
ob_start();

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    return isset($_SESSION['user']['id']);
}

function currentUser() {
    global $pdo;
    if (!isLoggedIn()) {
        return null;
    }
    static $cachedUser = null;
    if ($cachedUser !== null) {
        return $cachedUser;
    }
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user']['id']]);
        $cachedUser = $stmt->fetch(PDO::FETCH_ASSOC);
        return $cachedUser ?: null;
    } catch (PDOException $e) {
        return null;
    }
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    $user = currentUser();
    if (($user['role'] ?? '') !== 'admin') {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

function loginUser(array $user) {
    $_SESSION['user'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email']
    ];
}

function logoutUser() {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}