<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$_u = currentUser();
$_unreadNotif = 0;
if ($_u && isset($pdo)) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $s->execute([$_u['id']]);
    $_unreadNotif = (int)$s->fetchColumn();
}

$navItems = [
    ['href' => BASE_URL . '/',                'icon' => 'ph-house',            'icon_active' => 'ph-house-fill',            'label' => 'Beranda',       'page' => 'index.php'],
    ['href' => BASE_URL . '/explore.php',     'icon' => 'ph-compass',          'icon_active' => 'ph-compass-fill',          'label' => 'Eksplorasi',    'page' => 'explore.php'],
    ['href' => BASE_URL . '/search.php',      'icon' => 'ph-magnifying-glass', 'icon_active' => 'ph-magnifying-glass',      'label' => 'Cari',          'page' => 'search.php'],
    ['href' => BASE_URL . '/notifications.php','icon'=> 'ph-bell',             'icon_active' => 'ph-bell-fill',             'label' => 'Notifikasi',    'page' => 'notifications.php', 'badge' => true],
    ['href' => BASE_URL . '/messages.php',    'icon' => 'ph-chat-centered-dots','icon_active'=> 'ph-chat-centered-dots-fill','label' => 'Pesan',        'page' => 'messages.php'],
    ['href' => BASE_URL . '/bookmarks.php',   'icon' => 'ph-bookmark-simple', 'icon_active' => 'ph-bookmark-simple-fill',  'label' => 'Tersimpan',     'page' => 'bookmarks.php'],
    ['href' => BASE_URL . '/profile.php',     'icon' => 'ph-user',            'icon_active' => 'ph-user-fill',             'label' => 'Profil',        'page' => 'profile.php'],
];
?>

<!-- ===== MOBILE BOTTOM NAV ===== -->
<nav class="mobile-nav md:hidden">
<?php foreach(array_slice($navItems, 0, 5) as $item):
    $isActive = $currentPage === $item['page'];
    $icon = $isActive ? $item['icon_active'] : $item['icon'];
?>
    <a href="<?= $item['href'] ?>" class="mobile-nav-item <?= $isActive ? 'active' : '' ?>">
        <i class="ph <?= $icon ?>" style="font-size:22px"></i>
        <?php if (!empty($item['badge']) && $_unreadNotif > 0): ?>
            <span id="mobile-notif-badge" class="notif-badge"><?= $_unreadNotif > 9 ? '9+' : $_unreadNotif ?></span>
        <?php endif; ?>
        <span style="font-size:11px"><?= $item['label'] ?></span>
    </a>
<?php endforeach; ?>
<!-- Floating Compose FAB (Mobile only) -->
<a href="#" onclick="event.preventDefault(); const txt = document.getElementById('post-textarea'); if (txt) { txt.focus(); window.scrollTo({top: 0, behavior: 'smooth'}); } else { window.location.href = '<?= BASE_URL ?>/index.php?focus=1'; }" class="md:hidden fixed bottom-20 right-6 w-14 h-14 bg-accent hover:bg-accent-hover text-white rounded-full flex items-center justify-center shadow-lg z-50 transition-all active:scale-95" style="box-shadow: 0 4px 14px rgba(29, 155, 240, 0.4);">
    <i class="ph-bold ph-pencil-line text-2xl"></i>
</a>
</nav>

<!-- ===== DESKTOP LEFT SIDEBAR ===== -->
<nav class="hidden md:flex sidebar-desktop" style="width:260px;flex-shrink:0;padding:20px 12px;position:sticky;top:0;height:100vh;overflow-y:auto;display:flex;flex-direction:column;border-right:1px solid var(--color-border)">

    <!-- Logo -->
    <a href="<?= BASE_URL ?>/" style="display:flex;align-items:center;gap:10px;padding:8px 12px;margin-bottom:16px;text-decoration:none;border-radius:12px;transition:background 0.15s" onmouseover="this.style.background='var(--color-surface-2)'" onmouseout="this.style.background='transparent'">
        <div style="width:40px;height:40px;background:var(--color-accent);border-radius:12px;display:flex;align-items:center;justify-content:center;color:white;font-size:22px;flex-shrink:0;box-shadow:0 4px 12px var(--color-accent-glow)">
            <i class="ph-bold ph-graduation-cap"></i>
        </div>
        <span style="font-size:18px;font-weight:800;letter-spacing:-0.02em;color:var(--color-text)">EduDiskusi</span>
    </a>

    <!-- Nav Links -->
    <div style="display:flex;flex-direction:column;gap:2px;flex:1">
    <?php foreach($navItems as $item):
        $isActive = $currentPage === $item['page'];
        $icon = $isActive ? $item['icon_active'] : $item['icon'];
    ?>
        <a href="<?= $item['href'] ?>" class="sidebar-link <?= $isActive ? 'active' : '' ?>" style="<?= $isActive ? 'font-weight:700;color:var(--color-accent)' : '' ?>;position:relative">
            <i class="ph <?= $icon ?>" style="font-size:22px;flex-shrink:0"></i>
            <span><?= $item['label'] ?></span>
            <?php if (!empty($item['badge']) && $_unreadNotif > 0): ?>
                <span id="notif-badge" style="background:#ef4444;color:white;border-radius:9999px;font-size:11px;font-weight:700;min-width:18px;height:18px;display:flex;align-items:center;justify-content:center;padding:0 4px;margin-left:auto"><?= $_unreadNotif > 9 ? '9+' : $_unreadNotif ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>

    <?php if (($_u['role'] ?? '') === 'admin'): ?>
        <a href="<?= BASE_URL ?>/admin/" class="sidebar-link <?= strpos($currentPage,'admin')!==false ? 'active' : '' ?>">
            <i class="ph ph-shield-check" style="font-size:22px"></i>
            <span>Admin</span>
        </a>
    <?php endif; ?>
    </div>

    <!-- Compose Button -->
    <div style="margin:16px 0">
        <button onclick="document.getElementById('post-textarea')?.focus() || document.getElementById('compose-modal')?.style.display='flex'" 
                style="width:100%;padding:13px;background:var(--color-accent);color:white;border:none;border-radius:9999px;font-weight:700;font-size:16px;cursor:pointer;transition:all 0.15s;box-shadow:0 4px 12px var(--color-accent-glow)"
                onmouseover="this.style.background='var(--color-accent-hover)'" onmouseout="this.style.background='var(--color-accent)'">
            <i class="ph-bold ph-pencil-line" style="margin-right:6px"></i> Posting
        </button>
    </div>

    <!-- User Profile Mini -->
    <?php if ($_u): ?>
    <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 12px;border-radius:12px;transition:background 0.15s;cursor:pointer;margin-top:auto" 
         onmouseover="this.style.background='var(--color-surface-2)'" onmouseout="this.style.background='transparent'"
         onclick="window.location.href='<?= BASE_URL ?>/profile.php'">
        <div style="display:flex;align-items:center;gap:10px;min-width:0">
            <img src="<?= avatarUrl($_u['avatar'], $_u['username']) ?>" style="width:40px;height:40px;border-radius:50%;object-fit:cover;flex-shrink:0;border:2px solid var(--color-border)" alt="Avatar">
            <div style="min-width:0">
                <div style="font-weight:700;font-size:14px;color:var(--color-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($_u['full_name']) ?></div>
                <div style="font-size:12px;color:var(--color-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap">@<?= htmlspecialchars($_u['username']) ?></div>
            </div>
        </div>
        <div style="display:flex;gap:4px">
            <button id="theme-toggle" onclick="event.stopPropagation();toggleTheme()" title="Ganti Tema" style="padding:6px;border-radius:8px;background:none;border:none;cursor:pointer;color:var(--color-text-muted);font-size:18px;transition:background 0.15s" onmouseover="this.style.background='var(--color-surface-2)'" onmouseout="this.style.background='transparent'">
                <i id="theme-toggle-dark-icon" class="ph ph-moon hidden"></i>
                <i id="theme-toggle-light-icon" class="ph ph-sun hidden"></i>
            </button>
            <a href="<?= BASE_URL ?>/api/logout.php" title="Logout" style="padding:6px;border-radius:8px;color:var(--color-text-muted);font-size:18px;transition:background 0.15s;display:flex;align-items:center" onmouseover="this.style.color='#ef4444'" onmouseout="this.style.color='var(--color-text-muted)'">
                <i class="ph ph-sign-out"></i>
            </a>
        </div>
    </div>
    <?php endif; ?>
</nav>
