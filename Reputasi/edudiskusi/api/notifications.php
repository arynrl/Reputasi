<?php
/**
 * EduDiskusi - Notifications API
 */
define('JSON_MODE', true);
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    jsonResponse(false, 'Harap login terlebih dahulu');
}

$user_id = $_SESSION['user']['id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $action = $_GET['action'] ?? '';

        if ($action === 'count') {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$user_id]);
            $count = (int)$stmt->fetchColumn();
            jsonResponse(true, 'Sukses', ['count' => $count]);
        } 
        
        elseif ($action === 'get') {
            $stmt = $pdo->prepare("
                SELECT n.*, u.username as from_username, u.full_name as from_full_name, u.avatar as from_avatar
                FROM notifications n
                LEFT JOIN users u ON n.from_user_id = u.id
                WHERE n.user_id = ?
                ORDER BY n.created_at DESC
                LIMIT 30
            ");
            $stmt->execute([$user_id]);
            $notifs = $stmt->fetchAll();

            $formatted = [];
            foreach ($notifs as $n) {
                $formatted[] = [
                    'id' => $n['id'],
                    'post_id' => $n['post_id'],
                    'comment_id' => $n['comment_id'],
                    'type' => $n['type'],
                    'message' => ($n['from_username'] ? htmlspecialchars($n['from_full_name']) . ' ' : '') . htmlspecialchars($n['message']),
                    'from_username' => $n['from_username'],
                    'from_avatar' => avatarUrl($n['from_avatar'], $n['from_username'] ?? 'System'),
                    'time_ago' => timeAgo($n['created_at']),
                    'is_read' => (bool)$n['is_read']
                ];
            }

            jsonResponse(true, 'Sukses', ['notifications' => $formatted]);
        } 
        
        else {
            jsonResponse(false, 'Aksi tidak valid');
        }
    } 
    
    elseif ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'mark_read') {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$user_id]);
            jsonResponse(true, 'Semua notifikasi ditandai dibaca');
        } 
        
        else {
            jsonResponse(false, 'Aksi tidak valid');
        }
    }
} catch (PDOException $e) {
    jsonResponse(false, 'Database error: ' . $e->getMessage());
}
