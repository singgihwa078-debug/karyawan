<?php
require_once __DIR__ . '/../config/database.php';
requireAdmin();
$pageTitle = $pageTitle ?? 'Panel Administrator';
$currentScript = $_SERVER['SCRIPT_NAME'] ?? '';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | HRIS &amp; Absensi WA</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="admin-wrapper">
    <!-- Sidebar Navigasi Admin -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-header d-flex align-items-center gap-2">
            <span class="bg-primary text-white rounded-3 d-inline-flex align-items-center justify-content-center" style="width:38px;height:38px;">
                <i class="bi bi-whatsapp fs-5"></i>
            </span>
            <div>
                <div class="fw-bold text-white lh-1">HRIS <span class="text-info">FONNTE</span></div>
                <small class="text-white-50" style="font-size:0.72rem;">Absensi &amp; Karyawan</small>
            </div>
        </div>

        <nav class="sidebar-menu">
            <a href="<?= BASE_URL ?>/admin/index.php" class="nav-link <?= str_ends_with($currentScript, '/admin/index.php') ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
            <a href="<?= BASE_URL ?>/karyawan/index.php" class="nav-link <?= str_contains($currentScript, '/karyawan/') ? 'active' : '' ?>">
                <i class="bi bi-people-fill"></i>
                <span>Data Karyawan</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/index.php#tabelAbsensiHariIni" class="nav-link">
                <i class="bi bi-calendar-check-fill"></i>
                <span>Data Absensi</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/laporan.php" class="nav-link <?= str_ends_with($currentScript, '/admin/laporan.php') ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-bar-graph-fill"></i>
                <span>Laporan</span>
            </a>
            <hr class="border-secondary my-3">
            <a href="<?= BASE_URL ?>/auth/logout.php" class="nav-link text-danger" onclick="return confirm('Yakin ingin keluar dari panel admin?');">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="small text-white fw-semibold"><?= e($_SESSION['user_nama'] ?? 'Admin') ?></div>
            <div class="text-white-50" style="font-size:0.75rem;">Role: Administrator</div>
        </div>
    </aside>

    <div class="admin-main">
        <header class="topbar-admin bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center sticky-top">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="btnToggleSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="fw-bold mb-0"><?= e($pageTitle) ?></h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-dark border">
                    <i class="bi bi-calendar3 text-primary me-1"></i><?= date('d M Y') ?>
                </span>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                    <div><?= e($flash['message']) ?></div>
                    <?php if (!empty($flash['wa_status'])): ?>
                        <div class="mt-2 pt-2 border-top small font-monospace">
                            <i class="bi bi-whatsapp me-1"></i><?= e($flash['wa_status']) ?>
                        </div>
                    <?php endif; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
