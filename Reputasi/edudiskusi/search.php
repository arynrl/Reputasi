<?php
$pageTitle = 'Cari - EduDiskusi';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$user = currentUser();
$q = trim($_GET['q'] ?? '');
$tab = $_GET['tab'] ?? 'posts';

$posts = [];
$users_list = [];
$hashtags_list = [];

if (strlen($q) >= 2) {
    if ($tab === 'posts') {
        // Search Posts using LIKE or Full-Text search if supported
        $searchTerm = "%{$q}%";
        $stmt = $pdo->prepare("
            SELECT p.*, u.username, u.full_name, u.avatar, u.jenjang as user_jenjang, u.is_verified,
                   (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
                   (SELECT COUNT(*) FROM bookmarks WHERE post_id = p.id AND user_id = ?) as is_bookmarked,
                   (SELECT GROUP_CONCAT(pi.filename SEPARATOR ',') FROM post_images pi WHERE pi.post_id = p.id) as image_filenames
            FROM posts p 
            JOIN users u ON p.user_id = u.id 
            WHERE p.content LIKE ? OR p.kategori LIKE ?
            ORDER BY p.created_at DESC
            LIMIT 50
        ");
        $stmt->execute([$user['id'], $user['id'], $searchTerm, $searchTerm]);
        $posts = $stmt->fetchAll();

        // Map post images
        foreach ($posts as &$post) {
            if (!empty($post['image_filenames'])) {
                $files = explode(',', $post['image_filenames']);
                $post['images'] = array_map(fn($f) => ['filename' => $f], $files);
            } else {
                $post['images'] = [];
            }
        }
        unset($post);
    } 
    
    elseif ($tab === 'users') {
        // Search Users
        $searchTerm = "%{$q}%";
        $stmt = $pdo->prepare("
            SELECT u.*,
                   (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = u.id) as is_following
            FROM users u
            WHERE (u.username LIKE ? OR u.full_name LIKE ? OR u.bio LIKE ? OR u.sekolah LIKE ?) AND u.is_active = 1
            LIMIT 30
        ");
        $stmt->execute([$user['id'], $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        $users_list = $stmt->fetchAll();
    } 
    
    elseif ($tab === 'hashtags') {
        // Search Hashtags
        $cleanHash = ltrim($q, '#');
        $searchTerm = "%{$cleanHash}%";
        $stmt = $pdo->prepare("
            SELECT * FROM hashtags 
            WHERE name LIKE ? 
            ORDER BY post_count DESC
            LIMIT 30
        ");
        $stmt->execute([$searchTerm]);
        $hashtags_list = $stmt->fetchAll();
    }
}
?>

<div class="max-w-7xl mx-auto flex">
    
    <?php require_once __DIR__ . '/includes/sidebar_left.php'; ?>

    <!-- Main Feed -->
    <main class="flex-1 min-w-0 pb-20 md:pb-0 border-r border-soft">
        
        <!-- Search bar header -->
        <header class="sticky top-0 bg-primary/95 glass z-30 px-4 py-3 border-b border-soft flex flex-col gap-3">
            <form action="search.php" method="GET" class="relative group w-full">
                <input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
                <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-muted group-focus-within:text-accent transition-colors">
                    <i class="ph ph-magnifying-glass text-xl"></i>
                </div>
                <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" required minlength="2" 
                       class="bg-surface border border-soft text-sm rounded-full focus:ring-accent focus:border-accent block w-full pl-11 p-3.5 outline-none transition-all" 
                       placeholder="Cari diskusi, pengguna, topik sekolah...">
            </form>

            <!-- Search Tabs -->
            <div class="flex">
                <a href="?q=<?= urlencode($q) ?>&tab=posts" class="feed-tab <?= $tab === 'posts' ? 'active' : '' ?>">
                    Diskusi
                </a>
                <a href="?q=<?= urlencode($q) ?>&tab=users" class="feed-tab <?= $tab === 'users' ? 'active' : '' ?>">
                    Pengguna
                </a>
                <a href="?q=<?= urlencode($q) ?>&tab=hashtags" class="feed-tab <?= $tab === 'hashtags' ? 'active' : '' ?>">
                    Topik/Hashtag
                </a>
            </div>
        </header>

        <!-- Search Results -->
        <div id="search-results-container" class="divide-y divide-soft">
            <?php if (strlen($q) < 2): ?>
                <div class="p-12 text-center text-muted animate-fade-in">
                    <div class="w-20 h-20 bg-surface rounded-full flex items-center justify-center mx-auto mb-4 border border-soft shadow-sm">
                        <i class="ph ph-magnifying-glass text-4xl text-accent"></i>
                    </div>
                    <h3 class="font-bold text-lg text-primary mb-1">Cari Sesuatu</h3>
                    <p class="text-sm">Ketik minimal 2 karakter untuk mencari di EduDiskusi.</p>
                </div>
            <?php elseif ($tab === 'posts'): ?>
                <?php if (empty($posts)): ?>
                    <div class="p-12 text-center text-muted animate-fade-in">
                        <p class="font-semibold mb-1">Tidak ada hasil diskusi untuk "<?= htmlspecialchars($q) ?>"</p>
                        <p class="text-sm">Coba gunakan kata kunci lain.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($posts as $post): ?>
                        <?= renderPostCard($post, BASE_URL) ?>
                    <?php endforeach; ?>
                <?php endif; ?>

            <?php elseif ($tab === 'users'): ?>
                <?php if (empty($users_list)): ?>
                    <div class="p-12 text-center text-muted animate-fade-in">
                        <p class="font-semibold mb-1">Tidak ada hasil pengguna untuk "<?= htmlspecialchars($q) ?>"</p>
                        <p class="text-sm">Periksa kembali ejaan username atau nama.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($users_list as $u): 
                        $avatar = avatarUrl($u['avatar'], $u['username']);
                        $isFollowing = (bool)$u['is_following'];
                    ?>
                    <div class="p-4 md:p-6 hover:bg-surface/30 transition-colors flex items-center justify-between gap-4 animate-fade-in">
                        <a href="profile.php?u=<?= $u['username'] ?>" class="flex items-center gap-3 min-w-0">
                            <img src="<?= $avatar ?>" class="w-12 h-12 rounded-full border border-soft object-cover" alt="">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1">
                                    <span class="font-bold text-primary truncate hover:underline"><?= htmlspecialchars($u['full_name']) ?></span>
                                    <?php if($u['is_verified']): ?>
                                        <i class="ph-fill ph-seal-check text-accent text-sm"></i>
                                    <?php endif; ?>
                                </div>
                                <span class="text-sm text-muted block">@<?= htmlspecialchars($u['username']) ?></span>
                                <?php if($u['bio']): ?>
                                    <span class="text-xs text-muted block truncate mt-1"><?= htmlspecialchars($u['bio']) ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                        <?php if($u['id'] !== $user['id']): ?>
                            <button onclick="toggleFollow(this, <?= $u['id'] ?>)" 
                                    data-following="<?= $isFollowing ? '1' : '0' ?>"
                                    class="follow-btn <?= $isFollowing ? 'following' : 'not-following' ?> font-semibold py-1.5 px-5 rounded-full text-xs transition-all">
                                <?= $isFollowing ? 'Mengikuti' : 'Ikuti' ?>
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

            <?php elseif ($tab === 'hashtags'): ?>
                <?php if (empty($hashtags_list)): ?>
                    <div class="p-12 text-center text-muted animate-fade-in">
                        <p class="font-semibold mb-1">Tidak ada hasil topik untuk "<?= htmlspecialchars($q) ?>"</p>
                        <p class="text-sm">Topik yang belum dibuat akan otomatis muncul saat dibahas di diskusi.</p>
                    </div>
                <?php else: ?>
                    <?php foreach($hashtags_list as $h): ?>
                    <a href="search.php?q=%23<?= urlencode($h['name']) ?>&tab=posts" class="p-4 md:p-6 hover:bg-surface/30 transition-colors flex items-center gap-4 animate-fade-in">
                        <div class="w-12 h-12 rounded-full bg-accent/10 flex items-center justify-center text-accent text-xl">
                            <i class="ph ph-hash"></i>
                        </div>
                        <div>
                            <span class="font-bold text-accent text-base block hover:underline">#<?= htmlspecialchars($h['name']) ?></span>
                            <span class="text-xs text-muted mt-1 block"><?= number_format($h['post_count']) ?> diskusi membahas ini</span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
    </main>

    <?php require_once __DIR__ . '/includes/sidebar_right.php'; ?>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
