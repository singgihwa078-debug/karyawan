<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/fonnte.php';
requireKaryawan();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/absensi/index.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    setFlash('danger', 'Token keamanan tidak valid.');
    redirect('/absensi/index.php');
}

$karyawanId = (int)$_SESSION['user_id'];
$tanggal    = date('Y-m-d');
$jamPulang  = date('H:i:s');

// 1. Pastikan karyawan sudah melakukan absensi masuk hari ini
$stmtCek = $pdo->prepare("SELECT id, jam_masuk, jam_pulang, status FROM absensi WHERE id_karyawan = ? AND tanggal = ? LIMIT 1");
$stmtCek->execute([$karyawanId, $tanggal]);
$absen = $stmtCek->fetch();

if (!$absen || empty($absen['jam_masuk'])) {
    setFlash('danger', 'Absensi pulang ditolak: Anda belum melakukan absensi masuk hari ini.');
    redirect('/absensi/index.php');
}

// 2. Pastikan belum melakukan absensi pulang
if (!empty($absen['jam_pulang'])) {
    setFlash('warning', "Absensi pulang ditolak: Anda sudah tercatat absen pulang hari ini pada pukul {$absen['jam_pulang']}.");
    redirect('/absensi/index.php');
}

$stmtKar = $pdo->prepare("SELECT nik, nama, jabatan, no_hp FROM karyawan WHERE id = ? LIMIT 1");
$stmtKar->execute([$karyawanId]);
$karyawan = $stmtKar->fetch();

$statusBaru = str_contains($absen['status'], 'Terlambat') ? 'Terlambat (Selesai)' : 'Hadir (Selesai)';

// 3. Simpan jam pulang
$stmtUpd = $pdo->prepare("UPDATE absensi SET jam_pulang = ?, status = ? WHERE id = ?");
$stmtUpd->execute([$jamPulang, $statusBaru, $absen['id']]);

// 4. Kirim notifikasi WhatsApp kepada karyawan
$pesanWa = "*KONFIRMASI ABSENSI PULANG*

"
         . "Halo *{$karyawan['nama']}*,
"
         . "Absensi pulang Anda telah berhasil dicatat:
"
         . "• NIK: {$karyawan['nik']}
"
         . "• Tanggal: " . date('d-m-Y', strtotime($tanggal)) . "
"
         . "• Jam Masuk: {$absen['jam_masuk']} WIB
"
         . "• Jam Pulang: {$jamPulang} WIB
"
         . "• Status: {$statusBaru}

"
         . "Terima kasih atas dedikasi Anda hari ini!";
$resWa = kirimWhatsApp($karyawan['no_hp'], $pesanWa);

setFlash('success', "Absensi pulang berhasil dicatat pada pukul {$jamPulang} WIB.", formatRingkasanWa($resWa, 'Karyawan'));
redirect('/absensi/index.php');
