<?php
/**
 * EduDiskusi - Admin Dashboard Workspace
 */
$pageTitle = 'Dashboard Admin - EduDiskusi';
require_once __DIR__ . '/../includes/header.php';
requireAdmin();

$adminUser = currentUser();
$admin_msg = $_SESSION['admin_msg'] ?? null;
unset($_SESSION['admin_msg']);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $msg = '';
    $status = 'success';

    try {
        if ($action === 'dismiss_report') {
            $report_id = (int)$_POST['report_id'];
            $stmt = $pdo->prepare("UPDATE reports SET status = 'dismissed' WHERE id = ?");
            $stmt->execute([$report_id]);
            $msg = 'Laporan berhasil ditolak.';
        }
        
        elseif ($action === 'resolve_report') {
            $report_id = (int)$_POST['report_id'];
            $post_id = (int)$_POST['post_id'];
            
            // Mark report resolved
            $stmt = $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?");
            $stmt->execute([$report_id]);
            
            // Delete post
            $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
            $stmt->execute([$post_id]);
            
            $msg = 'Laporan diselesaikan dan postingan dihapus.';
        }
        
        elseif ($action === 'deactivate_user') {
            $user_id = (int)$_POST['user_id'];
            $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            $stmt->execute([$user_id]);
            $msg = 'Akun pengguna dinonaktifkan.';
        }
        
        elseif ($action === 'activate_user') {
            $user_id = (int)$_POST['user_id'];
            $stmt = $pdo->prepare("UPDATE users SET is_active = 1 WHERE id = ?");
            $stmt->execute([$user_id]);
            $msg = 'Akun pengguna berhasil diaktifkan kembali.';
        }
        
        elseif ($action === 'toggle_verify') {
            $user_id = (int)$_POST['user_id'];
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 - is_verified WHERE id = ?");
            $stmt->execute([$user_id]);
            $msg = 'Status verifikasi pengguna diperbarui.';
        }

        elseif ($action === 'award_badge') {
            $user_id = (int)$_POST['user_id'];
            $badge_id = (int)$_POST['badge_id'];
            
            $stmt = $pdo->prepare("INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $badge_id]);
            
            // Fetch badge name
            $bStmt = $pdo->prepare("SELECT name FROM badges WHERE id = ?");
            $bStmt->execute([$badge_id]);
            $badgeName = $bStmt->fetchColumn();
            
            createNotification($pdo, $user_id, $adminUser['id'], 'badge', "Selamat! Anda dianugerahi lencana baru: {$badgeName}", null, null);
            
            $msg = 'Lencana berhasil diberikan ke pengguna.';
        }
        
        $_SESSION['admin_msg'] = ['text' => $msg, 'status' => $status];
    } catch (PDOException $e) {
        $_SESSION['admin_msg'] = ['text' => 'Database error: ' . $e->getMessage(), 'status' => 'error'];
    }
    
    header('Location: ' . BASE_URL . '/admin/');
    exit;
}

// Fetch stats
$stats = [];
if (isset($pdo)) {
    $stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['total_posts'] = $pdo->query("SELECT COUNT(*) FROM posts WHERE parent_id IS NULL")->fetchColumn();
    $stats['pending_reports'] = $pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'pending'")->fetchColumn();
    $stats['total_points'] = $pdo->query("SELECT SUM(edu_points) FROM users")->fetchColumn();
}

// Fetch reports
$reports = [];
if (isset($pdo)) {
    $stmt = $pdo->query("
        SELECT r.*, 
               u1.username AS reporter_username, u1.full_name AS reporter_fullname,
               u2.username AS reported_username, u2.full_name AS reported_fullname, u2.is_active AS reported_active,
               p.content AS post_content
        FROM reports r
        JOIN users u1 ON r.reporter_id = u1.id
        LEFT JOIN users u2 ON r.reported_user_id = u2.id
        LEFT JOIN posts p ON r.post_id = p.id
        ORDER BY r.status = 'pending' DESC, r.created_at DESC
    ");
    $reports = $stmt->fetchAll();
}

// Fetch users & badges
$users = [];
$badges = [];
if (isset($pdo)) {
    $users = $pdo->query("SELECT id, username, full_name, edu_points, is_verified, is_active FROM users ORDER BY full_name ASC")->fetchAll();
    $badges = $pdo->query("SELECT id, name, icon, color FROM badges ORDER BY name ASC")->fetchAll();
}
?>

<div class="max-w-7xl mx-auto flex">
    
    <?php require_once __DIR__ . '/../includes/sidebar_left.php'; ?>

    <!-- Main Workspace -->
    <main class="flex-1 min-w-0 pb-20 md:pb-0 border-r border-soft">
        
        <!-- Header -->
        <div class="sticky top-0 bg-primary/95 glass z-30 px-6 py-4 border-b border-soft flex items-center justify-between">
            <h1 class="text-xl font-bold flex items-center gap-2">
                <i class="ph-bold ph-shield-check text-accent"></i> Dashboard Admin
            </h1>
            <span class="text-xs bg-accent/10 text-accent font-semibold px-3 py-1 rounded-full">
                Admin Area
            </span>
        </div>

        <div class="p-6 space-y-8">
            
            <!-- Toast notification emulation if redirected with message -->
            <?php if ($admin_msg): ?>
                <script>
                    window.addEventListener('DOMContentLoaded', () => {
                        window.showToast("<?= htmlspecialchars($admin_msg['text']) ?>", "<?= $admin_msg['status'] ?>");
                    });
                </script>
            <?php endif; ?>

            <!-- Stats Grid -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="admin-stat-card">
                    <span class="text-xs font-semibold text-muted block mb-1">Total Pengguna</span>
                    <div class="admin-stat-number"><?= number_format($stats['total_users'] ?? 0) ?></div>
                </div>
                <div class="admin-stat-card">
                    <span class="text-xs font-semibold text-muted block mb-1">Total Postingan</span>
                    <div class="admin-stat-number"><?= number_format($stats['total_posts'] ?? 0) ?></div>
                </div>
                <div class="admin-stat-card">
                    <span class="text-xs font-semibold text-muted block mb-1">Laporan Baru</span>
                    <div class="admin-stat-number <?= ($stats['pending_reports'] ?? 0) > 0 ? 'text-red-500' : 'text-accent' ?>">
                        <?= number_format($stats['pending_reports'] ?? 0) ?>
                    </div>
                </div>
                <div class="admin-stat-card">
                    <span class="text-xs font-semibold text-muted block mb-1">Poin Edukasi</span>
                    <div class="admin-stat-number"><?= number_format($stats['total_points'] ?? 0) ?></div>
                </div>
            </div>

            <!-- Award Badge Section -->
            <div class="bg-surface rounded-2xl p-6 border border-soft shadow-soft">
                <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
                    <i class="ph-fill ph-trophy text-yellow-500"></i> Berikan Penghargaan / Lencana
                </h3>
                <form action="" method="POST" class="flex flex-col md:flex-row gap-4 items-end">
                    <input type="hidden" name="action" value="award_badge">
                    <div class="flex-1 w-full">
                        <label class="block text-xs font-semibold text-muted mb-2">Pilih Pengguna</label>
                        <select name="user_id" required class="appearance-none bg-primary border border-soft text-primary text-sm rounded-xl p-3 focus:ring-accent focus:border-accent w-full outline-none">
                            <option value="">-- Pilih Pengguna --</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= $u['id'] ?>">
                                    <?= htmlspecialchars($u['full_name']) ?> (@<?= htmlspecialchars($u['username']) ?>) - <?= $u['edu_points'] ?> Poin
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex-1 w-full">
                        <label class="block text-xs font-semibold text-muted mb-2">Pilih Lencana</label>
                        <select name="badge_id" required class="appearance-none bg-primary border border-soft text-primary text-sm rounded-xl p-3 focus:ring-accent focus:border-accent w-full outline-none">
                            <option value="">-- Pilih Lencana --</option>
                            <?php foreach ($badges as $b): ?>
                                <option value="<?= $b['id'] ?>">
                                    <?= htmlspecialchars($b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary py-3 px-6 h-[46px] w-full md:w-auto">
                        Berikan Lencana
                    </button>
                </form>
            </div>

            <!-- Reports Moderation Section -->
            <div class="bg-surface rounded-2xl p-6 border border-soft shadow-soft">
                <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
                    <i class="ph-fill ph-flag text-red-500"></i> Moderasi Laporan Masuk
                </h3>
                
                <?php if (empty($reports)): ?>
                    <div class="text-center py-8 text-muted">
                        <i class="ph ph-shield-check text-4xl text-accent mb-2 display-block"></i>
                        <p class="text-sm font-semibold">Tidak ada laporan masuk saat ini.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead>
                                <tr class="border-b border-soft text-muted font-semibold text-xs">
                                    <th class="py-3 px-4">Reporter</th>
                                    <th class="py-3 px-4">Postingan Dilaporkan</th>
                                    <th class="py-3 px-4">Alasan / Catatan</th>
                                    <th class="py-3 px-4">Status</th>
                                    <th class="py-3 px-4 text-right">Aksi Moderasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-soft">
                                <?php foreach ($reports as $r): ?>
                                    <tr class="hover:bg-primary/30 transition-colors">
                                        <!-- Reporter details -->
                                        <td class="py-4 px-4">
                                            <div class="font-bold text-primary"><?= htmlspecialchars($r['reporter_fullname']) ?></div>
                                            <div class="text-xs text-muted">@<?= htmlspecialchars($r['reporter_username']) ?></div>
                                        </td>
                                        
                                        <!-- Reported Post details -->
                                        <td class="py-4 px-4 max-w-xs">
                                            <?php if ($r['post_id'] && $r['post_content']): ?>
                                                <div class="text-xs text-muted mb-1 flex items-center gap-1">
                                                    <span>Oleh:</span>
                                                    <span class="font-semibold text-primary">@<?= htmlspecialchars($r['reported_username']) ?></span>
                                                    <?php if (!$r['reported_active']): ?>
                                                        <span class="text-[10px] text-red-500 bg-red-500/10 px-1.5 py-0.5 rounded-full font-bold">Banned</span>
                                                    <?php endif; ?>
                                                </div>
                                                <p class="truncate text-xs text-primary italic">"<?= htmlspecialchars($r['post_content']) ?>"</p>
                                                <a href="<?= BASE_URL ?>/post.php?id=<?= $r['post_id'] ?>" target="_blank" class="text-[11px] text-accent hover:underline flex items-center gap-0.5 mt-1 font-semibold">
                                                    Lihat Detail Post <i class="ph ph-arrow-square-out"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-xs text-muted italic">Postingan sudah dihapus</span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- Reason / description -->
                                        <td class="py-4 px-4">
                                            <span class="text-xs font-bold uppercase tracking-wider px-2 py-0.5 rounded-full border 
                                                <?= $r['reason'] === 'spam' ? 'text-yellow-500 border-yellow-500/30 bg-yellow-500/5' : 
                                                    ($r['reason'] === 'harassment' ? 'text-red-500 border-red-500/30 bg-red-500/5' : 'text-blue-500 border-blue-500/30 bg-blue-500/5') ?>">
                                                <?= htmlspecialchars($r['reason']) ?>
                                            </span>
                                            <div class="text-xs text-muted mt-1.5"><?= htmlspecialchars($r['description'] ?: '-') ?></div>
                                        </td>
                                        
                                        <!-- Status -->
                                        <td class="py-4 px-4">
                                            <span class="text-xs font-semibold px-2 py-1 rounded-full 
                                                <?= $r['status'] === 'pending' ? 'bg-yellow-500/10 text-yellow-500' : 
                                                    ($r['status'] === 'dismissed' ? 'bg-gray-500/10 text-muted' : 'bg-green-500/10 text-green-500') ?>">
                                                <?= ucfirst($r['status']) ?>
                                            </span>
                                        </td>
                                        
                                        <!-- Action Buttons -->
                                        <td class="py-4 px-4 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                <?php if ($r['status'] === 'pending'): ?>
                                                    <!-- Dismiss Report -->
                                                    <form action="" method="POST" onsubmit="return confirm('Abaikan laporan ini?')" class="inline">
                                                        <input type="hidden" name="action" value="dismiss_report">
                                                        <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                                                        <button type="submit" class="p-2 rounded-lg bg-surface-2 text-muted hover:text-primary transition-colors" title="Abaikan Laporan">
                                                            <i class="ph ph-prohibit text-lg"></i>
                                                        </button>
                                                    </form>
                                                    
                                                    <!-- Resolve & Delete Post -->
                                                    <?php if ($r['post_id'] && $r['post_content']): ?>
                                                        <form action="" method="POST" onsubmit="return confirm('Hapus postingan ini dan tandai laporan selesai?')" class="inline">
                                                            <input type="hidden" name="action" value="resolve_report">
                                                            <input type="hidden" name="report_id" value="<?= $r['id'] ?>">
                                                            <input type="hidden" name="post_id" value="<?= $r['post_id'] ?>">
                                                            <button type="submit" class="p-2 rounded-lg bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white transition-colors" title="Hapus Postingan & Selesaikan">
                                                                <i class="ph ph-trash text-lg"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                
                                                <!-- Deactivate / Suspend User -->
                                                <?php if ($r['reported_user_id'] && $r['reported_user_id'] != $adminUser['id']): ?>
                                                    <?php if ($r['reported_active']): ?>
                                                        <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menonaktifkan akun pengguna ini?')" class="inline">
                                                            <input type="hidden" name="action" value="deactivate_user">
                                                            <input type="hidden" name="user_id" value="<?= $r['reported_user_id'] ?>">
                                                            <button type="submit" class="p-2 rounded-lg bg-orange-500/10 text-orange-500 hover:bg-orange-500 hover:text-white transition-all" title="Banned Akun Pengguna">
                                                                <i class="ph ph-user-minus text-lg"></i>
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <form action="" method="POST" onsubmit="return confirm('Aktifkan kembali akun pengguna ini?')" class="inline">
                                                            <input type="hidden" name="action" value="activate_user">
                                                            <input type="hidden" name="user_id" value="<?= $r['reported_user_id'] ?>">
                                                            <button type="submit" class="p-2 rounded-lg bg-green-500/10 text-green-500 hover:bg-green-500 hover:text-white transition-all" title="Aktifkan Kembali Pengguna">
                                                                <i class="ph ph-user-plus text-lg"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Manage Verification Status -->
            <div class="bg-surface rounded-2xl p-6 border border-soft shadow-soft">
                <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
                    <i class="ph-fill ph-seal-check text-accent"></i> Manajemen Verifikasi Pengguna
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="border-b border-soft text-muted font-semibold text-xs">
                                <th class="py-3 px-4">Nama Lengkap</th>
                                <th class="py-3 px-4">Username</th>
                                <th class="py-3 px-4">Poin Edukasi</th>
                                <th class="py-3 px-4">Status Verifikasi</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-soft">
                            <?php foreach ($users as $usr): ?>
                                <tr class="hover:bg-primary/30 transition-colors">
                                    <td class="py-3 px-4 font-bold text-primary flex items-center gap-1.5">
                                        <?= htmlspecialchars($usr['full_name']) ?>
                                        <?php if ($usr['is_verified']): ?>
                                            <i class="ph-fill ph-seal-check verified-icon text-accent"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-muted">@<?= htmlspecialchars($usr['username']) ?></td>
                                    <td class="py-3 px-4 font-semibold text-accent"><?= number_format($usr['edu_points']) ?></td>
                                    <td class="py-3 px-4">
                                        <span class="text-xs px-2 py-0.5 rounded-full <?= $usr['is_verified'] ? 'bg-accent/10 text-accent font-bold' : 'bg-surface-2 text-muted' ?>">
                                            <?= $usr['is_verified'] ? 'Terverifikasi' : 'Biasa' ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <form action="" method="POST" class="inline">
                                            <input type="hidden" name="action" value="toggle_verify">
                                            <input type="hidden" name="user_id" value="<?= $usr['id'] ?>">
                                            <button type="submit" class="text-xs font-bold py-1 px-3 rounded-full transition-all border <?= $usr['is_verified'] ? 'border-red-500/30 text-red-500 hover:bg-red-500/10' : 'border-accent/30 text-accent hover:bg-accent/10' ?>">
                                                <?= $usr['is_verified'] ? 'Cabut Verifikasi' : 'Verifikasi' ?>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </main>

    <!-- Right Sidebar dummy (Desktop) -->
    <aside class="hidden lg:block w-80 p-6 sticky top-0 h-screen overflow-y-auto no-scrollbar border-l border-soft bg-surface/10">
        <div class="bg-surface rounded-2xl p-5 border border-soft shadow-soft">
            <h3 class="font-bold text-sm text-muted mb-3 flex items-center gap-2 uppercase tracking-wider">
                <i class="ph ph-info"></i> Petunjuk Moderator
            </h3>
            <div class="space-y-4 text-xs text-muted leading-relaxed">
                <div>
                    <span class="font-bold text-primary block mb-1">Tinjau Laporan</span>
                    <p>Postingan yang dilaporkan sebagai pelanggaran dapat dihapus langsung dengan menekan tombol tempat sampah.</p>
                </div>
                <div>
                    <span class="font-bold text-primary block mb-1">Banned Pengguna</span>
                    <p>Akun yang terindikasi melakukan spam berulang kali dapat dinonaktifkan sehingga tidak bisa login ke platform.</p>
                </div>
                <div>
                    <span class="font-bold text-primary block mb-1">Verifikasi</span>
                    <p>Berikan lencana centang biru (Verified) untuk guru teladan, moderator tepercaya, atau pelajar berprestasi tinggi.</p>
                </div>
            </div>
        </div>
    </aside>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
