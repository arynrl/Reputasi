<?php
/**
 * EduDiskusi - Auth API
 */
define('JSON_MODE', true);
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? '';

if (empty($action)) {
    jsonResponse(false, 'Aksi tidak valid');
}

try {
    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            jsonResponse(false, 'Email dan password wajib diisi');
        }

        // Cari user
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            jsonResponse(false, 'Email atau password salah');
        }

        if (!password_verify($password, $user['password'])) {
            jsonResponse(false, 'Email atau password salah');
        }

        if (!$user['is_active']) {
            jsonResponse(false, 'Akun Anda dinonaktifkan');
        }

        // Login user
        loginUser($user);

        // Update last seen
        $pdo->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?")->execute([$user['id']]);

        jsonResponse(true, 'Login berhasil', ['redirect' => BASE_URL . '/index.php']);
    } 
    
    elseif ($action === 'register') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = strtolower(trim($_POST['username'] ?? ''));
        $email = strtolower(trim($_POST['email'] ?? ''));
        $jenjang = $_POST['jenjang'] ?? 'Umum';
        $password = $_POST['password'] ?? '';

        if (empty($fullName) || empty($username) || empty($email) || empty($password)) {
            jsonResponse(false, 'Semua kolom wajib diisi');
        }

        if (!preg_match('/^[a-zA-Z0-9_]{4,20}$/', $username)) {
            jsonResponse(false, 'Username harus 4-20 karakter alfanumerik atau underscore');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(false, 'Format email tidak valid');
        }

        if (strlen($password) < 6) {
            jsonResponse(false, 'Password minimal 6 karakter');
        }

        // Cek username terdaftar
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            jsonResponse(false, 'Username sudah digunakan oleh orang lain');
        }

        // Cek email terdaftar
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            jsonResponse(false, 'Email sudah terdaftar');
        }

        // Insert user baru
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, jenjang, role) VALUES (?, ?, ?, ?, ?, 'user')");
        $stmt->execute([$username, $email, $hashedPassword, $fullName, $jenjang]);
        
        $newUserId = $pdo->lastInsertId();
        
        // Fetch new user to login
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$newUserId]);
        $user = $stmt->fetch();

        loginUser($user);

        jsonResponse(true, 'Pendaftaran berhasil, selamat datang!', ['redirect' => BASE_URL . '/index.php']);
    } 
    
    else {
        jsonResponse(false, 'Aksi tidak didukung');
    }
} catch (PDOException $e) {
    jsonResponse(false, 'Database error: ' . $e->getMessage());
} catch (Exception $e) {
    jsonResponse(false, 'Error: ' . $e->getMessage());
}