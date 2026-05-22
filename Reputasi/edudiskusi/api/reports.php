<?php
/**
 * EduDiskusi - Reports API
 */
define('JSON_MODE', true);
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    jsonResponse(false, 'Harap login terlebih dahulu');
}

$action = $_POST['action'] ?? '';
$reporter_id = $_SESSION['user']['id'];

if ($action !== 'report_post') {
    jsonResponse(false, 'Aksi tidak valid');
}

try {
    $post_id = (int)($_POST['post_id'] ?? 0);
    $reason_input = strtolower(trim($_POST['reason'] ?? ''));

    if (empty($post_id)) {
        jsonResponse(false, 'ID postingan tidak valid');
    }

    // Validate reason and map to enum
    $allowed_reasons = ['spam', 'inappropriate', 'harassment', 'misinformation', 'other'];
    $reason = 'other';
    foreach ($allowed_reasons as $allowed) {
        if (strpos($reason_input, $allowed) !== false) {
            $reason = $allowed;
            break;
        }
    }

    // Fetch the post to find the reported user
    $pStmt = $pdo->prepare("SELECT user_id FROM posts WHERE id = ? LIMIT 1");
    $pStmt->execute([$post_id]);
    $post = $pStmt->fetch();

    if (!$post) {
        jsonResponse(false, 'Postingan tidak ditemukan');
    }

    $reported_user_id = $post['user_id'];

    if ($reporter_id === (int)$reported_user_id) {
        jsonResponse(false, 'Anda tidak dapat melaporkan postingan Anda sendiri');
    }

    // Insert Report
    $stmt = $pdo->prepare("
        INSERT INTO reports (reporter_id, post_id, reported_user_id, reason, description)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$reporter_id, $post_id, $reported_user_id, $reason, $_POST['reason'] ?? '']);

    jsonResponse(true, 'Terima kasih atas laporan Anda. Laporan akan ditinjau oleh moderator.');

} catch (PDOException $e) {
    jsonResponse(false, 'Database error: ' . $e->getMessage());
}
