<?php
/**
 * EduDiskusi - Follow/Unfollow API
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
$target_user_id = (int)($_POST['user_id'] ?? 0);
$follower_id = $_SESSION['user']['id'];

if (empty($action) || empty($target_user_id)) {
    jsonResponse(false, 'Parameter tidak valid');
}

if ($follower_id === $target_user_id) {
    jsonResponse(false, 'Anda tidak bisa mengikuti diri sendiri');
}

try {
    // Check if target user exists
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$target_user_id]);
    $targetUser = $stmt->fetch();
    
    if (!$targetUser) {
        jsonResponse(false, 'User tidak ditemukan');
    }

    $pdo->beginTransaction();

    if ($action === 'follow') {
        // Check if already following
        $stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$follower_id, $target_user_id]);
        
        if ($stmt->fetch()) {
            $pdo->rollBack();
            jsonResponse(false, 'Anda sudah mengikuti user ini');
        }

        // Insert follow record
        $pdo->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)")
            ->execute([$follower_id, $target_user_id]);

        // Update counts
        $pdo->prepare("UPDATE users SET following_count = following_count + 1 WHERE id = ?")
            ->execute([$follower_id]);
        $pdo->prepare("UPDATE users SET follower_count = follower_count + 1 WHERE id = ?")
            ->execute([$target_user_id]);

        // Create Notification
        createNotification($pdo, $target_user_id, $follower_id, 'follow', 'mulai mengikuti Anda');

        // Reward target user: 10 points for getting a follower
        $pdo->prepare("UPDATE users SET edu_points = edu_points + 10 WHERE id = ?")
            ->execute([$target_user_id]);

        $pdo->commit();

        // Get updated follower count
        $stmt = $pdo->prepare("SELECT follower_count FROM users WHERE id = ?");
        $stmt->execute([$target_user_id]);
        $follower_count = (int)$stmt->fetchColumn();

        jsonResponse(true, 'Berhasil mengikuti', ['follower_count' => $follower_count]);
    } 
    
    elseif ($action === 'unfollow') {
        // Check if following
        $stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$follower_id, $target_user_id]);
        
        if (!$stmt->fetch()) {
            $pdo->rollBack();
            jsonResponse(false, 'Anda tidak mengikuti user ini');
        }

        // Delete follow record
        $pdo->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?")
            ->execute([$follower_id, $target_user_id]);

        // Update counts
        $pdo->prepare("UPDATE users SET following_count = GREATEST(following_count - 1, 0) WHERE id = ?")
            ->execute([$follower_id]);
        $pdo->prepare("UPDATE users SET follower_count = GREATEST(follower_count - 1, 0) WHERE id = ?")
            ->execute([$target_user_id]);

        $pdo->commit();

        // Get updated follower count
        $stmt = $pdo->prepare("SELECT follower_count FROM users WHERE id = ?");
        $stmt->execute([$target_user_id]);
        $follower_count = (int)$stmt->fetchColumn();

        jsonResponse(true, 'Berhasil berhenti mengikuti', ['follower_count' => $follower_count]);
    } 
    
    else {
        $pdo->rollBack();
        jsonResponse(false, 'Aksi tidak didukung');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(false, 'Database error: ' . $e->getMessage());
}
