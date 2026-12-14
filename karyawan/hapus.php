<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/fonnte.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/karyawan/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Token keamanan tidak valid.');
    redirect('/karyawan/index.php');
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    setFlash('danger', 'ID karyawan tidak valid.');
    redirect('/karyawan/index.php');
}

// 1. Sebelum menghapus, ambil data nama dan nomor WhatsApp terlebih dahulu
$stmt = $pdo->prepare("SELECT id, nik, nama, jabatan, no_hp FROM karyawan WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$karyawan = $stmt->fetch();

if (!$karyawan) {
    setFlash('warning', 'Data karyawan tidak ditemukan.');
    redirect('/karyawan/index.php');
}

// 2. Kirim notifikasi WhatsApp terlebih dahulu
$pesanHapus = "*PEMBERITAHUAN PENGHAPUSAN AKUN KARYAWAN*

"
            . "Halo *{$karyawan['nama']}*,
"
            . "Data karyawan Anda (NIK: {$karyawan['nik']}, Jabatan: {$karyawan['jabatan']}) telah dihapus dari Sistem Manajemen Karyawan & Absensi oleh Administrator pada " . date('d-m-Y H:i:s') . " WIB.";
$resWa = kirimWhatsApp($karyawan['no_hp'], $pesanHapus);

// 3. Kemudian hapus data dari database
$del = $pdo->prepare("DELETE FROM karyawan WHERE id = ?");
$del->execute([$id]);

setFlash('success', "Data karyawan '{$karyawan['nama']}' berhasil dihapus.", formatRingkasanWa($resWa, 'Karyawan'));
redirect('/karyawan/index.php');
