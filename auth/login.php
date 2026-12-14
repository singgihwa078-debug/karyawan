<?php
require_once __DIR__ . '/../config/database.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? '/admin/index.php' : '/absensi/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $identitas = trim($_POST['identitas'] ?? '');
        $password  = $_POST['password'] ?? '';

        if ($identitas === '' || $password === '') {
            $error = 'Email/Username dan password wajib diisi.';
        } else {
            // Cek terlebih dahulu di tabel admins (berdasarkan username)
            $stmtAdmin = $pdo->prepare("SELECT id, username, nama, password FROM admins WHERE username = ? LIMIT 1");
            $stmtAdmin->execute([$identitas]);
            $admin = $stmtAdmin->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']   = (int)$admin['id'];
                $_SESSION['user_nama'] = $admin['nama'];
                $_SESSION['role']      = 'admin';

                setFlash('success', 'Selamat datang, ' . $admin['nama'] . '!');
                redirect('/admin/index.php');
            }

            // Cek di tabel karyawan (berdasarkan email atau NIK)
            $stmtKar = $pdo->prepare("SELECT id, nik, nama, jabatan, no_hp, email, password FROM karyawan WHERE email = ? OR nik = ? LIMIT 1");
            $stmtKar->execute([$identitas, $identitas]);
            $karyawan = $stmtKar->fetch();

            if ($karyawan && password_verify($password, $karyawan['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']      = (int)$karyawan['id'];
                $_SESSION['user_nik']     = $karyawan['nik'];
                $_SESSION['user_nama']    = $karyawan['nama'];
                $_SESSION['user_jabatan'] = $karyawan['jabatan'];
                $_SESSION['user_no_hp']   = $karyawan['no_hp'];
                $_SESSION['role']         = 'karyawan';

                setFlash('success', 'Login berhasil! Selamat bertugas, ' . $karyawan['nama'] . '.');
                redirect('/absensi/index.php');
            }

            $error = 'Email/NIK/Username atau password yang Anda masukkan salah.';
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Sistem | HRIS Fonnte</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center min-vh-100" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-4">
            <div class="card-modern p-4 p-md-5 shadow-lg">
                <div class="text-center mb-4">
                    <div class="bg-primary text-white rounded-4 d-inline-flex align-items-center justify-content-center mb-2" style="width:52px;height:52px;">
                        <i class="bi bi-shield-lock-fill fs-4"></i>
                    </div>
                    <h4 class="fw-bold mb-1">Login Sistem</h4>
                    <p class="text-muted small mb-0">Masuk sebagai Karyawan atau Administrator</p>
                </div>

                <?php if ($flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?> small">
                        <div><?= e($flash['message']) ?></div>
                        <?php if (!empty($flash['wa_status'])): ?>
                            <div class="mt-2 pt-2 border-top font-monospace" style="font-size:0.75rem;">
                                <i class="bi bi-whatsapp me-1"></i><?= e($flash['wa_status']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger small"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email / NIK Karyawan atau Username Admin</label>
                        <input type="text" name="identitas" class="form-control" placeholder="Masukkan email, NIK, atau username" value="<?= e($_POST['identitas'] ?? '') ?>" required autofocus>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">Masuk</button>
                </form>

                <div class="text-center mt-4 small text-muted">
                    Karyawan baru? <a href="<?= BASE_URL ?>/auth/register.php" class="fw-semibold text-decoration-none">Registrasi di sini</a>
                </div>
                <div class="mt-3 pt-3 border-top small text-muted">
                    <div><strong>Admin:</strong> <code>admin</code> / <code>password</code></div>
                    <div><strong>Karyawan:</strong> <code>ahmad.fauzi@perusahaan.co.id</code> / <code>password</code></div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
