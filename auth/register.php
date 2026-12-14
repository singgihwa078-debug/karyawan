<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/fonnte.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? '/admin/index.php' : '/absensi/index.php');
}

$errors = [];
$old = ['nik' => '', 'nama' => '', 'jabatan' => '', 'no_hp' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $nik     = trim($_POST['nik'] ?? '');
        $nama    = trim($_POST['nama'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $no_hp   = trim($_POST['no_hp'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $pass    = $_POST['password'] ?? '';
        $pass2   = $_POST['confirm_password'] ?? '';

        $old = compact('nik', 'nama', 'jabatan', 'no_hp', 'email');

        // Validasi semua input wajib diisi
        if ($nik === '' || $nama === '' || $jabatan === '' || $no_hp === '' || $email === '' || $pass === '' || $pass2 === '') {
            $errors[] = 'Semua kolom formulir wajib diisi.';
        }
        if ($no_hp !== '' && !preg_match('/^[0-9+]{9,16}$/', $no_hp)) {
            $errors[] = 'Nomor WhatsApp harus berupa 9-16 digit angka (contoh: 081234567890 atau 6281234567890).';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format alamat email tidak valid.';
        }
        if ($pass !== '' && strlen($pass) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }
        if ($pass !== $pass2) {
            $errors[] = 'Konfirmasi password tidak sesuai.';
        }

        // Validasi NIK dan Email agar tidak duplikat
        if (empty($errors)) {
            $stmtNik = $pdo->prepare("SELECT id FROM karyawan WHERE nik = ? LIMIT 1");
            $stmtNik->execute([$nik]);
            if ($stmtNik->fetch()) {
                $errors[] = "NIK '{$nik}' sudah terdaftar dalam sistem.";
            }

            $stmtEmail = $pdo->prepare("SELECT id FROM karyawan WHERE email = ? LIMIT 1");
            $stmtEmail->execute([$email]);
            if ($stmtEmail->fetch()) {
                $errors[] = "Email '{$email}' sudah digunakan oleh akun lain.";
            }
        }

        if (empty($errors)) {
            $hashedPassword = password_hash($pass, PASSWORD_DEFAULT);
            $noHpFormatted  = formatNomorWa($no_hp);

            $stmtIns = $pdo->prepare("INSERT INTO karyawan (nik, nama, jabatan, no_hp, email, password) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtIns->execute([$nik, $nama, $jabatan, $noHpFormatted, $email, $hashedPassword]);

            // Kirim WhatsApp kepada Karyawan
            $pesanKaryawan = "*REGISTRASI KARYAWAN BERHASIL*

"
                           . "Halo *{$nama}*,
"
                           . "Akun Anda telah berhasil terdaftar pada Sistem Absensi Karyawan.

"
                           . "• NIK: {$nik}
"
                           . "• Nama: {$nama}
"
                           . "• Jabatan: {$jabatan}
"
                           . "• Email: {$email}

"
                           . "Silakan login menggunakan email dan password Anda.";
            $resWaKaryawan = kirimWhatsApp($noHpFormatted, $pesanKaryawan);

            // Kirim WhatsApp kepada Admin
            $pesanAdmin = "*NOTIFIKASI REGISTRASI KARYAWAN BARU*

"
                        . "Terdapat pendaftaran karyawan baru:
"
                        . "• Nama: {$nama}
"
                        . "• NIK: {$nik}
"
                        . "• Jabatan: {$jabatan}
"
                        . "• No. WA: {$noHpFormatted}
"
                        . "• Waktu: " . date('d-m-Y H:i:s') . " WIB";
            $adminWa = defined('ADMIN_WHATSAPP') ? ADMIN_WHATSAPP : '';
            $resWaAdmin = kirimWhatsApp($adminWa, $pesanAdmin);

            $statusWaGabungan = formatRingkasanWa($resWaKaryawan, 'Karyawan') . ' | ' . formatRingkasanWa($resWaAdmin, 'Admin');

            setFlash('success', 'Registrasi berhasil! Silakan login menggunakan email dan password Anda.', $statusWaGabungan);
            redirect('/auth/login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Karyawan | HRIS Fonnte</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="py-5" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); min-height: 100vh;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card-modern p-4 p-md-5 shadow-lg">
                <div class="text-center mb-4">
                    <div class="bg-primary text-white rounded-4 d-inline-flex align-items-center justify-content-center mb-2" style="width:52px;height:52px;">
                        <i class="bi bi-person-plus-fill fs-4"></i>
                    </div>
                    <h4 class="fw-bold mb-1">Registrasi Akun Karyawan</h4>
                    <p class="text-muted small mb-0">Lengkapi data diri Anda untuk mendapatkan notifikasi WhatsApp otomatis.</p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">NIK <span class="text-danger">*</span></label>
                            <input type="text" name="nik" class="form-control" placeholder="Contoh: EMP-2026007" value="<?= e($old['nik']) ?>" required>
                            <div class="invalid-feedback">NIK wajib diisi.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Jabatan <span class="text-danger">*</span></label>
                            <input type="text" name="jabatan" class="form-control" placeholder="Contoh: Staff Operasional" value="<?= e($old['jabatan']) ?>" required>
                            <div class="invalid-feedback">Jabatan wajib diisi.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" value="<?= e($old['nama']) ?>" required>
                            <div class="invalid-feedback">Nama lengkap wajib diisi.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="no_hp" class="form-control" placeholder="081234567890" value="<?= e($old['no_hp']) ?>" required>
                            <div class="invalid-feedback">Nomor WhatsApp wajib diisi.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" placeholder="nama@perusahaan.co.id" value="<?= e($old['email']) ?>" required>
                            <div class="invalid-feedback">Email valid wajib diisi.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" minlength="6" class="form-control" placeholder="Min. 6 karakter" required>
                            <div class="invalid-feedback">Password minimal 6 karakter.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
                            <input type="password" name="confirm_password" minlength="6" class="form-control" placeholder="Ulangi password" required>
                            <div class="invalid-feedback">Konfirmasi password wajib diisi.</div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mt-4">
                        Daftar Sekarang
                    </button>
                </form>

                <div class="text-center mt-4 small text-muted">
                    Sudah memiliki akun? <a href="<?= BASE_URL ?>/auth/login.php" class="fw-semibold text-decoration-none">Login di sini</a>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
