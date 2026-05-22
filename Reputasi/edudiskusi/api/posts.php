<?php
/**
 * EduDiskusi - Posts API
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
$user_id = $_SESSION['user']['id'];

try {
    // --- Create New Post ---
    if ($action === 'create_post') {
        $content = trim($_POST['content'] ?? '');
        $kategori = $_POST['kategori'] ?? 'Umum';

        if (empty($content)) {
            jsonResponse(false, 'Konten tidak boleh kosong');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO posts (user_id, content, kategori) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $content, $kategori]);
        $post_id = $pdo->lastInsertId();

        // Handle Image Uploads
        if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
            $filesCount = count($_FILES['images']['name']);
            for ($i = 0; $i < $filesCount; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    $fileArray = [
                        'name' => $_FILES['images']['name'][$i],
                        'type' => $_FILES['images']['type'][$i],
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'error' => $_FILES['images']['error'][$i],
                        'size' => $_FILES['images']['size'][$i]
                    ];
                    $uploadedFile = uploadFile($fileArray, POST_IMG_DIR, 'post_');
                    if ($uploadedFile) {
                        $pdo->prepare("INSERT INTO post_images (post_id, filename, file_size) VALUES (?, ?, ?)")
                            ->execute([$post_id, $uploadedFile, $fileArray['size']]);
                    }
                }
            }
        }

        // Process Hashtags
        processHashtags($pdo, $post_id, $content);

        // Process Mentions and notify users
        preg_match_all('/@([a-zA-Z0-9_]+)/', $content, $mentions);
        $mentionedUsernames = array_unique($mentions[1]);
        foreach ($mentionedUsernames as $username) {
            $uStmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            $uStmt->execute([$username]);
            $mentionedUser = $uStmt->fetch();
            if ($mentionedUser && (int)$mentionedUser['id'] !== $user_id) {
                createNotification($pdo, $mentionedUser['id'], $user_id, 'mention', 'menyebut Anda dalam sebuah postingan', $post_id);
            }
        }

        // Reward User: 5 points for new post
        $pdo->prepare("UPDATE users SET edu_points = edu_points + 5, post_count = post_count + 1 WHERE id = ?")->execute([$user_id]);

        $pdo->commit();
        jsonResponse(true, 'Postingan berhasil dibuat', ['post_id' => $post_id]);
    }

    // --- Toggle Like ---
    elseif ($action === 'toggle_like') {
        $post_id = (int)($_POST['post_id'] ?? 0);

        // Fetch post owner to notify
        $pStmt = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?");
        $pStmt->execute([$post_id]);
        $post = $pStmt->fetch();
        
        if (!$post) {
            jsonResponse(false, 'Post tidak ditemukan');
        }

        $stmt = $pdo->prepare("SELECT id FROM likes WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$post_id, $user_id]);
        
        if ($stmt->fetch()) {
            // Unlike
            $pdo->prepare("DELETE FROM likes WHERE post_id = ? AND user_id = ?")->execute([$post_id, $user_id]);
            $pdo->prepare("UPDATE posts SET like_count = GREATEST(like_count - 1, 0) WHERE id = ?")->execute([$post_id]);
            jsonResponse(true, 'Unliked', ['liked' => false]);
        } else {
            // Like
            $pdo->prepare("INSERT INTO likes (post_id, user_id) VALUES (?, ?)")->execute([$post_id, $user_id]);
            $pdo->prepare("UPDATE posts SET like_count = like_count + 1 WHERE id = ?")->execute([$post_id]);
            
            // Notify post owner
            if ((int)$post['user_id'] !== $user_id) {
                createNotification($pdo, $post['user_id'], $user_id, 'like', 'menyukai postingan Anda', $post_id);
            }
            jsonResponse(true, 'Liked', ['liked' => true]);
        }
    }

    // --- Toggle Bookmark ---
    elseif ($action === 'toggle_bookmark') {
        $post_id = (int)($_POST['post_id'] ?? 0);
        
        $stmt = $pdo->prepare("SELECT id FROM bookmarks WHERE post_id = ? AND user_id = ?");
        $stmt->execute([$post_id, $user_id]);
        
        if ($stmt->fetch()) {
            // Unbookmark
            $pdo->prepare("DELETE FROM bookmarks WHERE post_id = ? AND user_id = ?")->execute([$post_id, $user_id]);
            $pdo->prepare("UPDATE posts SET bookmark_count = GREATEST(bookmark_count - 1, 0) WHERE id = ?")->execute([$post_id]);
            jsonResponse(true, 'Bookmark removed', ['bookmarked' => false]);
        } else {
            // Bookmark
            $pdo->prepare("INSERT INTO bookmarks (post_id, user_id) VALUES (?, ?)")->execute([$post_id, $user_id]);
            $pdo->prepare("UPDATE posts SET bookmark_count = bookmark_count + 1 WHERE id = ?")->execute([$post_id]);
            jsonResponse(true, 'Bookmarked', ['bookmarked' => true]);
        }
    }

    // --- Add Comment ---
    elseif ($action === 'add_comment') {
        $post_id = (int)($_POST['post_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');
        $parent_id = isset($_POST['parent_id']) && $_POST['parent_id'] !== '' ? (int)$_POST['parent_id'] : null;

        if (empty($content)) {
            jsonResponse(false, 'Komentar tidak boleh kosong');
        }

        // Fetch post owner
        $pStmt = $pdo->prepare("SELECT user_id FROM posts WHERE id = ?");
        $pStmt->execute([$post_id]);
        $post = $pStmt->fetch();

        if (!$post) {
            jsonResponse(false, 'Post tidak ditemukan');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, parent_id, content) VALUES (?, ?, ?, ?)");
        $stmt->execute([$post_id, $user_id, $parent_id, $content]);
        $comment_id = $pdo->lastInsertId();

        // Increment comments count on post
        $pdo->prepare("UPDATE posts SET comment_count = comment_count + 1 WHERE id = ?")->execute([$post_id]);

        // Notify post owner or comment parent owner
        if ($parent_id) {
            $cStmt = $pdo->prepare("SELECT user_id FROM comments WHERE id = ?");
            $cStmt->execute([$parent_id]);
            $parentComment = $cStmt->fetch();
            if ($parentComment && (int)$parentComment['user_id'] !== $user_id) {
                createNotification($pdo, $parentComment['user_id'], $user_id, 'reply', 'membalas komentar Anda', $post_id, $comment_id);
            }
        } elseif ((int)$post['user_id'] !== $user_id) {
            createNotification($pdo, $post['user_id'], $user_id, 'comment', 'mengomentari postingan Anda', $post_id, $comment_id);
        }

        // Process mentions in comment
        preg_match_all('/@([a-zA-Z0-9_]+)/', $content, $mentions);
        $mentionedUsernames = array_unique($mentions[1]);
        foreach ($mentionedUsernames as $username) {
            $uStmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
            $uStmt->execute([$username]);
            $mentionedUser = $uStmt->fetch();
            if ($mentionedUser && (int)$mentionedUser['id'] !== $user_id) {
                createNotification($pdo, $mentionedUser['id'], $user_id, 'mention', 'menyebut Anda dalam komentar', $post_id, $comment_id);
            }
        }

        // Reward User: 2 points for a comment
        $pdo->prepare("UPDATE users SET edu_points = edu_points + 2 WHERE id = ?")->execute([$user_id]);

        $pdo->commit();
        jsonResponse(true, 'Komentar berhasil ditambahkan', ['comment_id' => $comment_id]);
    }

    else {
        jsonResponse(false, 'Aksi tidak valid');
    }
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(false, 'Database error: ' . $e->getMessage());
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(false, 'Error: ' . $e->getMessage());
}
