<?php
$pageTitle = 'Eksplorasi - EduDiskusi';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$user = currentUser();

// Fetch Trending Posts (Sorted by Like Count)
$stmt = $pdo->prepare("
    SELECT p.*, u.username, u.full_name, u.avatar, u.jenjang as user_jenjang, u.is_verified,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
           (SELECT COUNT(*) FROM bookmarks WHERE post_id = p.id AND user_id = ?) as is_bookmarked,
           (SELECT GROUP_CONCAT(pi.filename SEPARATOR ',') FROM post_images pi WHERE pi.post_id = p.id) as image_filenames
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.like_count DESC, p.created_at DESC 
    LIMIT 50
");
$stmt->execute([$user['id'], $user['id']]);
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
        
        <!-- Mobile Header -->
        <header class="md:hidden sticky top-0 bg-surface/80 glass z-30 px-4 py-3 border-b border-soft flex justify-between items-center">
            <span class="font-bold">Eksplorasi</span>
            <img src="<?= avatarUrl($user['avatar'], $user['username']) ?>" class="w-8 h-8 rounded-full border border-soft object-cover" alt="Profile" onclick="window.location.href='<?= BASE_URL ?>/profile.php'">
        </header>

        <!-- Desktop Page Title -->
        <div class="hidden md:flex sticky top-0 bg-primary/95 glass z-30 px-6 py-4 border-b border-soft items-center justify-between">
            <h1 class="text-xl font-bold">Sedang Populer</h1>
            <div class="text-sm text-yellow-500 font-semibold flex items-center gap-1 bg-yellow-500/10 px-3 py-1 rounded-full">
                <i class="ph-fill ph-fire"></i>
                <span>Tren Belajar</span>
            </div>
        </div>

        <!-- Posts timeline -->
        <div id="posts-container" class="divide-y divide-soft">
            <?php if(empty($posts)): ?>
                <div class="p-12 text-center text-muted animate-fade-in">
                    <div class="w-20 h-20 bg-surface rounded-full flex items-center justify-center mx-auto mb-4 border border-soft shadow-sm">
                        <i class="ph ph-compass-slash text-4xl text-accent"></i>
                    </div>
                    <h3 class="font-bold text-lg text-primary mb-1">Belum ada tren</h3>
                    <p class="text-sm">Mulailah membuat postingan edukatif agar tren dimulai!</p>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
