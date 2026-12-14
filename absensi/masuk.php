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
$jamMasuk   = date('H:i:s');

// Cek apakah karyawan sudah absen pada hari tersebut (tidak boleh absen masuk dua kali)
$stmtCek = $pdo->prepare("SELECT id, jam_masuk FROM absensi WHERE id_karyawan = ? AND tanggal = ? LIMIT 1");
$stmtCek->execute([$karyawanId, $tanggal]);
$existing = $stmtCek->fetch();

if ($existing) {
    setFlash('warning', "Absensi masuk ditolak: Anda sudah tercatat absen masuk hari ini pada pukul {$existing['jam_masuk']}.");
    redirect('/absensi/index.php');
}

// Ambil data terbaru karyawan dari database
$stmtKar = $pdo->prepare("SELECT nik, nama, jabatan, no_hp FROM karyawan WHERE id = ? LIMIT 1");
$stmtKar->execute([$karyawanId]);
$karyawan = $stmtKar->fetch();

if (!$karyawan) {
    setFlash('danger', 'Data akun karyawan tidak ditemukan.');
    redirect('/auth/logout.php');
}

$status = ($jamMasuk > '08:15:00') ? 'Terlambat (Bekerja)' : 'Hadir (Bekerja)';

$stmtIns = $pdo->prepare("INSERT INTO absensi (id_karyawan, tanggal, jam_masuk, status) VALUES (?, ?, ?, ?)");
$stmtIns->execute([$karyawanId, $tanggal, $jamMasuk, $status]);

// Kirim notifikasi WhatsApp kepada karyawan
$pesanWa = "*KONFIRMASI ABSENSI MASUK*

"
         . "Halo *{$karyawan['nama']}*,
"
         . "Absensi masuk Anda telah berhasil dicatat:
"
         . "• NIK: {$karyawan['nik']}
"
         . "• Tanggal: " . date('d-m-Y', strtotime($tanggal)) . "
"
         . "• Jam Masuk: {$jamMasuk} WIB
"
         . "• Status: {$status}

"
         . "Selamat bekerja!";
$resWa = kirimWhatsApp($karyawan['no_hp'], $pesanWa);

setFlash('success', "Absensi masuk berhasil dicatat pada pukul {$jamMasuk} WIB.", formatRingkasanWa($resWa, 'Karyawan'));
redirect('/absensi/index.php');
