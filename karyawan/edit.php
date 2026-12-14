<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/fonnte.php';
requireAdmin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    redirect('/karyawan/index.php');
}

$stmt = $pdo->prepare("SELECT id, nik, nama, jabatan, no_hp, email FROM karyawan WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$karyawan = $stmt->fetch();

if (!$karyawan) {
    setFlash('warning', 'Data karyawan tidak ditemukan.');
    redirect('/karyawan/index.php');
}

$errors = [];
$form = $karyawan;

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

        $form = compact('nik', 'nama', 'jabatan', 'no_hp', 'email');

        if ($nik === '' || $nama === '' || $jabatan === '' || $no_hp === '' || $email === '') {
            $errors[] = 'Kolom NIK, Nama, Jabatan, Nomor WhatsApp, dan Email wajib diisi.';
        }
        if ($no_hp !== '' && !preg_match('/^[0-9+]{9,16}$/', $no_hp)) {
            $errors[] = 'Nomor WhatsApp tidak valid.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($pass !== '' && strlen($pass) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        }

        if (empty($errors)) {
            $cek = $pdo->prepare("SELECT id FROM karyawan WHERE (nik = ? OR email = ?) AND id != ? LIMIT 1");
            $cek->execute([$nik, $email, $id]);
            if ($cek->fetch()) {
                $errors[] = 'NIK atau Email sudah digunakan oleh karyawan lain.';
            } else {
                $noHpFormatted = formatNomorWa($no_hp);

                if ($pass !== '') {
                    $hash = password_hash($pass, PASSWORD_DEFAULT);
                    $upd = $pdo->prepare("UPDATE karyawan SET nik=?, nama=?, jabatan=?, no_hp=?, email=?, password=? WHERE id=?");
                    $upd->execute([$nik, $nama, $jabatan, $noHpFormatted, $email, $hash, $id]);
                } else {
                    $upd = $pdo->prepare("UPDATE karyawan SET nik=?, nama=?, jabatan=?, no_hp=?, email=? WHERE id=?");
                    $upd->execute([$nik, $nama, $jabatan, $noHpFormatted, $email, $id]);
                }

                // Setelah edit berhasil, kirim WhatsApp kepada karyawan
                $pesanWa = "*PEMBARUAN DATA KARYAWAN*

"
                         . "Halo *{$nama}*,
"
                         . "Data profil karyawan Anda telah diperbarui oleh Admin:
"
                         . "• NIK: {$nik}
"
                         . "• Nama: {$nama}
"
                         . "• Jabatan: {$jabatan}
"
                         . "• Email: {$email}
"
                         . "• Waktu Update: " . date('d-m-Y H:i:s') . " WIB";
                $resWa = kirimWhatsApp($noHpFormatted, $pesanWa);

                setFlash('success', "Data karyawan '{$nama}' berhasil diperbarui.", formatRingkasanWa($resWa, 'Karyawan'));
                redirect('/karyawan/index.php');
            }
        }
    }
}

$pageTitle = 'Edit Data Karyawan';
require_once __DIR__ . '/../includes/admin_header.php';
?>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <a href="<?= BASE_URL ?>/karyawan/index.php" class="btn btn-outline-secondary btn-sm mb-3">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Data Karyawan
        </a>
        <div class="card-modern p-4">
            <h5 class="fw-bold mb-3">Edit Data Karyawan</h5>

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
                        <input type="text" name="nik" class="form-control" value="<?= e($form['nik']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Jabatan <span class="text-danger">*</span></label>
                        <input type="text" name="jabatan" class="form-control" value="<?= e($form['jabatan']) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" value="<?= e($form['nama']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nomor WhatsApp <span class="text-danger">*</span></label>
                        <input type="text" name="no_hp" class="form-control" value="<?= e($form['no_hp']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="<?= e($form['email']) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Password Baru <span class="text-muted fw-normal">(Kosongkan jika tidak ingin mengubah password)</span></label>
                        <input type="password" name="password" minlength="6" class="form-control" placeholder="••••••••">
                    </div>
                </div>
                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="<?= BASE_URL ?>/karyawan/index.php" class="btn btn-light border">Batal</a>
                    <button type="submit" class="btn btn-primary px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
