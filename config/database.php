<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Jakarta');

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_karyawan');
define('BASE_URL', '/karyawan-wa');

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;padding:20px;background:#fef2f2;color:#991b1b;border:1px solid #f87171;border-radius:8px;margin:20px;'>
            <h3 style='margin-top:0;'>Koneksi Database Gagal</h3>
            <p>Pastikan MySQL di XAMPP aktif dan database <strong>db_karyawan</strong> sudah di-import dari file <code>database.sql</code>.</p>
            <small>Detail: " . htmlspecialchars($e->getMessage()) . "</small>
         </div>");
}

function e($val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    header("Location: " . BASE_URL . $path);
    exit;
}

function setFlash(string $type, string $message, ?string $waStatus = null): void {
    $_SESSION['flash'] = [
        'type'      => $type,
        'message'   => $message,
        'wa_status' => $waStatus
    ];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function isAdmin(): bool {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

function isKaryawan(): bool {
    return isLoggedIn() && $_SESSION['role'] === 'karyawan';
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        setFlash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('/auth/login.php');
    }
}

function requireAdmin(): void {
    if (!isAdmin()) {
        setFlash('danger', 'Akses ditolak! Halaman ini hanya dapat diakses oleh Administrator.');
        redirect(isKaryawan() ? '/absensi/index.php' : '/auth/login.php');
    }
}

function requireKaryawan(): void {
    if (!isKaryawan()) {
        setFlash('warning', 'Halaman absensi mandiri khusus untuk akun Karyawan.');
        redirect(isAdmin() ? '/admin/index.php' : '/auth/login.php');
    }
}
