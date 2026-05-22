<?php
/**
 * EduDiskusi - Right Sidebar (Dynamic component)
 */
$_user = currentUser();

// 1. Fetch Top 5 Trending Hashtags
$trending_tags = [];
if (isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT * FROM hashtags ORDER BY trending_score DESC, post_count DESC LIMIT 5");
        $trending_tags = $stmt->fetchAll();
    } catch (PDOException $e) {
        // silent fail
    }
}

// 2. Fetch 3 Suggested Users to Follow (not current user, not already followed, ordered by points & rand)
$suggested_users = [];
if (isset($pdo) && $_user) {
    try {
        $stmt = $pdo->prepare("
            SELECT u.id, u.username, u.full_name, u.avatar, u.jenjang, u.is_verified
            FROM users u
            WHERE u.id != ? AND u.is_active = 1
              AND u.id NOT IN (SELECT following_id FROM follows WHERE follower_id = ?)
            ORDER BY u.edu_points DESC, RAND()
            LIMIT 3
        ");
        $stmt->execute([$_user['id'], $_user['id']]);
        $suggested_users = $stmt->fetchAll();
    } catch (PDOException $e) {
        // silent fail
    }
}
?>
<!-- Right Sidebar (Desktop Only) -->
<aside class="hidden lg:block w-80 p-6 sticky top-0 h-screen overflow-y-auto no-scrollbar border-l border-soft">
    
    <!-- Search Bar (Live Autocomplete Search) -->
    <div class="relative mb-8 group">
        <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-muted group-focus-within:text-accent transition-colors">
            <i class="ph ph-magnifying-glass text-lg"></i>
        </div>
        <input type="text" id="sidebar-search-input" class="bg-surface border border-soft text-sm rounded-full focus:ring-accent focus:border-accent block w-full pl-10 p-3 outline-none transition-all" placeholder="Cari diskusi, topik, dll..." autocomplete="off">
        <div id="sidebar-search-results" class="absolute left-0 right-0 mt-2 bg-surface border border-soft rounded-2xl shadow-lg z-50 hidden max-h-96 overflow-y-auto no-scrollbar" style="background-color: var(--color-surface);"></div>
    </div>

    <!-- Filter Jenjang -->
    <div class="bg-surface rounded-2xl p-5 mb-6 border border-soft shadow-soft">
        <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
            <i class="ph-fill ph-funnel text-accent"></i> Filter Jenjang
        </h3>
        <div class="flex flex-wrap gap-2" id="jenjang-filters">
            <?php 
            $jenjang_list = ['Semua', 'SD', 'SMP', 'SMA', 'Kuliah', 'Guru', 'Umum'];
            $active_filter = $_GET['jenjang'] ?? 'Semua';
            foreach($jenjang_list as $j): 
                $isActive = $active_filter === $j;
            ?>
            <a href="<?= BASE_URL ?>/?jenjang=<?= $j ?>" 
               class="px-4 py-1.5 rounded-full text-sm font-medium transition-all border <?= $isActive ? 'bg-accent text-white border-accent' : 'bg-primary text-muted border-soft hover:border-accent hover:text-accent' ?>">
                <?= $j ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Rekomendasi Teman (Siapa untuk Diikuti) -->
    <?php if (!empty($suggested_users)): ?>
    <div class="bg-surface rounded-2xl p-5 mb-6 border border-soft shadow-soft">
        <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
            <i class="ph-fill ph-users text-accent"></i> Siapa untuk Diikuti
        </h3>
        <div class="space-y-4">
            <?php foreach ($suggested_users as $s_user): ?>
                <div class="flex items-center justify-between gap-3">
                    <a href="<?= BASE_URL ?>/profile.php?u=<?= htmlspecialchars($s_user['username']) ?>" class="flex items-center gap-2.5 min-w-0">
                        <img src="<?= avatarUrl($s_user['avatar'], $s_user['username']) ?>" class="w-10 h-10 rounded-full border border-soft object-cover flex-shrink-0" alt="">
                        <div class="min-w-0">
                            <div class="font-bold text-sm text-primary truncate hover:underline flex items-center gap-1">
                                <span><?= htmlspecialchars($s_user['full_name']) ?></span>
                                <?php if ($s_user['is_verified']): ?>
                                    <i class="ph-fill ph-seal-check verified-icon text-accent"></i>
                                <?php endif; ?>
                            </div>
                            <div class="text-xs text-muted truncate">@<?= htmlspecialchars($s_user['username']) ?></div>
                        </div>
                    </a>
                    <button onclick="toggleFollow(this, <?= $s_user['id'] ?>)" data-following="0" class="follow-btn not-following text-xs py-1 px-3.5 rounded-full font-bold transition-all">
                        Ikuti
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Trending Topik -->
    <div class="bg-surface rounded-2xl p-5 mb-6 border border-soft shadow-soft">
        <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
            <i class="ph-fill ph-trend-up text-accent"></i> Topik Populer
        </h3>
        <div class="space-y-4">
            <?php if (empty($trending_tags)): ?>
                <div class="text-sm text-muted text-center py-2">Belum ada tren saat ini.</div>
            <?php else: ?>
                <?php foreach ($trending_tags as $tag): ?>
                    <a href="<?= BASE_URL ?>/search.php?q=<?= urlencode('#' . $tag['name']) ?>" class="block hover:bg-primary/50 p-2 rounded-xl transition-all border-b border-soft last:border-0 pb-3">
                        <span class="text-xs text-muted">Sedang tren di Indonesia</span>
                        <div class="font-bold text-sm text-accent">#<?= htmlspecialchars($tag['name']) ?></div>
                        <span class="text-xs text-muted"><?= $tag['post_count'] ?> postingan</span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tips Belajar -->
    <div class="bg-surface rounded-2xl p-5 border border-soft shadow-soft">
        <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
            <i class="ph-fill ph-lightbulb text-yellow-500"></i> Tips Hari Ini
        </h3>
        <div class="space-y-4">
            <div class="border-b border-soft pb-3 last:border-0 last:pb-0">
                <span class="text-xs font-semibold text-accent mb-1 block">Teknik Pomodoro</span>
                <p class="text-sm text-muted">Belajar 25 menit, istirahat 5 menit. Efektif menjaga fokus tanpa membuat otak lelah.</p>
            </div>
            <div class="border-b border-soft pb-3 last:border-0 last:pb-0">
                <span class="text-xs font-semibold text-accent mb-1 block">Feynman Technique</span>
                <p class="text-sm text-muted">Cara terbaik menguji pemahamanmu adalah dengan menjelaskannya kepada orang lain.</p>
            </div>
        </div>
    </div>

    <!-- Footer Links -->
    <div class="mt-6 flex flex-wrap gap-x-4 gap-y-2 text-xs text-muted px-2">
        <a href="#" class="hover:underline">Tentang EduDiskusi</a>
        <a href="#" class="hover:underline">Bantuan</a>
        <a href="#" class="hover:underline">Privasi</a>
        <a href="#" class="hover:underline">Ketentuan</a>
        <span>&copy; <?= date('Y') ?> EduDiskusi.</span>
    </div>

</aside>
