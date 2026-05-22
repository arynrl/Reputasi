<?php
/**
 * EduDiskusi - Profile Update API
 */
define('JSON_MODE', true);
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    jsonResponse(false, 'Harap login terlebih dahulu');
}

$user_id = $_SESSION['user']['id'];

try {
    $fullName = trim($_POST['full_name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $website = trim($_POST['website'] ?? '');
    $sekolah = trim($_POST['sekolah'] ?? '');
    $jenjang = $_POST['jenjang'] ?? 'Umum';

    if (empty($fullName)) {
        jsonResponse(false, 'Nama lengkap tidak boleh kosong');
    }

    // Get current user details for file cleaning if replaced
    $stmt = $pdo->prepare("SELECT avatar, banner FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $currentUser = $stmt->fetch();

    $avatarFilename = $currentUser['avatar'];
    $bannerFilename = $currentUser['banner'];

    // Handle Avatar Upload
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
        $uploadedAvatar = uploadFile($_FILES['avatar'], AVATAR_DIR, 'avatar_' . $user_id . '_');
        if ($uploadedAvatar) {
            // Delete old avatar file if exists
            if ($currentUser['avatar'] && file_exists(AVATAR_DIR . $currentUser['avatar'])) {
                @unlink(AVATAR_DIR . $currentUser['avatar']);
            }
            $avatarFilename = $uploadedAvatar;
        } else {
            jsonResponse(false, 'Gagal mengunggah avatar. Format harus JPG/PNG/WebP dan maksimal 5MB.');
        }
    }

    // Handle Banner Upload
    if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
        $uploadedBanner = uploadFile($_FILES['banner'], BANNER_DIR, 'banner_' . $user_id . '_');
        if ($uploadedBanner) {
            // Delete old banner file if exists
            if ($currentUser['banner'] && file_exists(BANNER_DIR . $currentUser['banner'])) {
                @unlink(BANNER_DIR . $currentUser['banner']);
            }
            $bannerFilename = $uploadedBanner;
        } else {
            jsonResponse(false, 'Gagal mengunggah banner. Format harus JPG/PNG/WebP dan maksimal 5MB.');
        }
    }

    // Update Profile
    $stmt = $pdo->prepare("
        UPDATE users 
        SET full_name = ?, bio = ?, website = ?, sekolah = ?, jenjang = ?, avatar = ?, banner = ?
        WHERE id = ?
    ");
    $stmt->execute([$fullName, $bio, $website, $sekolah, $jenjang, $avatarFilename, $bannerFilename, $user_id]);

    jsonResponse(true, 'Profil berhasil diperbarui');

} catch (PDOException $e) {
    jsonResponse(false, 'Database error: ' . $e->getMessage());
} catch (Exception $e) {
    jsonResponse(false, 'Error: ' . $e->getMessage());
}
