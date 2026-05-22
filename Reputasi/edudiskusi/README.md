# 🎓 EduDiskusi - Platform Diskusi Pendidikan Modern

EduDiskusi adalah platform diskusi khusus pelajar dan pendidik di Indonesia. Dibangun dengan desain premium dan elegan (menggabungkan konsep Twitter/X, Reddit, dan Notion) untuk kenyamanan belajar.

## Fitur Utama ✨
- **Desain Modern Minimalis:** Clean aesthetic, glassmorphism, dan smooth animations.
- **Interaksi Realtime (AJAX):** Like, Bookmark, dan Komentar tanpa reload halaman.
- **Filter Jenjang:** Fitur sortir diskusi berdasarkan SD, SMP, SMA, Kuliah, Guru, atau Umum.
- **Dark Mode:** Tema gelap elegan terintegrasi otomatis dengan local storage.
- **Sistem Keamanan:** Password Hashing (Bcrypt) dan Session Management.
- **Responsive:** UI menyesuaikan sempurna di Desktop, Tablet, dan Mobile.

## Tech Stack 🛠️
- **Frontend:** HTML5, Tailwind CSS (CDN), JavaScript (ES6+), Phosphor Icons
- **Backend:** PHP Native (PDO)
- **Database:** MySQL

---

## 🚀 Cara Instalasi & Menjalankan Project

### 1. Persiapan
Pastikan Anda sudah menginstall Web Server lokal seperti **XAMPP**, **Laragon**, atau **MAMP**.
Pastikan ekstensi `pdo_mysql` aktif pada PHP Anda.

### 2. Struktur Folder
Pindahkan folder project `edudiskusi` ke dalam root directory web server Anda:
- **XAMPP:** `C:\xampp\htdocs\edudiskusi`
- **Laragon:** `C:\laragon\www\edudiskusi`

### 3. Konfigurasi Database
1. Buka **phpMyAdmin** (biasanya di `http://localhost/phpmyadmin`).
2. Buat database baru dengan nama `edudiskusi`.
3. Pilih tab **Import**, lalu pilih file `database.sql` yang berada di dalam folder project ini.
4. Klik **Go** / **Import** di bagian bawah.
*(Database dummy lengkap dengan user dan postingan akan otomatis terisi).*

### 4. Konfigurasi Koneksi PHP
Buka file `includes/koneksi.php` dan pastikan konfigurasi sesuai dengan environment lokal Anda:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // Sesuaikan dengan user MySQL Anda
define('DB_PASS', '');     // Sesuaikan dengan password MySQL Anda
define('DB_NAME', 'edudiskusi');
define('BASE_URL', 'http://localhost/edudiskusi'); // Sesuaikan jika port/folder berbeda
```

### 5. Jalankan Aplikasi
Buka browser dan akses:
👉 **`http://localhost/edudiskusi`**

---

## 🔑 Akun Dummy (Untuk Testing)
Semua akun menggunakan password yang sama: **`password123`**

| Username | Role / Jenjang |
| :--- | :--- |
| `admin_edu` | Umum (Admin) |
| `rizky_pelajar` | SMA |
| `siti_mahasiswi` | Kuliah |
| `pak_budi_guru` | Guru |
| `andi_smp` | SMP |
| `lisa_sd` | SD |

Silakan login menggunakan salah satu email/username di atas, atau register akun baru.

---
*Dibuat untuk memenuhi kebutuhan edukasi modern di Indonesia.*
