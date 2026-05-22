<?php
$pageTitle = 'Profil - EduDiskusi';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$current_user = currentUser();
$username_param = $_GET['u'] ?? $current_user['username'];

// Fetch User Profile
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username_param]);
$profile = $stmt->fetch();

if (!$profile) {
    echo "<div class='text-center p-12 text-primary bg-primary min-h-screen'><h2 class='text-2xl font-bold mb-4'>⚠️ Pengguna Tidak Ditemukan</h2><p class='text-muted'>Username @".htmlspecialchars($username_param)." tidak terdaftar di EduDiskusi.</p><a href='".BASE_URL."' class='text-accent hover:underline font-semibold mt-4 block'>Kembali ke Beranda</a></div>";
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$is_me = $profile['id'] === $current_user['id'];

// Check if following
$is_following = false;
if (!$is_me) {
    $stmt = $pdo->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$current_user['id'], $profile['id']]);
    $is_following = (bool)$stmt->fetch();
}

// Fetch User Badges
$stmt = $pdo->prepare("
    SELECT b.* FROM user_badges ub
    JOIN badges b ON ub.badge_id = b.id
    WHERE ub.user_id = ?
");
$stmt->execute([$profile['id']]);
$badges = $stmt->fetchAll();

// Fetch Posts (Diskusi)
$stmt = $pdo->prepare("
    SELECT p.*, u.username, u.full_name, u.avatar, u.jenjang as user_jenjang, u.is_verified,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
           (SELECT COUNT(*) FROM bookmarks WHERE post_id = p.id AND user_id = ?) as is_bookmarked,
           (SELECT GROUP_CONCAT(pi.filename SEPARATOR ',') FROM post_images pi WHERE pi.post_id = p.id) as image_filenames
    FROM posts p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$current_user['id'], $current_user['id'], $profile['id']]);
$posts = $stmt->fetchAll();

// Fetch Liked Posts
$stmt = $pdo->prepare("
    SELECT p.*, u.username, u.full_name, u.avatar, u.jenjang as user_jenjang, u.is_verified,
           (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
           (SELECT COUNT(*) FROM bookmarks WHERE post_id = p.id AND user_id = ?) as is_bookmarked,
           (SELECT GROUP_CONCAT(pi.filename SEPARATOR ',') FROM post_images pi WHERE pi.post_id = p.id) as image_filenames
    FROM likes l
    JOIN posts p ON l.post_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE l.user_id = ?
    ORDER BY l.created_at DESC
");
$stmt->execute([$current_user['id'], $current_user['id'], $profile['id']]);
$liked_posts = $stmt->fetchAll();

// Fetch Bookmarked Posts (Visible only if is_me)
$bookmarked_posts = [];
if ($is_me) {
    $stmt = $pdo->prepare("
        SELECT p.*, u.username, u.full_name, u.avatar, u.jenjang as user_jenjang, u.is_verified,
               (SELECT COUNT(*) FROM likes WHERE post_id = p.id AND user_id = ?) as is_liked,
               (SELECT COUNT(*) FROM bookmarks WHERE post_id = p.id AND user_id = ?) as is_bookmarked,
               (SELECT GROUP_CONCAT(pi.filename SEPARATOR ',') FROM post_images pi WHERE pi.post_id = p.id) as image_filenames
        FROM bookmarks b
        JOIN posts p ON b.post_id = p.id
        JOIN users u ON p.user_id = u.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$current_user['id'], $current_user['id'], $profile['id']]);
    $bookmarked_posts = $stmt->fetchAll();
}

// Function to map image filenames
function mapPostImages(array &$postList) {
    foreach ($postList as &$post) {
        if (!empty($post['image_filenames'])) {
            $files = explode(',', $post['image_filenames']);
            $post['images'] = array_map(fn($f) => ['filename' => $f], $files);
        } else {
            $post['images'] = [];
        }
    }
}
mapPostImages($posts);
mapPostImages($liked_posts);
mapPostImages($bookmarked_posts);

$active_tab = $_GET['tab'] ?? 'posts';
?>

<div class="max-w-7xl mx-auto flex">
    
    <?php require_once __DIR__ . '/includes/sidebar_left.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 min-w-0 pb-20 md:pb-0 border-r border-soft">
        
        <!-- Header -->
        <header class="sticky top-0 bg-primary/95 glass z-30 px-4 py-3 border-b border-soft flex items-center gap-6">
            <a href="<?= BASE_URL ?>/" class="p-2 hover:bg-surface rounded-full transition-colors">
                <i class="ph-bold ph-arrow-left text-xl"></i>
            </a>
            <div>
                <div class="flex items-center gap-1.5">
                    <h1 class="text-xl font-bold"><?= htmlspecialchars($profile['full_name']) ?></h1>
                    <?php if($profile['is_verified']): ?>
                        <i class="ph-fill ph-seal-check verified-icon text-accent"></i>
                    <?php endif; ?>
                </div>
                <span class="text-xs text-muted"><?= formatCount($profile['post_count']) ?> Postingan</span>
            </div>
        </header>

        <!-- Profile Details Banner -->
        <div class="border-b border-soft">
            <!-- Cover / Banner -->
            <?php if($profile['banner']): ?>
                <div class="h-32 md:h-48 w-full bg-cover bg-center" style="background-image: url('<?= bannerUrl($profile['banner'], $profile['username']) ?>')"></div>
            <?php else: ?>
                <div class="h-32 md:h-48 bg-gradient-to-r from-accent to-purple-600 opacity-80 w-full"></div>
            <?php endif; ?>
            
            <div class="px-4 md:px-6 pb-6 relative">
                <!-- Avatar and Action Button -->
                <div class="flex justify-between items-end -mt-12 md:-mt-16 mb-4">
                    <img src="<?= avatarUrl($profile['avatar'], $profile['username']) ?>" class="w-24 h-24 md:w-32 md:h-32 rounded-full border-4 border-primary object-cover bg-surface relative z-10 shadow-soft" alt="Avatar">
                    
                    <?php if($is_me): ?>
                        <button onclick="document.getElementById('edit-profile-modal').style.display='flex'" class="border border-soft hover:bg-surface font-semibold py-1.5 px-4 rounded-full text-sm transition-all shadow-sm">
                            Edit Profil
                        </button>
                    <?php else: ?>
                        <div class="flex gap-2">
                            <!-- Direct Message Button -->
                            <a href="<?= BASE_URL ?>/messages.php?u=<?= $profile['id'] ?>" class="w-9 h-9 border border-soft rounded-full flex items-center justify-center text-muted hover:text-accent hover:bg-surface transition-colors" title="Kirim Pesan">
                                <i class="ph ph-chat-centered-dots text-xl"></i>
                            </a>
                            <button onclick="toggleFollow(this, <?= $profile['id'] ?>)" 
                                    data-following="<?= $is_following ? '1' : '0' ?>"
                                    class="follow-btn <?= $is_following ? 'following' : 'not-following' ?> font-semibold py-1.5 px-6 rounded-full text-sm transition-all">
                                <?= $is_following ? 'Mengikuti' : 'Ikuti' ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Text Detail -->
                <div>
                    <div class="flex items-center gap-1.5">
                        <h2 class="text-xl md:text-2xl font-bold text-primary"><?= htmlspecialchars($profile['full_name']) ?></h2>
                        <?php if($profile['is_verified']): ?>
                            <i class="ph-fill ph-seal-check text-accent text-xl"></i>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted">@<?= htmlspecialchars($profile['username']) ?></p>
                </div>
                
                <!-- Bio -->
                <div class="mt-4 text-sm md:text-base leading-relaxed whitespace-pre-wrap">
                    <?= htmlspecialchars($profile['bio'] ?? 'Halo! Saya menggunakan EduDiskusi.') ?>
                </div>

                <!-- Custom Meta Row -->
                <div class="flex flex-wrap gap-x-4 gap-y-2 mt-4 text-muted text-sm">
                    <?php if($profile['sekolah']): ?>
                        <div class="flex items-center gap-1">
                            <i class="ph ph-buildings"></i>
                            <span><?= htmlspecialchars($profile['sekolah']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="flex items-center gap-1">
                        <i class="ph ph-graduation-cap"></i>
                        <span class="badge <?= jenjangBadgeClass($profile['jenjang']) ?>"><?= $profile['jenjang'] ?></span>
                    </div>
                    <?php if($profile['website']): ?>
                        <div class="flex items-center gap-1">
                            <i class="ph ph-link"></i>
                            <a href="<?= htmlspecialchars($profile['website']) ?>" target="_blank" class="text-accent hover:underline"><?= htmlspecialchars(parse_url($profile['website'], PHP_URL_HOST) ?: $profile['website']) ?></a>
                        </div>
                    <?php endif; ?>
                    <div class="flex items-center gap-1">
                        <i class="ph ph-calendar-blank"></i>
                        <span>Bergabung <?= date('M Y', strtotime($profile['created_at'])) ?></span>
                    </div>
                </div>

                <!-- Gamification Points and Badges -->
                <div class="flex flex-wrap items-center gap-3 mt-4">
                    <div class="bg-accent/10 text-accent font-semibold px-3 py-1 rounded-full text-xs flex items-center gap-1">
                        <i class="ph-fill ph-sparkle"></i>
                        <span><?= number_format($profile['edu_points']) ?> Poin Edukasi</span>
                    </div>
                    <?php foreach($badges as $badge): ?>
                        <div class="bg-surface border border-soft text-primary px-3 py-1 rounded-full text-xs flex items-center gap-1.5" title="<?= htmlspecialchars($badge['description']) ?>">
                            <i class="<?= $badge['icon'] ?> <?= $badge['color'] ?>"></i>
                            <span><?= htmlspecialchars($badge['name']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Stats: Following and Followers -->
                <div class="flex gap-6 mt-4 text-sm">
                    <a href="#" class="hover:underline text-muted"><span class="font-bold text-primary"><?= number_format($profile['following_count']) ?></span> Mengikuti</a>
                    <a href="#" class="hover:underline text-muted"><span class="font-bold text-primary" id="follower-count"><?= number_format($profile['follower_count']) ?></span> Pengikut</a>
                </div>
            </div>
        </div>

        <!-- Feed Tabs Navigation -->
        <div class="flex border-b border-soft bg-surface/50 sticky top-[53px] z-20">
            <a href="?u=<?= $profile['username'] ?>&tab=posts" class="feed-tab <?= $active_tab === 'posts' ? 'active' : '' ?>">
                Diskusi (<?= count($posts) ?>)
            </a>
            <a href="?u=<?= $profile['username'] ?>&tab=likes" class="feed-tab <?= $active_tab === 'likes' ? 'active' : '' ?>">
                Disukai (<?= count($liked_posts) ?>)
            </a>
            <?php if($is_me): ?>
                <a href="?u=<?= $profile['username'] ?>&tab=bookmarks" class="feed-tab <?= $active_tab === 'bookmarks' ? 'active' : '' ?>">
                    Tersimpan (<?= count($bookmarked_posts) ?>)
                </a>
            <?php endif; ?>
        </div>

        <!-- Tab Content Timeline -->
        <div id="posts-container" class="divide-y divide-soft">
            <?php 
            $selected_feed = $posts;
            $empty_message = 'Belum membuat postingan.';
            if ($active_tab === 'likes') {
                $selected_feed = $liked_posts;
                $empty_message = 'Belum menyukai postingan.';
            } elseif ($active_tab === 'bookmarks') {
                $selected_feed = $bookmarked_posts;
                $empty_message = 'Belum menyimpan postingan.';
            }
            ?>

            <?php if(empty($selected_feed)): ?>
                <div class="p-12 text-center text-muted animate-fade-in">
                    <div class="w-16 h-16 bg-surface rounded-full flex items-center justify-center mx-auto mb-3 border border-soft">
                        <i class="ph ph-chat-teardrop-slash text-3xl text-accent"></i>
                    </div>
                    <p class="text-sm font-medium"><?= $empty_message ?></p>
                </div>
            <?php else: ?>
                <?php foreach($selected_feed as $post): ?>
                    <?= renderPostCard($post, BASE_URL) ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
    </main>

    <?php require_once __DIR__ . '/includes/sidebar_right.php'; ?>

</div>

<!-- EDIT PROFILE MODAL (Only if is_me) -->
<?php if($is_me): ?>
<div id="edit-profile-modal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="w-full max-w-lg bg-surface border border-soft rounded-3xl shadow-2xl flex flex-col max-h-[90vh] animate-fade-in overflow-hidden">
        
        <!-- Header Modal -->
        <div class="px-6 py-4 border-b border-soft flex items-center justify-between">
            <h3 class="font-bold text-lg">Edit Profil</h3>
            <button onclick="document.getElementById('edit-profile-modal').style.display='none'" class="p-1.5 hover:bg-primary rounded-full text-muted transition-colors">
                <i class="ph ph-x text-xl"></i>
            </button>
        </div>

        <!-- Body Form -->
        <form id="editProfileForm" class="flex-1 overflow-y-auto p-6 space-y-4" enctype="multipart/form-data">
            
            <!-- Banner Upload -->
            <div>
                <label class="block text-sm font-medium mb-1.5 ml-1">Gambar Banner</label>
                <div class="relative h-24 bg-accent/10 rounded-xl overflow-hidden group">
                    <img id="banner-preview-img" src="<?= bannerUrl($profile['banner'], $profile['username']) ?>" class="w-full h-full object-cover <?= $profile['banner'] ? '' : 'hidden' ?>" alt="">
                    <label class="absolute inset-0 flex items-center justify-center bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer text-white text-sm font-semibold gap-1.5">
                        <i class="ph ph-camera text-xl"></i> Ganti Banner
                        <input type="file" name="banner" accept="image/*" class="hidden" onchange="previewProfileImage(this, 'banner-preview-img')">
                    </label>
                </div>
            </div>

            <!-- Avatar Upload -->
            <div>
                <label class="block text-sm font-medium mb-1.5 ml-1">Foto Profil / Avatar</label>
                <div class="flex items-center gap-4">
                    <div class="relative w-16 h-16 rounded-full overflow-hidden border border-soft bg-surface group">
                        <img id="avatar-preview-img" src="<?= avatarUrl($profile['avatar'], $profile['username']) ?>" class="w-full h-full object-cover" alt="">
                        <label class="absolute inset-0 flex items-center justify-center bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer text-white text-xs">
                            <i class="ph ph-camera"></i>
                            <input type="file" name="avatar" accept="image/*" class="hidden" onchange="previewProfileImage(this, 'avatar-preview-img')">
                        </label>
                    </div>
                    <span class="text-xs text-muted">Format yang didukung: JPG, PNG, WebP (Maks. 5MB)</span>
                </div>
            </div>

            <!-- Full Name -->
            <div>
                <label class="block text-sm font-medium mb-1.5 ml-1">Nama Lengkap</label>
                <input type="text" name="full_name" required value="<?= htmlspecialchars($profile['full_name']) ?>" class="bg-primary border border-soft text-sm rounded-xl focus:ring-accent focus:border-accent block w-full p-3 outline-none transition-all">
            </div>

            <!-- Bio -->
            <div>
                <label class="block text-sm font-medium mb-1.5 ml-1">Bio</label>
                <textarea name="bio" rows="3" class="bg-primary border border-soft text-sm rounded-xl focus:ring-accent focus:border-accent block w-full p-3 outline-none transition-all resize-none" placeholder="Ceritakan tentang diri Anda..."><?= htmlspecialchars($profile['bio'] ?? '') ?></textarea>
            </div>

            <!-- Sekolah -->
            <div>
                <label class="block text-sm font-medium mb-1.5 ml-1">Sekolah / Universitas</label>
                <input type="text" name="sekolah" value="<?= htmlspecialchars($profile['sekolah'] ?? '') ?>" class="bg-primary border border-soft text-sm rounded-xl focus:ring-accent focus:border-accent block w-full p-3 outline-none transition-all" placeholder="E.g., SMA Negeri 1 Jakarta">
            </div>

            <!-- Jenjang -->
            <div>
                <label class="block text-sm font-medium mb-1.5 ml-1">Jenjang Pendidikan</label>
                <select name="jenjang" class="bg-primary border border-soft text-sm rounded-xl focus:ring-accent focus:border-accent block w-full p-3 outline-none transition-all appearance-none cursor-pointer">
                    <option value="SD" <?= $profile['jenjang'] === 'SD' ? 'selected' : '' ?>>SD</option>
                    <option value="SMP" <?= $profile['jenjang'] === 'SMP' ? 'selected' : '' ?>>SMP</option>
                    <option value="SMA" <?= $profile['jenjang'] === 'SMA' ? 'selected' : '' ?>>SMA</option>
                    <option value="Kuliah" <?= $profile['jenjang'] === 'Kuliah' ? 'selected' : '' ?>>Kuliah</option>
                    <option value="Guru" <?= $profile['jenjang'] === 'Guru' ? 'selected' : '' ?>>Guru</option>
                    <option value="Umum" <?= $profile['jenjang'] === 'Umum' ? 'selected' : '' ?>>Umum</option>
                </select>
            </div>

            <!-- Website -->
            <div>
                <label class="block text-sm font-medium mb-1.5 ml-1">Website</label>
                <input type="url" name="website" value="<?= htmlspecialchars($profile['website'] ?? '') ?>" class="bg-primary border border-soft text-sm rounded-xl focus:ring-accent focus:border-accent block w-full p-3 outline-none transition-all" placeholder="https://domain.com">
            </div>

        </form>

        <!-- Footer Modal -->
        <div class="px-6 py-4 border-t border-soft flex items-center justify-end gap-3 bg-surface/50">
            <button onclick="document.getElementById('edit-profile-modal').style.display='none'" type="button" class="border border-soft hover:bg-surface font-semibold py-2 px-5 rounded-xl text-sm transition-all shadow-sm">
                Batal
            </button>
            <button type="submit" form="editProfileForm" id="btnSaveProfile" class="bg-accent hover:bg-accent-hover text-white font-semibold py-2 px-6 rounded-xl text-sm transition-all shadow-soft">
                Simpan
            </button>
        </div>

    </div>
</div>

<script>
function previewProfileImage(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById(previewId);
            preview.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

document.getElementById('editProfileForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSaveProfile');
    const originalText = btn.innerHTML;
    
    btn.innerHTML = '<i class="ph ph-spinner animate-spin mr-1.5"></i> Menyimpan';
    btn.disabled = true;

    try {
        const formData = new FormData(this);
        const response = await fetch('api/profile.php', { method: 'POST', body: formData });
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
        window.showToast('Terjadi kesalahan koneksi', 'error');
        btn.innerHTML = originalText;
        btn.disabled = false;
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
