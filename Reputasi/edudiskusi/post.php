<?php
$pageTitle = 'Diskusi - EduDiskusi';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$post_id = (int)($_GET['id'] ?? 0);
$user = currentUser();

if (!$post_id) {
    header('Location: ' . BASE_URL);
    exit;
}

// Fetch Post
$stmt = $pdo->prepare("
    SELECT p.*, u.username, u.full_name, u.avatar, u.jenjang as user_jenjang, u.is_verified,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
           (SELECT COUNT(*) FROM bookmarks WHERE post_id = p.id AND user_id = ?) as is_bookmarked,
           (SELECT GROUP_CONCAT(pi.filename SEPARATOR ',') FROM post_images pi WHERE pi.post_id = p.id) as image_filenames
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.id = ?
");
$stmt->execute([$user['id'], $user['id'], $post_id]);
$post = $stmt->fetch();

if (!$post) {
    echo "<div class='text-center p-12 text-primary bg-primary min-h-screen'><h2 class='text-2xl font-bold mb-4'>⚠️ Postingan Tidak Ditemukan</h2><p class='text-muted'>Postingan ini mungkin telah dihapus oleh penulis atau moderator.</p><a href='".BASE_URL."' class='text-accent hover:underline font-semibold mt-4 block'>Kembali ke Beranda</a></div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Fetch Comments with user verification status
$stmt = $pdo->prepare("
    SELECT c.*, u.username, u.full_name, u.avatar, u.is_verified 
    FROM comments c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.post_id = ? 
    ORDER BY c.created_at ASC
");
$stmt->execute([$post_id]);
$comments = $stmt->fetchAll();
?>

<div class="max-w-7xl mx-auto flex">
    
    <?php require_once __DIR__ . '/includes/sidebar_left.php'; ?>

    <!-- Main Feed -->
    <main class="flex-1 min-w-0 pb-20 md:pb-0 border-r border-soft">
        
        <!-- Header Sticky -->
        <header class="sticky top-0 bg-primary/95 glass z-30 px-4 py-3 border-b border-soft flex items-center gap-4">
            <a href="<?= BASE_URL ?>" class="p-2 hover:bg-surface rounded-full transition-colors">
                <i class="ph-bold ph-arrow-left text-xl"></i>
            </a>
            <h1 class="text-xl font-bold">Diskusi</h1>
        </header>

        <!-- Main Post -->
        <article class="p-4 md:p-6 border-b border-soft" data-post-id="<?= $post['id'] ?>">
            <div class="flex gap-3 mb-4">
                <a href="<?= BASE_URL ?>/profile.php?u=<?= $post['username'] ?>" class="flex-shrink-0">
                    <img src="<?= avatarUrl($post['avatar'], $post['username']) ?>" class="w-12 h-12 rounded-full border border-soft object-cover bg-surface" alt="Avatar">
                </a>
                <div class="flex flex-col justify-center min-w-0">
                    <div class="flex items-center gap-1">
                        <a href="<?= BASE_URL ?>/profile.php?u=<?= $post['username'] ?>" class="font-bold hover:underline text-primary text-base truncate"><?= htmlspecialchars($post['full_name']) ?></a>
                        <?php if($post['is_verified']): ?>
                            <i class="ph-fill ph-seal-check text-accent text-sm"></i>
                        <?php endif; ?>
                    </div>
                    <span class="text-muted text-sm">@<?= htmlspecialchars($post['username']) ?></span>
                </div>
            </div>

            <!-- Content -->
            <div class="mb-4">
                <span class="inline-block text-[10px] uppercase tracking-wider font-bold px-2 py-0.5 rounded border border-soft <?= jenjangBadgeClass($post['kategori']) ?> mb-3">
                    <?= $post['kategori'] ?>
                </span>
                <div class="text-lg md:text-xl whitespace-pre-wrap break-words leading-relaxed mb-4 text-primary" style="word-break: break-word;"><?= linkifyContent(htmlspecialchars($post['content'])) ?></div>
                
                <!-- Display Post Images -->
                <?php if (!empty($post['image_filenames'])): 
                    $imgs = explode(',', $post['image_filenames']);
                    $count = min(count($imgs), 4);
                ?>
                    <div class="images-grid count-<?= $count ?> mb-4">
                        <?php foreach (array_slice($imgs, 0, 4) as $img): 
                            $src = postImageUrl($img);
                        ?>
                            <div class="img-item">
                                <img src="<?= $src ?>" alt="Post image" loading="lazy" onclick="openLightbox('<?= $src ?>')" style="cursor:zoom-in;">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Date -->
            <div class="text-muted text-sm pb-4 border-b border-soft">
                <?= date('h:i A · M d, Y', strtotime($post['created_at'])) ?>
            </div>

            <!-- Stats Bar -->
            <div class="py-3 border-b border-soft flex gap-6 text-sm font-medium">
                <div><span class="font-bold text-primary" id="post-like-count"><?= number_format($post['like_count']) ?></span> <span class="text-muted">Suka</span></div>
                <div><span class="font-bold text-primary"><?= number_format($post['comment_count']) ?></span> <span class="text-muted">Komentar</span></div>
                <div><span class="font-bold text-primary" id="post-bookmark-count"><?= number_format($post['bookmark_count']) ?></span> <span class="text-muted">Disimpan</span></div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-around py-1 text-muted">
                <button class="flex items-center justify-center p-2 rounded-full hover:text-blue-500 hover:bg-blue-500/10 transition-colors w-10 h-10 group" onclick="document.getElementById('comment-input').focus()" title="Balas">
                    <i class="ph ph-chat-circle text-2xl"></i>
                </button>

                <button onclick="toggleAction(this, 'toggle_like', <?= $post['id'] ?>)" class="flex items-center justify-center p-2 rounded-full hover:text-red-500 hover:bg-red-500/10 transition-colors w-10 h-10 group <?= $post['is_liked'] ? 'text-red-500' : '' ?>" title="Suka">
                    <i class="ph<?= $post['is_liked'] ? '-fill' : '' ?> ph-heart text-2xl like-icon"></i>
                </button>

                <button onclick="toggleAction(this, 'toggle_bookmark', <?= $post['id'] ?>)" class="flex items-center justify-center p-2 rounded-full hover:text-yellow-500 hover:bg-yellow-500/10 transition-colors w-10 h-10 group <?= $post['is_bookmarked'] ? 'text-yellow-500' : '' ?>" title="Simpan">
                    <i class="ph<?= $post['is_bookmarked'] ? '-fill' : '' ?> ph-bookmark-simple text-2xl bookmark-icon"></i>
                </button>

                <button onclick="sharePost(<?= $post['id'] ?>)" class="flex items-center justify-center p-2 rounded-full hover:text-green-500 hover:bg-green-500/10 transition-colors w-10 h-10 group" title="Bagikan">
                    <i class="ph ph-share-network text-2xl"></i>
                </button>
            </div>
        </article>

        <!-- Comment Form -->
        <div class="p-4 bg-surface border-b border-soft">
            <form id="commentForm" class="flex gap-4">
                <img src="<?= avatarUrl($user['avatar'], $user['username']) ?>" class="w-10 h-10 rounded-full border border-soft object-cover flex-shrink-0 bg-surface" alt="Avatar">
                <div class="flex-1 flex items-center">
                    <input type="hidden" name="action" value="add_comment">
                    <input type="hidden" name="post_id" value="<?= $post['id'] ?>">
                    <textarea name="content" id="comment-input" rows="1" placeholder="Tulis balasanmu..." required class="w-full bg-transparent text-base outline-none resize-none auto-resize placeholder:text-muted py-2 text-primary" style="min-height: 40px;"></textarea>
                    
                    <button type="submit" id="btnComment" class="ml-2 bg-accent hover:bg-accent-hover text-white font-semibold rounded-full p-2 w-10 h-10 flex items-center justify-center transition-all disabled:opacity-50 flex-shrink-0 shadow-soft">
                        <i class="ph-bold ph-paper-plane-right text-lg"></i>
                    </button>
                </div>
            </form>
        </div>

        <!-- Comments List -->
        <div id="comments-container" class="divide-y divide-soft">
            <?php if(empty($comments)): ?>
                <div class="p-12 text-center text-muted animate-fade-in">
                    <div class="w-16 h-16 bg-surface rounded-full flex items-center justify-center mx-auto mb-3 border border-soft">
                        <i class="ph ph-chats text-2xl text-accent"></i>
                    </div>
                    <p class="text-sm font-medium">Belum ada balasan. Mulai diskusinya!</p>
                </div>
            <?php else: ?>
                <?php foreach($comments as $comment): 
                    $commentAvatar = avatarUrl($comment['avatar'], $comment['username']);
                ?>
                <div class="p-4 md:p-6 hover:bg-surface/30 transition-colors animate-fade-in flex gap-3">
                    <a href="<?= BASE_URL ?>/profile.php?u=<?= $comment['username'] ?>" class="flex-shrink-0">
                        <img src="<?= $commentAvatar ?>" class="w-10 h-10 rounded-full border border-soft object-cover bg-surface" alt="Avatar">
                    </a>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-1.5 text-sm overflow-hidden mb-1">
                            <a href="<?= BASE_URL ?>/profile.php?u=<?= $comment['username'] ?>" class="font-bold hover:underline text-primary truncate"><?= htmlspecialchars($comment['full_name']) ?></a>
                            <?php if($comment['is_verified']): ?>
                                <i class="ph-fill ph-seal-check text-accent text-xs"></i>
                            <?php endif; ?>
                            <span class="text-muted truncate">@<?= htmlspecialchars($comment['username']) ?></span>
                            <span class="text-muted mx-1">•</span>
                            <span class="text-muted hover:underline cursor-pointer" title="<?= $comment['created_at'] ?>"><?= timeAgo($comment['created_at']) ?></span>
                        </div>
                        <div class="text-sm md:text-base whitespace-pre-wrap break-words leading-relaxed text-primary" style="word-break: break-word;"><?= linkifyContent(htmlspecialchars($comment['content'])) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
    </main>

    <?php require_once __DIR__ . '/includes/sidebar_right.php'; ?>

</div>

<script>
// Handle Comment Creation
document.getElementById('commentForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnComment');
    const originalContent = btn.innerHTML;
    
    btn.innerHTML = '<i class="ph ph-spinner animate-spin text-lg"></i>';
    btn.disabled = true;

    try {
        const formData = new FormData(this);
        const response = await fetch('api/posts.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.success) {
            window.showToast(result.message, 'success');
            setTimeout(() => window.location.reload(), 600);
        } else {
            window.showToast(result.message, 'error');
            btn.innerHTML = originalContent;
            btn.disabled = false;
        }
    } catch (error) {
        window.showToast('Terjadi kesalahan koneksi', 'error');
        btn.innerHTML = originalContent;
        btn.disabled = false;
    }
});

// Interactive UI action
async function toggleAction(btnElement, actionType, postId) {
    const isLike = actionType === 'toggle_like';
    const activeClass = isLike ? 'text-red-500' : 'text-yellow-500';
    const iconEl = btnElement.querySelector('i');
    const isCurrentlyActive = btnElement.classList.contains(activeClass);
    
    // Optimistic Update
    if (isCurrentlyActive) {
        btnElement.classList.remove(activeClass);
        iconEl.classList.remove('ph-fill');
    } else {
        btnElement.classList.add(activeClass);
        iconEl.classList.add('ph-fill');
        if (isLike) iconEl.classList.add('animate-heart');
        setTimeout(() => iconEl.classList.remove('animate-heart'), 800);
    }

    try {
        const formData = new FormData();
        formData.append('action', actionType);
        formData.append('post_id', postId);
        const res = await fetch('api/posts.php', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            // Update counter numbers in stats bar dynamically
            if (isLike) {
                document.getElementById('post-like-count').textContent = data.liked ? 
                    parseInt(document.getElementById('post-like-count').textContent) + 1 :
                    Math.max(0, parseInt(document.getElementById('post-like-count').textContent) - 1);
            } else {
                document.getElementById('post-bookmark-count').textContent = data.bookmarked ?
                    parseInt(document.getElementById('post-bookmark-count').textContent) + 1 :
                    Math.max(0, parseInt(document.getElementById('post-bookmark-count').textContent) - 1);
            }
        } else {
            window.showToast(data.message, 'error');
            setTimeout(() => window.location.reload(), 500);
        }
    } catch(err) {
        setTimeout(() => window.location.reload(), 500);
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
