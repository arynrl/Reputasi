<?php
$pageTitle = 'Notifikasi - EduDiskusi';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$user = currentUser();

// Fetch Notifications from DB directly to avoid a flash of loading state
$stmt = $pdo->prepare("
    SELECT n.*, u.username as from_username, u.full_name as from_full_name, u.avatar as from_avatar
    FROM notifications n
    LEFT JOIN users u ON n.from_user_id = u.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 50
");
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

// Mark all as read as soon as they view this page
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0")
    ->execute([$user['id']]);
?>

<div class="max-w-7xl mx-auto flex">
    
    <?php require_once __DIR__ . '/includes/sidebar_left.php'; ?>

    <!-- Main Feed -->
    <main class="flex-1 min-w-0 pb-20 md:pb-0 border-r border-soft">
        
        <!-- Mobile Header -->
        <header class="md:hidden sticky top-0 bg-surface/80 glass z-30 px-4 py-3 border-b border-soft flex justify-between items-center">
            <span class="font-bold">Notifikasi</span>
            <img src="<?= avatarUrl($user['avatar'], $user['username']) ?>" class="w-8 h-8 rounded-full border border-soft object-cover" alt="Profile" onclick="window.location.href='<?= BASE_URL ?>/profile.php'">
        </header>

        <!-- Desktop Page Title -->
        <div class="hidden md:flex sticky top-0 bg-primary/95 glass z-30 px-6 py-4 border-b border-soft items-center justify-between">
            <h1 class="text-xl font-bold">Notifikasi</h1>
            <button onclick="markAllNotificationsRead()" class="text-sm text-accent hover:underline font-semibold flex items-center gap-1">
                <i class="ph ph-check-square"></i>
                <span>Tandai Semua Dibaca</span>
            </button>
        </div>

        <!-- Notifications List -->
        <div id="notifications-container" class="divide-y divide-soft">
            <?php if(empty($notifications)): ?>
                <div class="p-12 text-center text-muted animate-fade-in">
                    <div class="w-20 h-20 bg-surface rounded-full flex items-center justify-center mx-auto mb-4 border border-soft shadow-sm">
                        <i class="ph ph-bell-slash text-4xl text-accent"></i>
                    </div>
                    <h3 class="font-bold text-lg text-primary mb-1">Kotak Masuk Kosong</h3>
                    <p class="text-sm">Semua aktivitas sosialmu akan tampil disini!</p>
                </div>
            <?php else: ?>
                <?php foreach($notifications as $n): 
                    $avatar = avatarUrl($n['from_avatar'], $n['from_username'] ?? 'System');
                    $time = timeAgo($n['created_at']);
                    
                    // Setup icon based on notification type
                    $icon = 'ph ph-info';
                    $iconColor = 'text-accent';
                    if ($n['type'] === 'like') { $icon = 'ph-fill ph-heart'; $iconColor = 'text-red-500'; }
                    elseif ($n['type'] === 'comment') { $icon = 'ph-fill ph-chat-circle'; $iconColor = 'text-blue-500'; }
                    elseif ($n['type'] === 'reply') { $icon = 'ph-fill ph-arrow-u-up-left'; $iconColor = 'text-blue-500'; }
                    elseif ($n['type'] === 'follow') { $icon = 'ph-fill ph-user-plus'; $iconColor = 'text-purple-500'; }
                    elseif ($n['type'] === 'mention') { $icon = 'ph-bold ph-at'; $iconColor = 'text-green-500'; }
                    
                    $link = BASE_URL . '/profile.php?u=' . ($n['from_username'] ?? '');
                    if ($n['post_id']) {
                        $link = BASE_URL . '/post.php?id=' . $n['post_id'];
                    }
                ?>
                <a href="<?= $link ?>" class="p-4 md:p-6 hover:bg-surface/40 transition-colors flex gap-4 items-start <?= $n['is_read'] ? '' : 'bg-accent/5' ?> animate-fade-in">
                    <div class="mt-1 flex-shrink-0 w-8 h-8 rounded-full bg-surface border border-soft flex items-center justify-center <?= $iconColor ?>">
                        <i class="<?= $icon ?> text-lg"></i>
                    </div>
                    <div class="flex-shrink-0">
                        <img src="<?= $avatar ?>" class="w-10 h-10 rounded-full border border-soft object-cover" alt="">
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm md:text-base leading-relaxed text-primary">
                            <strong><?= htmlspecialchars($n['from_full_name'] ?? 'System') ?></strong> 
                            <?= htmlspecialchars($n['message']) ?>
                        </p>
                        <span class="text-xs text-muted block mt-1"><?= $time ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
    </main>

    <?php require_once __DIR__ . '/includes/sidebar_right.php'; ?>

</div>

<script>
async function markAllNotificationsRead() {
    try {
        const fd = new FormData();
        fd.append('action', 'mark_read');
        const res = await fetch('api/notifications.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            window.showToast(data.message, 'success');
            setTimeout(() => window.location.reload(), 500);
        }
    } catch(e) {}
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
