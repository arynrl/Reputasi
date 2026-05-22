<?php
$pageTitle = 'Beranda - EduDiskusi';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$user = currentUser();
$filter_jenjang = $_GET['jenjang'] ?? 'Semua';

// Build Query for Posts with image filenames
$query = "
    SELECT p.*, u.username, u.full_name, u.avatar, u.jenjang as user_jenjang, u.is_verified,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
           (SELECT COUNT(*) FROM bookmarks WHERE post_id = p.id AND user_id = ?) as is_bookmarked,
           (SELECT GROUP_CONCAT(pi.filename SEPARATOR ',') FROM post_images pi WHERE pi.post_id = p.id) as image_filenames
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
";
$params = [$user['id'], $user['id']];

if ($filter_jenjang !== 'Semua') {
    $query .= " WHERE p.kategori = ? ";
    $params[] = $filter_jenjang;
}

$query .= " ORDER BY p.created_at DESC LIMIT 50";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// Map image_filenames to images array structure for renderPostCard
foreach ($posts as &$post) {
    if (!empty($post['image_filenames'])) {
        $files = explode(',', $post['image_filenames']);
        $post['images'] = array_map(fn($f) => ['filename' => $f], $files);
    } else {
        $post['images'] = [];
    }
}
unset($post);
?>

<div class="max-w-7xl mx-auto flex">
    
    <?php require_once __DIR__ . '/includes/sidebar_left.php'; ?>

    <!-- Main Feed -->
    <main class="flex-1 min-w-0 pb-20 md:pb-0 border-r border-soft">
        
        <!-- Mobile Header (Visible only on mobile) -->
        <header class="md:hidden sticky top-0 bg-surface/80 glass z-30 px-4 py-3 border-b border-soft flex justify-between items-center">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-accent flex items-center justify-center text-white">
                    <i class="ph-bold ph-graduation-cap"></i>
                </div>
                <span class="font-bold">EduDiskusi</span>
            </div>
            <img src="<?= avatarUrl($user['avatar'], $user['username']) ?>" class="w-8 h-8 rounded-full border border-soft object-cover" alt="Profile" onclick="window.location.href='<?= BASE_URL ?>/profile.php'">
        </header>

        <!-- Page Title & Filters (Desktop) -->
        <div class="hidden md:flex sticky top-0 bg-primary/95 glass z-30 px-6 py-4 border-b border-soft items-center justify-between">
            <h1 class="text-xl font-bold">Beranda</h1>
            <div class="text-sm text-accent font-semibold flex items-center gap-1.5 bg-accent/10 px-3 py-1 rounded-full">
                <i class="ph-fill ph-sparkle animate-pulse"></i>
                <span><?= number_format($user['edu_points'] ?? 0) ?> Poin</span>
            </div>
        </div>

        <!-- Post Composer -->
        <div class="p-4 md:p-6 border-b border-soft bg-surface">
            <form id="postForm" class="flex gap-4" enctype="multipart/form-data">
                <img src="<?= avatarUrl($user['avatar'], $user['username']) ?>" class="w-10 h-10 md:w-12 md:h-12 rounded-full border border-soft object-cover flex-shrink-0" alt="Avatar">
                <div class="flex-1">
                    <input type="hidden" name="action" value="create_post">
                    <textarea name="content" id="post-textarea" rows="1" placeholder="Ada pertanyaan atau tips belajar hari ini?" required class="w-full bg-transparent text-lg outline-none resize-none auto-resize placeholder:text-muted py-2" style="min-height: 48px;"></textarea>
                    
                    <!-- Image Preview Container -->
                    <div id="composer-preview" class="flex flex-wrap gap-2 mt-2"></div>

                    <div class="border-t border-soft mt-2 pt-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <!-- Category Select -->
                            <div class="relative">
                                <select name="kategori" class="appearance-none bg-primary border border-soft text-accent text-sm rounded-full px-4 py-1.5 pr-8 focus:ring-accent focus:border-accent outline-none cursor-pointer font-medium hover:bg-accent hover:text-white transition-colors">
                                    <option value="Umum">Umum</option>
                                    <option value="SD">SD</option>
                                    <option value="SMP">SMP</option>
                                    <option value="SMA">SMA</option>
                                    <option value="Kuliah">Kuliah</option>
                                    <option value="Guru">Guru</option>
                                </select>
                                <i class="ph ph-caret-down absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                            </div>

                            <!-- Upload Image Button -->
                            <label class="w-9 h-9 rounded-full flex items-center justify-center cursor-pointer hover:bg-accent/10 transition-colors" title="Unggah Gambar">
                                <i class="ph ph-image text-xl text-accent"></i>
                                <input type="file" name="images[]" id="post-images-input" multiple accept="image/*" class="hidden" onchange="previewImages(this, 'composer-preview')">
                            </label>
                        </div>
                        
                        <button type="submit" id="btnPost" class="bg-accent hover:bg-accent-hover text-white font-semibold py-1.5 px-6 rounded-full text-sm transition-all shadow-soft disabled:opacity-50">
                            Posting
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Posts Timeline -->
        <div id="posts-container" class="divide-y divide-soft">
            
            <?php if(empty($posts)): ?>
                <!-- Empty State -->
                <div class="p-12 text-center text-muted animate-fade-in">
                    <div class="w-20 h-20 bg-surface rounded-full flex items-center justify-center mx-auto mb-4 border border-soft shadow-sm">
                        <i class="ph ph-chat-teardrop-slash text-4xl text-accent"></i>
                    </div>
                    <h3 class="font-bold text-lg text-primary mb-1">Belum ada diskusi</h3>
                    <p class="text-sm">Jadilah yang pertama memulai diskusi di kategori ini!</p>
                </div>
            <?php else: ?>
                <?php foreach($posts as $post): ?>
                    <?= renderPostCard($post, BASE_URL) ?>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
        
    </main>

    <?php require_once __DIR__ . '/includes/sidebar_right.php'; ?>

</div>

<!-- AJAX Scripts for interactions -->
<script>
// Handle Post Creation
document.getElementById('postForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnPost');
    const originalText = btn.innerHTML;
    
    btn.innerHTML = '<i class="ph ph-spinner animate-spin text-sm mr-1"></i> Posting';
    btn.disabled = true;

    try {
        const formData = new FormData(this);
        const response = await fetch('api/posts.php', { method: 'POST', body: formData });
        const result = await response.json();
        
        if (result.success) {
            window.showToast(result.message, 'success');
            setTimeout(() => window.location.reload(), 800);
        } else {
            window.showToast(result.message, 'error');
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    } catch (error) {
        window.showToast('Terjadi kesalahan', 'error');
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
