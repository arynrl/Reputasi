<?php
/**
 * EduDiskusi - Koneksi Database
 */

// Memastikan aplikasi hanya bisa dijalankan lewat server PHP di terminal (cli-server)
if (php_sapi_name() !== 'cli-server' && php_sapi_name() !== 'cli') {
    http_response_code(403);
    die('<div style="font-family:\'Plus Jakarta Sans\',sans-serif;padding:40px;text-align:center;background:#0d1117;color:#e6edf3;min-height:100vh;display:flex;flex-direction:column;justify-content:center;align-items:center">
        <div style="background:#1e293b;padding:30px;border-radius:16px;border:1px solid #334155;max-width:500px;box-shadow:0 10px 25px -5px rgba(0,0,0,0.3)">
            <div style="font-size:50px;margin-bottom:15px">⚠️</div>
            <h1 style="color:#f87171;font-size:1.5rem;margin-top:0;margin-bottom:10px;font-weight:700">Server Terminal Belum Aktif</h1>
            <p style="font-size:0.95rem;color:#94a3b8;line-height:1.6;margin-bottom:20px">Aplikasi EduDiskusi hanya diperbolehkan berjalan melalui web server internal PHP di terminal Anda agar tidak berjalan terus-menerus di latar belakang.</p>
            <p style="font-size:0.9rem;color:#e2e8f0;font-weight:600;margin-bottom:8px">Silakan jalankan perintah ini di terminal Anda:</p>
            <div style="background:#0f172a;padding:12px 15px;border-radius:8px;font-family:monospace;font-size:1rem;color:#38bdf8;border:1px solid #1e293b;user-select:all;margin-bottom:20px">
                php -S localhost:8000
            </div>
            <p style="font-size:0.85rem;color:#64748b;margin:0">Setelah itu, buka <a href="http://localhost:8000" style="color:#38bdf8;text-decoration:underline">http://localhost:8000</a> di browser Anda.</p>
        </div>
    </div>');
}

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'edudiskusi');

// Deteksi Base URL dinamis
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '');
$base = '';

if (strpos($scriptDir, 'edudiskusi') !== false) {
    $tempBase = rtrim(preg_replace('#/+#', '/', str_replace('\\', '/', $scriptDir)), '/');
    $pos = strpos($tempBase, '/edudiskusi');
    if ($pos !== false) {
        $base = substr($tempBase, 0, $pos + strlen('/edudiskusi'));
    }
}

define('BASE_URL', $protocol . $host . $base);

// Upload directories
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('AVATAR_DIR', __DIR__ . '/uploads/avatars/');
define('BANNER_DIR', __DIR__ . '/uploads/banners/');
define('POST_IMG_DIR', __DIR__ . '/uploads/posts/');

// Create upload dirs if not exist
foreach ([UPLOAD_DIR, AVATAR_DIR, BANNER_DIR, POST_IMG_DIR] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

$pdo = null;

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    if (defined('JSON_MODE') && JSON_MODE) {
        header('Content-Type: application/json');
        die(json_encode(['success' => false, 'message' => 'Koneksi database gagal']));
    }
    die('<div style="font-family:sans-serif;padding:40px;text-align:center;background:#0d1117;color:#e6edf3;min-height:100vh">
        <h1 style="color:#ef4444">⚠️ Koneksi Database Gagal</h1>
        <p>Pastikan MySQL berjalan dan database <strong>edudiskusi</strong> sudah dibuat.</p>
        <code style="background:#161b22;padding:10px 20px;border-radius:8px;display:block;margin:20px auto;max-width:500px">' . htmlspecialchars($e->getMessage()) . '</code>
        <p>Import file <strong>database.sql</strong> ke phpMyAdmin.</p></div>');
}
