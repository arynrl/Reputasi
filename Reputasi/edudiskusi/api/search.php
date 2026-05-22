<?php
/**
 * EduDiskusi - Search API
 */
define('JSON_MODE', true);
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    jsonResponse(false, 'Harap login terlebih dahulu');
}

$q = trim($_GET['q'] ?? '');
$type = $_GET['type'] ?? 'full';

if (strlen($q) < 2) {
    jsonResponse(true, 'Masukkan minimal 2 karakter', ['users' => [], 'hashtags' => [], 'posts' => []]);
}

try {
    // 1. Search Users
    $uStmt = $pdo->prepare("
        SELECT id, username, full_name, avatar 
        FROM users 
        WHERE (username LIKE ? OR full_name LIKE ?) AND is_active = 1
        LIMIT 5
    ");
    $searchTerm = "%{$q}%";
    $uStmt->execute([$searchTerm, $searchTerm]);
    $users = $uStmt->fetchAll();

    $formattedUsers = [];
    foreach ($users as $u) {
        $formattedUsers[] = [
            'id' => $u['id'],
            'username' => $u['username'],
            'full_name' => $u['full_name'],
            'avatar_url' => avatarUrl($u['avatar'], $u['username'])
        ];
    }

    // 2. Search Hashtags (remove # if present)
    $cleanHash = ltrim($q, '#');
    $hStmt = $pdo->prepare("
        SELECT id, name, post_count 
        FROM hashtags 
        WHERE name LIKE ? 
        ORDER BY post_count DESC 
        LIMIT 5
    ");
    $hStmt->execute(["%{$cleanHash}%"]);
    $hashtags = $hStmt->fetchAll();

    $formattedHashtags = [];
    foreach ($hashtags as $h) {
        $formattedHashtags[] = [
            'id' => $h['id'],
            'name' => htmlspecialchars($h['name']),
            'post_count' => (int)$h['post_count']
        ];
    }

    jsonResponse(true, 'Sukses', [
        'users' => $formattedUsers,
        'hashtags' => $formattedHashtags
    ]);

} catch (PDOException $e) {
    jsonResponse(false, 'Database error: ' . $e->getMessage());
}
