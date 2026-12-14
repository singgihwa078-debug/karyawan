<?php
$pageTitle = 'Dashboard Administrator';
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../api/fonnte.php';

$hariIni = date('Y-m-d');

// 4 Statistik Utama
$totalKaryawan = (int)$pdo->query("SELECT COUNT(*) FROM karyawan")->fetchColumn();

$stmtSudahAbsen = $pdo->prepare("SELECT COUNT(DISTINCT id_karyawan) FROM absensi WHERE tanggal = ?");
$stmtSudahAbsen->execute([$hariIni]);
$jumlahSudahAbsen = (int)$stmtSudahAbsen->fetchColumn();

$jumlahBelumAbsen = max(0, $totalKaryawan - $jumlahSudahAbsen);

$stmtSudahPulang = $pdo->prepare("SELECT COUNT(DISTINCT id_karyawan) FROM absensi WHERE tanggal = ? AND jam_pulang IS NOT NULL");
$stmtSudahPulang->execute([$hariIni]);
$jumlahSudahPulang = (int)$stmtSudahPulang->fetchColumn();

// Data Absensi Hari Ini
$stmtTodayList = $pdo->prepare("SELECT a.*, k.nik, k.nama, k.jabatan 
                                FROM absensi a 
                                JOIN karyawan k ON a.id_karyawan = k.id 
                                WHERE a.tanggal = ? 
                                ORDER BY a.jam_masuk DESC");
$stmtTodayList->execute([$hariIni]);
$absensiHariIni = $stmtTodayList->fetchAll();

$fonnteAktif = isFonnteConfigured();
?>
<!-- Status Integrasi Fonnte -->
<div class="alert <?= $fonnteAktif ? 'alert-success' : 'alert-warning' ?> d-flex flex-wrap justify-content-between align-items-center gap-2 shadow-sm mb-4">
    <div>
        <i class="bi bi-whatsapp me-2"></i>
        <?php if ($fonnteAktif): ?>
            <strong>Gateway WhatsApp Fonnte Aktif:</strong> Notifikasi otomatis siap dikirim ke nomor tujuan.
        <?php else: ?>
            <strong>Mode Pengujian WhatsApp Aktif:</strong> Token Fonnte belum dikonfigurasi pada <code>config/fonnte_config.php</code>. Aplikasi tetap berjalan dan mencatat simulasi pengiriman ke <code>logs/wa_test.log</code>.
        <?php endif; ?>
    </div>
    <span class="badge <?= $fonnteAktif ? 'bg-success' : 'bg-dark' ?>">
        <?= $fonnteAktif ? 'LIVE API' : 'TEST MODE' ?>
    </span>
</div>

<!-- 4 Kartu Statistik -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card-modern p-4 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold mb-1">Total Karyawan</div>
                <div class="fs-2 fw-bold text-dark"><?= $totalKaryawan ?></div>
            </div>
            <div class="stat-icon bg-primary-subtle text-primary">
                <i class="bi bi-people-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card-modern p-4 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold mb-1">Sudah Absen (Hari Ini)</div>
                <div class="fs-2 fw-bold text-success"><?= $jumlahSudahAbsen ?></div>
            </div>
            <div class="stat-icon bg-success-subtle text-success">
                <i class="bi bi-person-check-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card-modern p-4 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold mb-1">Belum Absen (Hari Ini)</div>
                <div class="fs-2 fw-bold text-danger"><?= $jumlahBelumAbsen ?></div>
            </div>
            <div class="stat-icon bg-danger-subtle text-danger">
                <i class="bi bi-person-x-fill"></i>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card-modern p-4 d-flex align-items-center justify-content-between">
            <div>
                <div class="text-muted small fw-semibold mb-1">Sudah Pulang (Hari Ini)</div>
                <div class="fs-2 fw-bold text-info"><?= $jumlahSudahPulang ?></div>
            </div>
            <div class="stat-icon bg-info-subtle text-info">
                <i class="bi bi-box-arrow-left"></i>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Monitoring Data Absensi Hari Ini -->
<div class="card-modern p-4" id="tabelAbsensiHariIni">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-0">Data Absensi Hari Ini (<?= date('d M Y') ?>)</h5>
            <small class="text-muted">Pemantauan kehadiran masuk dan pulang karyawan secara langsung.</small>
        </div>
        <a href="<?= BASE_URL ?>/admin/laporan.php" class="btn btn-outline-primary btn-sm">
            Lihat Semua Laporan <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>NIK</th>
                    <th>Nama Karyawan</th>
                    <th>Jabatan</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($absensiHariIni)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada karyawan yang melakukan absensi hari ini.</td></tr>
                <?php else: ?>
                    <?php foreach ($absensiHariIni as $idx => $row): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td class="font-monospace small"><?= e($row['nik']) ?></td>
                        <td class="fw-semibold"><?= e($row['nama']) ?></td>
                        <td class="small text-muted"><?= e($row['jabatan']) ?></td>
                        <td class="font-monospace text-primary"><?= e($row['jam_masuk'] ?? '-') ?></td>
                        <td class="font-monospace text-success"><?= e($row['jam_pulang'] ?? '-') ?></td>
                        <td><span class="badge bg-primary-subtle text-primary border"><?= e($row['status']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
