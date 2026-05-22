<?php
/**
 * EduDiskusi - Core Helper Functions
 */

function timeAgo(string $datetime): string {
    $now  = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
    $time = new DateTime($datetime, new DateTimeZone('UTC'));
    $time->setTimezone(new DateTimeZone('Asia/Jakarta'));
    $diff = $now->diff($time);
    if ($diff->y > 0) return $diff->y . ' tahun lalu';
    if ($diff->m > 0) return $diff->m . ' bulan lalu';
    if ($diff->d > 0) return $diff->d === 1 ? 'kemarin' : $diff->d . ' hari lalu';
    if ($diff->h > 0) return $diff->h . ' jam lalu';
    if ($diff->i > 0) return $diff->i . ' menit lalu';
    return 'baru saja';
}

function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function formatCount(int $n): string {
    if ($n >= 1000000) return round($n / 1000000, 1) . 'M';
    if ($n >= 1000)    return round($n / 1000, 1) . 'K';
    return (string) $n;
}

function avatarUrl(?string $avatar, string $username): string {
    if ($avatar && file_exists(AVATAR_DIR . $avatar)) {
        return BASE_URL . '/uploads/avatars/' . $avatar;
    }
    $colors = ['1d9bf0','1a8cd8','0ea5e9','06b6d4','8b5cf6'];
    $color  = $colors[ord(strtolower($username)[0]) % count($colors)];
    $initial = urlencode(strtoupper(mb_substr($username, 0, 1)));
    return "https://ui-avatars.com/api/?name={$initial}&background={$color}&color=fff&size=128&bold=true";
}

function bannerUrl(?string $banner, string $username): string {
    if ($banner && file_exists(BANNER_DIR . $banner)) {
        return BASE_URL . '/uploads/banners/' . $banner;
    }
    return ''; // empty = use CSS gradient placeholder
}

function postImageUrl(string $filename): string {
    return BASE_URL . '/uploads/posts/' . $filename;
}

function jenjangBadgeClass(string $jenjang): string {
    return match(strtolower($jenjang)) {
        'sd'         => 'badge-sd',
        'smp'        => 'badge-smp',
        'sma'        => 'badge-sma',
        'kuliah'     => 'badge-kuliah',
        'guru'       => 'badge-guru',
        'matematika' => 'badge-matematika',
        'fisika'     => 'badge-fisika',
        'biologi'    => 'badge-biologi',
        'informatika'=> 'badge-informatika',
        default      => 'badge-umum',
    };
}

function jsonResponse(bool $success, string $message, array $data = []): never {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data), JSON_UNESCAPED_UNICODE);
    exit;
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function processHashtags(PDO $pdo, int $postId, string $content): void {
    preg_match_all('/#([a-zA-Z0-9_\x{0080}-\x{FFFF}]+)/u', $content, $matches);
    $tags = array_unique(array_slice($matches[1], 0, 10));
    foreach ($tags as $tag) {
        if (strlen($tag) > 100) continue;
        // Insert or update hashtag
        $pdo->prepare("INSERT INTO hashtags (name, post_count) VALUES (?, 1)
                        ON DUPLICATE KEY UPDATE post_count = post_count + 1, 
                        trending_score = trending_score + 5, updated_at = NOW()")
            ->execute([$tag]);
        $hashRow = $pdo->prepare("SELECT id FROM hashtags WHERE name = ?");
        $hashRow->execute([$tag]);
        $hashId = $hashRow->fetchColumn();
        if ($hashId) {
            $pdo->prepare("INSERT IGNORE INTO post_hashtags (post_id, hashtag_id) VALUES (?, ?)")
                ->execute([$postId, $hashId]);
        }
    }
}

function linkifyContent(string $text): string {
    // Linkify hashtags
    $text = preg_replace_callback('/#([a-zA-Z0-9_\x{0080}-\x{FFFF}]+)/u', function($m) {
        return '<a href="' . BASE_URL . '/search.php?q=' . urlencode('#' . $m[1]) . '" class="hashtag">#' . htmlspecialchars($m[1]) . '</a>';
    }, $text);
    // Linkify @mentions
    $text = preg_replace_callback('/@([a-zA-Z0-9_]+)/', function($m) {
        return '<a href="' . BASE_URL . '/profile.php?u=' . htmlspecialchars($m[1]) . '" style="color:var(--color-accent);font-weight:600">@' . htmlspecialchars($m[1]) . '</a>';
    }, $text);
    return $text;
}

function uploadFile(array $file, string $targetDir, string $prefix = '', int $maxSize = 5242880): string|false {
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($allowed[$file['type']])) return false;
    if ($file['size'] > $maxSize) return false;
    if ($file['error'] !== UPLOAD_ERR_OK) return false;

    $ext = $allowed[$file['type']];
    $filename = ($prefix ?: '') . uniqid('', true) . '.' . $ext;
    $targetPath = $targetDir . $filename;

    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) return false;
    return $filename;
}

function createNotification(PDO $pdo, int $userId, ?int $fromUserId, string $type, string $message, ?int $postId = null, ?int $commentId = null): void {
    if ($userId === $fromUserId) return; // Don't notify yourself
    try {
        $pdo->prepare("INSERT INTO notifications (user_id, from_user_id, type, message, post_id, comment_id) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$userId, $fromUserId, $type, $message, $postId, $commentId]);
    } catch (PDOException $e) { /* silent */ }
}

function renderPostCard(array $post, string $baseUrl): string {
    $avatar     = avatarUrl($post['avatar'] ?? null, $post['username']);
    $isLiked    = !empty($post['is_liked']);
    $isBookmarked = !empty($post['is_bookmarked']);
    $content    = linkifyContent(htmlspecialchars($post['content']));
    $badge      = jenjangBadgeClass($post['kategori']);
    $time       = timeAgo($post['created_at']);

    $imagesHtml = '';
    if (!empty($post['images'])) {
        $imgs = is_array($post['images']) ? $post['images'] : json_decode($post['images'], true);
        if ($imgs) {
            $count = min(count($imgs), 4);
            $imagesHtml = '<div class="images-grid count-' . $count . '">';
            foreach (array_slice($imgs, 0, 4) as $img) {
                $src = postImageUrl($img['filename']);
                $imagesHtml .= '<div class="img-item"><img src="' . $src . '" alt="Post image" loading="lazy" onclick="openLightbox(\'' . $src . '\')" style="cursor:zoom-in;"></div>';
            }
            $imagesHtml .= '</div>';
        }
    }

    $likeClass     = $isLiked    ? 'text-red-500' : '';
    $likeIcon      = $isLiked    ? 'ph-fill ph-heart' : 'ph ph-heart';
    $bookmarkClass = $isBookmarked ? 'text-yellow-500' : '';
    $bookmarkIcon  = $isBookmarked ? 'ph-fill ph-bookmark-simple' : 'ph ph-bookmark-simple';

    return '
    <article class="post-card animate-fade-in" data-post-id="' . $post['id'] . '">
        <div style="display:flex;gap:12px">
            <a href="' . $baseUrl . '/profile.php?u=' . htmlspecialchars($post['username']) . '" style="flex-shrink:0">
                <img src="' . $avatar . '" class="avatar avatar-lg" alt="' . htmlspecialchars($post['username']) . '">
            </a>
            <div style="flex:1;min-width:0">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:4px">
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                        <a href="' . $baseUrl . '/profile.php?u=' . htmlspecialchars($post['username']) . '" style="font-weight:700;font-size:15px;color:var(--color-text);text-decoration:none" onmouseover="this.style.textDecoration=\'underline\'" onmouseout="this.style.textDecoration=\'none\'">' . htmlspecialchars($post['full_name']) . '</a>
                        ' . (!empty($post['is_verified']) ? '<i class="ph-fill ph-seal-check verified-icon"></i>' : '') . '
                        <span style="color:var(--color-text-muted);font-size:14px">@' . htmlspecialchars($post['username']) . '</span>
                        <span style="color:var(--color-text-muted);font-size:13px">·</span>
                        <span style="color:var(--color-text-muted);font-size:13px" title="' . $post['created_at'] . '">' . $time . '</span>
                    </div>
                    <div style="display:flex;gap:4px">
                        <span class="badge ' . $badge . '">' . htmlspecialchars($post['kategori']) . '</span>
                        <button onclick="sharePost(' . $post['id'] . ')" style="color:var(--color-text-muted);padding:4px 8px;border-radius:8px;transition:background 0.15s" onmouseover="this.style.background=\'var(--color-surface-2)\'" onmouseout="this.style.background=\'transparent\'" title="Bagikan">
                            <i class="ph ph-share-network" style="font-size:16px"></i>
                        </button>
                    </div>
                </div>
                <div style="font-size:15px;line-height:1.6;margin-bottom:10px;white-space:pre-wrap;word-break:break-word;color:var(--color-text)" onclick="window.location.href=\'' . $baseUrl . '/post.php?id=' . $post['id'] . '\';event.stopPropagation()" class="post-content-text">' . $content . '</div>
                ' . $imagesHtml . '
                <div style="display:flex;align-items:center;gap:4px;margin-top:12px;max-width:360px;justify-content:space-between">
                    <button onclick="window.location.href=\'' . $baseUrl . '/post.php?id=' . $post['id'] . '\'" class="post-action-btn" title="Komentar" style="color:var(--color-text-muted)" onmouseover="this.style.color=\'#3b82f6\'" onmouseout="this.style.color=\'var(--color-text-muted)\'" >
                        <span class="post-action-icon"><i class="ph ph-chat-circle" style="font-size:19px"></i></span>
                        <span>' . formatCount((int)$post['comment_count']) . '</span>
                    </button>
                    <button onclick="toggleAction(this,\'toggle_like\',' . $post['id'] . ')" class="post-action-btn ' . $likeClass . '" title="Suka" onmouseover="this.style.color=\'#ef4444\'" onmouseout="this.style.color=this.classList.contains(\'text-red-500\')?\'#ef4444\':\'var(--color-text-muted)\'">
                        <span class="post-action-icon"><i class="' . $likeIcon . '" style="font-size:19px"></i></span>
                        <span class="counter">' . formatCount((int)$post['like_count']) . '</span>
                    </button>
                    <button onclick="toggleAction(this,\'toggle_bookmark\',' . $post['id'] . ')" class="post-action-btn ' . $bookmarkClass . '" title="Simpan" onmouseover="this.style.color=\'#eab308\'" onmouseout="this.style.color=this.classList.contains(\'text-yellow-500\')?\'#eab308\':\'var(--color-text-muted)\'">
                        <span class="post-action-icon"><i class="' . $bookmarkIcon . '" style="font-size:19px"></i></span>
                        <span class="counter">' . formatCount((int)$post['bookmark_count']) . '</span>
                    </button>
                    <button onclick="reportPost(' . $post['id'] . ')" class="post-action-btn" title="Laporkan" style="color:var(--color-text-muted)" onmouseover="this.style.color=\'#f97316\'" onmouseout="this.style.color=\'var(--color-text-muted)\'">
                        <span class="post-action-icon"><i class="ph ph-flag" style="font-size:17px"></i></span>
                    </button>
                </div>
            </div>
        </div>
    </article>';
}
