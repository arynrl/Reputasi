-- ============================================
-- EduDiskusi - Complete Database Schema v2.0
-- Platform Diskusi Pendidikan Modern
-- ============================================

CREATE DATABASE IF NOT EXISTS edudiskusi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edudiskusi;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================
-- TABLE: users
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    bio TEXT DEFAULT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    banner VARCHAR(255) DEFAULT NULL,
    website VARCHAR(255) DEFAULT NULL,
    sekolah VARCHAR(200) DEFAULT NULL,
    jenjang ENUM('SD','SMP','SMA','Kuliah','Guru','Umum') DEFAULT 'Umum',
    role ENUM('user','moderator','admin') DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    is_verified TINYINT(1) DEFAULT 0,
    follower_count INT UNSIGNED DEFAULT 0,
    following_count INT UNSIGNED DEFAULT 0,
    post_count INT UNSIGNED DEFAULT 0,
    edu_points INT UNSIGNED DEFAULT 0,
    remember_token VARCHAR(100) DEFAULT NULL,
    last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABLE: posts
-- ============================================
CREATE TABLE IF NOT EXISTS posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    parent_id INT UNSIGNED DEFAULT NULL,
    repost_id INT UNSIGNED DEFAULT NULL,
    content TEXT NOT NULL,
    kategori ENUM('SD','SMP','SMA','Kuliah','Guru','Umum','Matematika','Fisika','Kimia','Biologi','Bahasa Inggris','Informatika','Sejarah') DEFAULT 'Umum',
    mata_pelajaran VARCHAR(100) DEFAULT NULL,
    type ENUM('post','question','share','note') DEFAULT 'post',
    like_count INT UNSIGNED DEFAULT 0,
    comment_count INT UNSIGNED DEFAULT 0,
    bookmark_count INT UNSIGNED DEFAULT 0,
    repost_count INT UNSIGNED DEFAULT 0,
    view_count INT UNSIGNED DEFAULT 0,
    is_pinned TINYINT(1) DEFAULT 0,
    is_deleted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (repost_id) REFERENCES posts(id) ON DELETE SET NULL,
    INDEX idx_kategori (kategori),
    INDEX idx_created_at (created_at),
    INDEX idx_user_id (user_id),
    INDEX idx_like_count (like_count),
    FULLTEXT INDEX ft_content (content)
) ENGINE=InnoDB;

-- ============================================
-- TABLE: post_images
-- ============================================
CREATE TABLE IF NOT EXISTS post_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) DEFAULT NULL,
    file_size INT UNSIGNED DEFAULT 0,
    sort_order TINYINT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    INDEX idx_post_id (post_id)
) ENGINE=InnoDB;

-- ============================================
-- TABLE: comments
-- ============================================
CREATE TABLE IF NOT EXISTS comments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    parent_id INT UNSIGNED DEFAULT NULL,
    content TEXT NOT NULL,
    like_count INT UNSIGNED DEFAULT 0,
    is_deleted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE SET NULL,
    INDEX idx_post_id (post_id)
) ENGINE=InnoDB;

-- ============================================
-- TABLE: likes
-- ============================================
CREATE TABLE IF NOT EXISTS likes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_like (post_id, user_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- TABLE: comment_likes
-- ============================================
CREATE TABLE IF NOT EXISTS comment_likes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comment_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_comment_like (comment_id, user_id),
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- TABLE: bookmarks
-- ============================================
CREATE TABLE IF NOT EXISTS bookmarks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_bookmark (post_id, user_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- TABLE: follows
-- ============================================
CREATE TABLE IF NOT EXISTS follows (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    follower_id INT UNSIGNED NOT NULL,
    following_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_follow (follower_id, following_id),
    FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- TABLE: notifications
-- ============================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    from_user_id INT UNSIGNED DEFAULT NULL,
    type ENUM('like','comment','follow','mention','repost','reply','badge','system') NOT NULL,
    message TEXT NOT NULL,
    post_id INT UNSIGNED DEFAULT NULL,
    comment_id INT UNSIGNED DEFAULT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

-- ============================================
-- TABLE: messages
-- ============================================
CREATE TABLE IF NOT EXISTS messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id INT UNSIGNED NOT NULL,
    receiver_id INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_sender (sender_id),
    INDEX idx_receiver (receiver_id),
    INDEX idx_conversation (sender_id, receiver_id)
) ENGINE=InnoDB;

-- ============================================
-- TABLE: hashtags
-- ============================================
CREATE TABLE IF NOT EXISTS hashtags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    post_count INT UNSIGNED DEFAULT 0,
    trending_score FLOAT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_trending (trending_score)
) ENGINE=InnoDB;

-- ============================================
-- TABLE: post_hashtags
-- ============================================
CREATE TABLE IF NOT EXISTS post_hashtags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    hashtag_id INT UNSIGNED NOT NULL,
    UNIQUE KEY unique_post_hashtag (post_id, hashtag_id),
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (hashtag_id) REFERENCES hashtags(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- TABLE: badges
-- ============================================
CREATE TABLE IF NOT EXISTS badges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(100) DEFAULT 'ph-medal',
    color VARCHAR(50) DEFAULT 'text-yellow-500',
    requirement_type ENUM('post_count','like_count','follower_count','edu_points','manual') DEFAULT 'manual',
    requirement_value INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABLE: user_badges
-- ============================================
CREATE TABLE IF NOT EXISTS user_badges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    badge_id INT UNSIGNED NOT NULL,
    awarded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_badge (user_id, badge_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- TABLE: password_resets
-- ============================================
CREATE TABLE IF NOT EXISTS password_resets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL,
    token VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP DEFAULT (CURRENT_TIMESTAMP + INTERVAL 1 HOUR),
    used TINYINT(1) DEFAULT 0,
    INDEX idx_token (token),
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- ============================================
-- TABLE: reports
-- ============================================
CREATE TABLE IF NOT EXISTS reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT UNSIGNED NOT NULL,
    post_id INT UNSIGNED DEFAULT NULL,
    comment_id INT UNSIGNED DEFAULT NULL,
    reported_user_id INT UNSIGNED DEFAULT NULL,
    reason ENUM('spam','inappropriate','harassment','misinformation','other') NOT NULL,
    description TEXT DEFAULT NULL,
    status ENUM('pending','reviewed','resolved','dismissed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================
-- DUMMY DATA - Badges
-- ============================================
INSERT INTO badges (name, description, icon, color, requirement_type, requirement_value) VALUES
('Pendatang Baru', 'Bergabung dengan EduDiskusi', 'ph-star', 'text-green-500', 'manual', 0),
('Pelajar Aktif', 'Membuat 10 postingan', 'ph-book-open', 'text-blue-500', 'post_count', 10),
('Kontributor', 'Mendapatkan 50 likes', 'ph-heart', 'text-red-500', 'like_count', 50),
('Influencer Edu', 'Memiliki 100 followers', 'ph-users', 'text-purple-500', 'follower_count', 100),
('Guru Teladan', 'Mendapatkan 500 poin edukasi', 'ph-graduation-cap', 'text-yellow-500', 'edu_points', 500),
('Olimpiade', 'Badge khusus pemenang olimpiade', 'ph-trophy', 'text-orange-500', 'manual', 0);

-- ============================================
-- DUMMY DATA - Users (password: password123)
-- ============================================
INSERT INTO users (username, email, password, full_name, bio, jenjang, role, is_verified, follower_count, following_count, post_count, edu_points) VALUES
('rizky_pelajar', 'rizky@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Rizky Pratama', 'Siswa SMA yang gemar matematika dan sains. Suka diskusi soal-soal olimpiade. 📐', 'SMA', 'user', 0, 45, 12, 8, 320),
('siti_mahasiswi', 'siti@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Siti Nurhaliza', 'Mahasiswi Pendidikan Matematika UPI. Berbagi tips belajar efektif. ✏️', 'Kuliah', 'user', 1, 89, 23, 15, 560),
('pak_budi_guru', 'budi@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Budi Santoso', 'Guru Fisika SMA Negeri 1 Jakarta. 15 tahun mengajar. Semangat berbagi ilmu! 🔬', 'Guru', 'moderator', 1, 234, 45, 25, 1200),
('andi_smp', 'andi@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Andi Wijaya', 'Pelajar SMP kelas 8. Suka IPA dan programming. Belajar setiap hari! 💻', 'SMP', 'user', 0, 12, 34, 6, 150),
('dewi_kuliah', 'dewi@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Dewi Rahayu', 'Mahasiswi Teknik Informatika angkatan 2023. Data science enthusiast. 📊', 'Kuliah', 'user', 0, 67, 28, 12, 430),
('farhan_sma', 'farhan@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Farhan Maulana', 'Siswa SMA kelas 12. Persiapan SNBT 2024. Fokus SAINTEK. 🎯', 'SMA', 'user', 0, 23, 56, 9, 280),
('lisa_sd', 'lisa@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lisa Amelia', 'Pelajar SD kelas 6. Suka belajar sambil bermain. 🌈', 'SD', 'user', 0, 8, 15, 3, 80),
('admin_edu', 'admin@edudiskusi.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Tim EduDiskusi', 'Platform diskusi pendidikan untuk semua jenjang. Mari belajar bersama! 🎓', 'Umum', 'admin', 1, 1500, 0, 5, 9999);

-- ============================================
-- DUMMY DATA - Posts
-- ============================================
INSERT INTO posts (user_id, content, kategori, mata_pelajaran, type, like_count, comment_count, bookmark_count) VALUES
(8, 'Selamat datang di EduDiskusi! 🎓 Platform diskusi pendidikan untuk semua jenjang — dari SD hingga Kuliah. Mari saling berbagi ilmu, bertanya, dan berkembang bersama. #EduDiskusi #BelajarBersama', 'Umum', NULL, 'post', 24, 8, 12),
(3, 'Tips belajar Fisika yang efektif untuk anak SMA:\n\n1️⃣ Pahami konsep dulu, baru hafalkan rumus\n2️⃣ Kerjakan soal latihan setiap hari minimal 5 soal\n3️⃣ Buat mind map untuk setiap bab\n4️⃣ Diskusikan dengan teman jika ada yang tidak mengerti\n5️⃣ Nonton video eksperimen di YouTube\n\nFisika itu menyenangkan! 🔬⚡ #Fisika #TipsBelajar #SMA', 'SMA', 'Fisika', 'post', 47, 15, 23),
(2, 'Ada yang tau cara paling efektif belajar Kalkulus untuk mahasiswa baru? Saya agak kesulitan di bagian integral tak tentu. Ada rekomendasi resource belajar online? 📚 #Matematika #Kalkulus #Kuliah', 'Kuliah', 'Matematika', 'question', 18, 22, 9),
(1, 'Baru saja selesai mengerjakan soal olimpiade matematika tingkat provinsi! 🏆 Alhamdulillah bisa masuk 10 besar. Terima kasih untuk semua yang sudah memberikan tips! #Olimpiade #Matematika #SMA', 'SMA', 'Matematika', 'post', 63, 19, 31),
(4, 'Ada yang bisa jelaskan cara kerja fotosintesis dengan bahasa yang mudah dipahami? Guruku tadi menjelaskan tapi saya masih bingung bagian reaksi terangnya. 🌿☀️ #Biologi #SMP', 'SMP', 'Biologi', 'question', 12, 16, 5),
(5, 'Sharing pengalaman magang di perusahaan tech! 💻\n\nHari pertama langsung dikasih task real project — bikin API endpoint untuk sistem rekomendasi. Panik sih awalnya, tapi Alhamdulillah bisa diselesaikan.\n\nLesson learned: Belajar dari dokumentasi resmi itu penting banget!\n\n#Informatika #Kuliah #Magang', 'Kuliah', 'Informatika', 'post', 89, 34, 56),
(6, 'SNBT 2024 sebentar lagi! 😰 Ada yang mau sharing strategi belajar TPS dan TPA? Saya masih lemah di bagian penalaran matematis. #SNBT #SMA #TipsBelajar', 'SMA', 'Matematika', 'question', 41, 28, 19),
(3, 'Eksperimen sederhana yang bisa dilakukan di rumah untuk memahami konsep Listrik:\n\n⚡ Bahan: Lampu LED, baterai 9V, kabel, resistor\n\nCoba buat rangkaian seri dan paralel, bandingkan kecerahan lampunya!\n\n#Fisika #Eksperimen #SMA', 'SMA', 'Fisika', 'post', 35, 11, 18),
(2, 'Rekomendasi aplikasi belajar terbaik:\n\n📱 Khan Academy — matematika & sains\n📱 Duolingo — bahasa asing\n📱 Anki — flashcard untuk hafalan\n📱 Photomath — bantu cek jawaban matematika\n📱 Quizlet — belajar bareng teman\n\nSemuanya gratis! #TipsBelajar #Aplikasi', 'Kuliah', NULL, 'share', 72, 20, 44),
(4, 'Untuk teman-teman SMP yang mau masuk SMA favorit:\n\nKelas 7-8: Fokus bangun fondasi yang kuat\nKelas 9: Mulai fokus ke mata pelajaran ujian masuk\n\nJangan lupa istirahat cukup! 💪 #SMP #TipsBelajar', 'SMP', NULL, 'post', 28, 13, 16),
(7, 'Hai semuanya! Saya Lisa, kelas 6 SD. Tadi belajar tentang pecahan dan masih bingung cara mengurangi pecahan yang beda penyebut. Bisa tolong jelaskan? 🙏😊 #Matematika #SD', 'SD', 'Matematika', 'question', 9, 11, 3),
(1, 'Bahas soal ini dong:\n\nDiketahui fungsi f(x) = 2x² - 3x + 1. Tentukan nilai minimum fungsi tersebut!\n\nSaya sudah coba pakai rumus D = b² - 4ac tapi kayaknya bukan itu jalannya. Ada yang bisa bantu? 🤔📐 #Matematika #SMA', 'SMA', 'Matematika', 'question', 22, 17, 8);

-- ============================================
-- DUMMY DATA - Hashtags
-- ============================================
INSERT INTO hashtags (name, post_count, trending_score) VALUES
('TipsBelajar', 4, 95.5),
('Matematika', 5, 88.0),
('Fisika', 3, 76.2),
('SMA', 5, 70.8),
('Kuliah', 4, 65.3),
('Biologi', 1, 55.0),
('Informatika', 1, 50.0),
('Olimpiade', 1, 45.0),
('SNBT', 1, 42.0),
('BelajarBersama', 1, 40.0),
('SMP', 2, 38.5),
('EduDiskusi', 1, 35.0),
('Kalkulus', 1, 30.0),
('SD', 1, 25.0),
('Magang', 1, 20.0);

-- ============================================
-- DUMMY DATA - Comments
-- ============================================
INSERT INTO comments (post_id, user_id, parent_id, content) VALUES
(1, 1, NULL, 'Keren banget platformnya! Akhirnya ada tempat diskusi khusus pelajar Indonesia 🙌'),
(1, 2, NULL, 'Siap! Mau aktif diskusi di sini. Platform ini sangat dibutuhkan oleh pelajar Indonesia.'),
(1, 4, NULL, 'Wah seru banget! Bisa tanya-tanya soal pelajaran di sini ya?'),
(2, 1, NULL, 'Makasih tipsnya Pak Budi! Saya coba mind map tapi masih bingung caranya. Ada contohnya?'),
(2, 3, 4, 'Tentu! Bayangkan bab di tengah, lalu buat cabang untuk setiap sub-topik. Misalnya bab Listrik: cabang untuk Hukum Ohm, Rangkaian, Daya, dll.'),
(2, 5, NULL, 'Tambahan: belajar dengan mengajarkan orang lain juga sangat efektif!'),
(3, 5, NULL, 'Coba nonton 3Blue1Brown di YouTube untuk Kalkulus! Visualisasinya luar biasa.'),
(3, 1, NULL, 'Khan Academy juga bagus banget buat Kalkulus! Penjelasannya step by step.'),
(3, 2, 7, 'Wah makasih banget rekomendasinya! Langsung coba nonton tadi, memang bagus banget 😊'),
(5, 3, NULL, 'Fotosintesis terdiri dari 2 reaksi: reaksi terang (di tilakoid, butuh cahaya) dan reaksi gelap/Calvin cycle (di stroma). Reaksi terangnya kayak "ngisi baterai" dulu!'),
(5, 2, NULL, 'Analogi mudahnya: fotosintesis itu kayak pabrik. Reaksi terang = nyalain mesin. Reaksi gelap = bagian produksinya.'),
(5, 4, 11, 'Ooh jadi mengerti! Makasih kak! 🙏'),
(11, 3, NULL, 'Halo Lisa! Cara mengurangi pecahan beda penyebut: cari KPK dari penyebutnya dulu. Contoh: 1/3 - 1/4, KPK = 12. Jadi: 4/12 - 3/12 = 1/12 😊'),
(11, 2, NULL, 'Semangat belajar Lisa! Kalau masih bingung boleh tanya lagi ya 🌟'),
(12, 2, NULL, 'Nilai minimum fungsi kuadrat f(x) = ax² + bx + c dicari dengan x = -b/2a. Untuk f(x) = 2x² - 3x + 1: x_min = 3/4, f(3/4) = -1/8 📐'),
(12, 1, 15, 'Wah iya bener! Saya tadi salah pakai rumus discriminant. Makasih kak Siti! 😄');

-- ============================================
-- DUMMY DATA - Likes
-- ============================================
INSERT INTO likes (post_id, user_id) VALUES
(1, 1), (1, 2), (1, 4), (1, 5), (1, 6),
(2, 1), (2, 2), (2, 4), (2, 5), (2, 6), (2, 7),
(3, 1), (3, 3), (3, 5),
(4, 2), (4, 3), (4, 5), (4, 6), (4, 7), (4, 8),
(5, 1), (5, 2), (5, 3),
(6, 1), (6, 2), (6, 3), (6, 4), (6, 7), (6, 8),
(9, 1), (9, 2), (9, 3), (9, 4), (9, 5), (9, 6), (9, 7), (9, 8);

-- ============================================
-- DUMMY DATA - Bookmarks
-- ============================================
INSERT INTO bookmarks (post_id, user_id) VALUES
(2, 1), (2, 4), (2, 5), (2, 6),
(5, 1), (5, 2), (5, 3),
(9, 1), (9, 2), (9, 4), (9, 6),
(6, 5), (6, 7);

-- ============================================
-- DUMMY DATA - Follows
-- ============================================
INSERT INTO follows (follower_id, following_id) VALUES
(1, 2), (1, 3), (1, 5),
(2, 1), (2, 3), (2, 8),
(4, 1), (4, 2), (4, 3),
(5, 1), (5, 2), (5, 3), (5, 8),
(6, 1), (6, 2), (6, 3),
(7, 2), (7, 3);

-- ============================================
-- DUMMY DATA - User Badges
-- ============================================
INSERT INTO user_badges (user_id, badge_id) VALUES
(1, 1), (1, 2),
(2, 1), (2, 2), (2, 3),
(3, 1), (3, 2), (3, 3), (3, 4), (3, 5),
(4, 1),
(5, 1), (5, 2),
(6, 1),
(7, 1),
(8, 1), (8, 5);

-- ============================================
-- DUMMY DATA - Notifications
-- ============================================
INSERT INTO notifications (user_id, from_user_id, type, message, post_id, is_read) VALUES
(1, 2, 'like', 'Siti Nurhaliza menyukai postinganmu', 4, 0),
(1, 3, 'comment', 'Budi Santoso mengomentari postinganmu', 2, 0),
(1, 5, 'follow', 'Dewi Rahayu mulai mengikutimu', NULL, 1),
(3, 1, 'like', 'Rizky Pratama menyukai postinganmu', 2, 0),
(2, 1, 'comment', 'Rizky Pratama membalas komentarmu', 3, 1);

-- ============================================
-- DUMMY DATA - Post Hashtags (linking)
-- ============================================
INSERT INTO post_hashtags (post_id, hashtag_id) VALUES
(1, 12), (1, 10),
(2, 3), (2, 1), (2, 4),
(3, 2), (3, 13), (3, 5),
(4, 8), (4, 2), (4, 4),
(5, 6), (5, 7),
(6, 5), (6, 7),
(7, 9), (7, 4), (7, 1),
(8, 3), (8, 4),
(9, 1),
(10, 12), (10, 1),
(11, 2), (11, 14),
(12, 2), (12, 4);
