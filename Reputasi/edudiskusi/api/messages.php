<?php
/**
 * EduDiskusi - Messages API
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

        if ($action === 'get_conversations') {
            // Fetch users we have chatted with (either sender or receiver) along with the last message
            $stmt = $pdo->prepare("
                SELECT u.id, u.username, u.full_name, u.avatar,
                       (SELECT content FROM messages 
                        WHERE (sender_id = u.id AND receiver_id = ?) 
                           OR (sender_id = ? AND receiver_id = u.id)
                        ORDER BY created_at DESC LIMIT 1) as last_message,
                       (SELECT created_at FROM messages 
                        WHERE (sender_id = u.id AND receiver_id = ?) 
                           OR (sender_id = ? AND receiver_id = u.id)
                        ORDER BY created_at DESC LIMIT 1) as last_message_time,
                       (SELECT COUNT(*) FROM messages 
                        WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count
                FROM users u
                WHERE u.id IN (
                    SELECT DISTINCT CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END
                    FROM messages
                    WHERE sender_id = ? OR receiver_id = ?
                )
                ORDER BY last_message_time DESC
            ");
            $stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
            $conversations = $stmt->fetchAll();

            $formatted = [];
            foreach ($conversations as $c) {
                $formatted[] = [
                    'id' => (int)$c['id'],
                    'username' => $c['username'],
                    'full_name' => $c['full_name'],
                    'avatar_url' => avatarUrl($c['avatar'], $c['username']),
                    'last_message' => htmlspecialchars($c['last_message'] ?? ''),
                    'time_ago' => $c['last_message_time'] ? timeAgo($c['last_message_time']) : '',
                    'unread_count' => (int)$c['unread_count']
                ];
            }

            jsonResponse(true, 'Sukses', ['conversations' => $formatted]);
        } 
        
        elseif ($action === 'get_messages') {
            $other_user_id = (int)($_GET['user_id'] ?? 0);

            if (empty($other_user_id)) {
                jsonResponse(false, 'User ID tidak valid');
            }

            // Mark incoming messages as read
            $pdo->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0")
                ->execute([$other_user_id, $user_id]);

            // Fetch chat history
            $stmt = $pdo->prepare("
                SELECT m.*, u.username as sender_username
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                WHERE (m.sender_id = ? AND m.receiver_id = ?)
                   OR (m.sender_id = ? AND m.receiver_id = ?)
                ORDER BY m.created_at ASC
                LIMIT 100
            ");
            $stmt->execute([$user_id, $other_user_id, $other_user_id, $user_id]);
            $messages = $stmt->fetchAll();

            $formatted = [];
            foreach ($messages as $m) {
                $formatted[] = [
                    'id' => (int)$m['id'],
                    'sender_id' => (int)$m['sender_id'],
                    'receiver_id' => (int)$m['receiver_id'],
                    'content' => htmlspecialchars($m['content']),
                    'time_ago' => timeAgo($m['created_at']),
                    'is_me' => (int)$m['sender_id'] === $user_id
                ];
            }

            jsonResponse(true, 'Sukses', ['messages' => $formatted]);
        } 
        
        else {
            jsonResponse(false, 'Aksi tidak valid');
        }
    } 
    
    elseif ($method === 'POST') {
        $action = $_POST['action'] ?? '';

        if ($action === 'send_message') {
            $receiver_id = (int)($_POST['receiver_id'] ?? 0);
            $content = trim($_POST['content'] ?? '');

            if (empty($receiver_id) || empty($content)) {
                jsonResponse(false, 'Pesan tidak boleh kosong');
            }

            if ($receiver_id === $user_id) {
                jsonResponse(false, 'Tidak dapat mengirim pesan ke diri sendiri');
            }

            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, content) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $receiver_id, $content]);

            jsonResponse(true, 'Pesan terkirim', [
                'message' => [
                    'id' => (int)$pdo->lastInsertId(),
                    'sender_id' => $user_id,
                    'receiver_id' => $receiver_id,
                    'content' => htmlspecialchars($content),
                    'time_ago' => 'baru saja',
                    'is_me' => true
                ]
            ]);
        } 
        
        else {
            jsonResponse(false, 'Aksi tidak valid');
        }
    }
} catch (PDOException $e) {
    jsonResponse(false, 'Database error: ' . $e->getMessage());
}
