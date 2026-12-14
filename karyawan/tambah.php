<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/fonnte.php';
requireAdmin();

$errors = [];
$old = ['nik' => '', 'nama' => '', 'jabatan' => '', 'no_hp' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token keamanan tidak valid.';
    } else {
        $nik     = trim($_POST['nik'] ?? '');
        $nama    = trim($_POST['nama'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $no_hp   = trim($_POST['no_hp'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $pass    = $_POST['password'] ?? '';

        $old = compact('nik', 'nama', 'jabatan', 'no_hp', 'email');

        if ($nik === '' || $nama === '' || $jabatan === '' || $no_hp === '' || $email === '' || $pass === '') {
            $errors[] = 'Semua kolom wajib diisi.';
        }
        if ($no_hp !== '' && !preg_match('/^[0-9+]{9,16}$/', $no_hp)) {
            $errors[] = 'Nomor WhatsApp tidak valid.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($pass !== '' && strlen($pass) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }

        if (empty($errors)) {
            $cek = $pdo->prepare("SELECT id FROM karyawan WHERE nik = ? OR email = ? LIMIT 1");
            $cek->execute([$nik, $email]);
            if ($cek->fetch()) {
                $errors[] = 'NIK atau Email sudah terdaftar pada karyawan lain.';
            } else {
                $noHpFormatted = formatNomorWa($no_hp);
                $hash = password_hash($pass, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare("INSERT INTO karyawan (nik, nama, jabatan, no_hp, email, password) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nik, $nama, $jabatan, $noHpFormatted, $email, $hash]);

                $pesan = "*AKUN KARYAWAN DITAMBAHKAN*

"
                       . "Halo *{$nama}*,
"
                       . "Admin telah mendaftarkan akun Anda di Sistem Absensi Karyawan:
"
                       . "• NIK: {$nik}
"
                       . "• Jabatan: {$jabatan}
"
                       . "• Email: {$email}

"
                       . "Silakan gunakan email dan password yang diberikan admin untuk melakukan absensi.";
                $resWa = kirimWhatsApp($noHpFormatted, $pesan);

                setFlash('success', "Data karyawan '{$nama}' berhasil ditambahkan.", formatRingkasanWa($resWa, 'Karyawan'));
                redirect('/karyawan/index.php');
            }
        }
    }
}

$pageTitle = 'Tambah Karyawan';
require_once __DIR__ . '/../includes/admin_header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <a href="<?= BASE_URL ?>/karyawan/index.php" class="btn btn-outline-secondary btn-sm mb-3">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Karyawan
        </a>
        <div class="card-modern p-4">
            <h5 class="fw-bold mb-3">Tambah Data Karyawan Baru</h5>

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
                        <input type="text" name="nik" class="form-control" value="<?= e($old['nik']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jabatan <span class="text-danger">*</span></label>
                        <input type="text" name="jabatan" class="form-control" value="<?= e($old['jabatan']) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" value="<?= e($old['nama']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nomor WhatsApp <span class="text-danger">*</span></label>
                        <input type="text" name="no_hp" class="form-control" placeholder="081234567890" value="<?= e($old['no_hp']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Password Awal <span class="text-danger">*</span></label>
                        <input type="password" name="password" minlength="6" class="form-control" placeholder="Minimal 6 karakter" required>
                    </div>
                </div>
                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="<?= BASE_URL ?>/karyawan/index.php" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-primary px-4">Simpan Karyawan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
