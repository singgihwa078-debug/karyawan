<?php
require_once __DIR__ . '/../config/database.php';
requireKaryawan();

$karyawanId = (int)$_SESSION['user_id'];
$hariIni    = date('Y-m-d');

// Ambil data absensi hari ini
$stmtToday = $pdo->prepare("SELECT * FROM absensi WHERE id_karyawan = ? AND tanggal = ? LIMIT 1");
$stmtToday->execute([$karyawanId, $hariIni]);
$absenHariIni = $stmtToday->fetch();

// Riwayat 10 absensi terakhir karyawan ini
$stmtHistory = $pdo->prepare("SELECT * FROM absensi WHERE id_karyawan = ? ORDER BY tanggal DESC LIMIT 10");
$stmtHistory->execute([$karyawanId]);
$riwayat = $stmtHistory->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Karyawan | HRIS Fonnte</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark bg-dark py-3 shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= BASE_URL ?>/absensi/index.php">
            <i class="bi bi-whatsapp text-success fs-4"></i>
            <span>ABSENSI KARYAWAN</span>
        </a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white-50 small d-none sm-inline"><?= e($_SESSION['user_nama']) ?></span>
            <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline-light btn-sm" onclick="return confirm('Keluar dari akun karyawan?');">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
        </div>
    </div>
</nav>

<main class="container py-4">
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

    <div class="row g-4">
        <!-- Kartu Profil & Jam Digital -->
        <div class="col-lg-5">
            <div class="clock-box p-4 text-center shadow mb-4">
                <div class="small text-white-50 mb-1" id="liveDate"><?= date('d F Y') ?></div>
                <div class="display-4 fw-bold font-monospace mb-2" id="liveClock"><?= date('H:i:s') ?></div>
                <span class="badge bg-success-subtle text-success px-3 py-1">WIB • Zona Waktu Jakarta</span>
            </div>

            <div class="card-modern p-4">
                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-person-badge me-2"></i>Informasi Karyawan</h6>
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted" style="width:110px;">Nama</td><td class="fw-semibold">: <?= e($_SESSION['user_nama']) ?></td></tr>
                    <tr><td class="text-muted">NIK</td><td class="font-monospace">: <?= e($_SESSION['user_nik']) ?></td></tr>
                    <tr><td class="text-muted">Jabatan</td><td>: <?= e($_SESSION['user_jabatan']) ?></td></tr>
                    <tr><td class="text-muted">WhatsApp</td><td class="font-monospace text-success">: <?= e($_SESSION['user_no_hp']) ?></td></tr>
                </table>
            </div>
        </div>

        <!-- Kartu Tombol Absensi Masuk & Pulang + Riwayat -->
        <div class="col-lg-7">
            <div class="card-modern p-4 mb-4">
                <h5 class="fw-bold mb-1">Kehadiran Hari Ini</h5>
                <p class="text-muted small mb-4">Silakan tekan tombol Absensi Masuk saat tiba dan Absensi Pulang saat selesai bekerja.</p>

                <div class="row g-3 mb-4 text-center">
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="small text-muted mb-1">Jam Masuk</div>
                            <div class="fs-4 fw-bold text-primary font-monospace">
                                <?= $absenHariIni && $absenHariIni['jam_masuk'] ? e($absenHariIni['jam_masuk']) : '--:--:--' ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-3 bg-light border">
                            <div class="small text-muted mb-1">Jam Pulang</div>
                            <div class="fs-4 fw-bold text-success font-monospace">
                                <?= $absenHariIni && $absenHariIni['jam_pulang'] ? e($absenHariIni['jam_pulang']) : '--:--:--' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <form method="POST" action="<?= BASE_URL ?>/absensi/masuk.php">
                            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
                            <button type="submit" class="btn btn-primary btn-lg w-100 py-3 fw-semibold" <?= $absenHariIni ? 'disabled' : '' ?>>
                                <i class="bi bi-box-arrow-in-right me-2"></i>Absensi Masuk
                            </button>
                        </form>
                    </div>
                    <div class="col-sm-6">
                        <form method="POST" action="<?= BASE_URL ?>/absensi/pulang.php">
                            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
                            <button type="submit" class="btn btn-success btn-lg w-100 py-3 fw-semibold" <?= (!$absenHariIni || !empty($absenHariIni['jam_pulang'])) ? 'disabled' : '' ?>>
                                <i class="bi bi-box-arrow-left me-2"></i>Absensi Pulang
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Riwayat Absensi -->
            <div class="card-modern p-4">
                <h6 class="fw-bold mb-3">Riwayat Kehadiran Terakhir</h6>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Tanggal</th>
                                <th>Jam Masuk</th>
                                <th>Jam Pulang</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($riwayat)): ?>
                                <tr><td colspan="4" class="text-center text-muted py-3">Belum ada riwayat absensi.</td></tr>
                            <?php else: ?>
                                <?php foreach ($riwayat as $r): ?>
                                <tr>
                                    <td class="fw-semibold"><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                                    <td class="font-monospace text-primary"><?= e($r['jam_masuk'] ?? '-') ?></td>
                                    <td class="font-monospace text-success"><?= e($r['jam_pulang'] ?? '-') ?></td>
                                    <td><span class="badge bg-info-subtle text-dark border"><?= e($r['status']) ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
