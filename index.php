<?php
require_once __DIR__ . '/config/database.php';

if (isAdmin()) {
    redirect('/admin/index.php');
}
if (isKaryawan()) {
    redirect('/absensi/index.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Manajemen Karyawan &amp; Absensi WhatsApp</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center min-vh-100" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7 text-center text-white">
            <div class="d-inline-flex align-items-center justify-content-center bg-success text-white rounded-4 mb-4 shadow" style="width:68px;height:68px;font-size:2rem;">
                <i class="bi bi-whatsapp"></i>
            </div>
            <h1 class="fw-bold display-5 mb-3">Sistem Manajemen Karyawan &amp; Absensi</h1>
            <p class="lead text-white-50 mb-4">
                Pencatatan kehadiran real-time dan pengelolaan data SDM terintegrasi notifikasi otomatis <strong>WhatsApp Gateway Fonnte</strong>.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-primary btn-lg px-4 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Login Sistem
                </a>
                <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-outline-light btn-lg px-4 fw-semibold">
                    <i class="bi bi-person-plus me-2"></i>Registrasi Karyawan
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
