<?php
$pageTitle = 'Laporan Absensi Karyawan';
require_once __DIR__ . '/../includes/admin_header.php';

$tglMulai   = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tglSelesai = $_GET['tgl_selesai'] ?? date('Y-m-d');
$filterNik  = trim($_GET['nik'] ?? '');

$sql = "SELECT a.id, a.tanggal, a.jam_masuk, a.jam_pulang, a.status, k.nama, k.nik 
        FROM absensi a 
        JOIN karyawan k ON a.id_karyawan = k.id 
        WHERE a.tanggal BETWEEN ? AND ?";
$params = [$tglMulai, $tglSelesai];

if ($filterNik !== '') {
    $sql .= " AND (k.nik LIKE ? OR k.nama LIKE ?)";
    $like = '%' . $filterNik . '%';
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY a.tanggal DESC, a.jam_masuk DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$laporanList = $stmt->fetchAll();
?>
<div class="card-modern p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 no-print">
        <div>
            <h5 class="fw-bold mb-1">Laporan Rekapitulasi Absensi</h5>
            <p class="text-muted small mb-0">Filter berdasarkan rentang tanggal atau cari nama/NIK karyawan.</p>
        </div>
        <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm px-3">
            <i class="bi bi-printer me-1"></i>Cetak Laporan
        </button>
    </div>

    <!-- Form Filter Laporan -->
    <form method="GET" action="" class="row g-2 mb-4 no-print">
        <div class="col-sm-4 col-md-3">
            <label class="form-label small fw-semibold mb-1">Dari Tanggal</label>
            <input type="date" name="tgl_mulai" class="form-control form-control-sm" value="<?= e($tglMulai) ?>">
        </div>
        <div class="col-sm-4 col-md-3">
            <label class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
            <input type="date" name="tgl_selesai" class="form-control form-control-sm" value="<?= e($tglSelesai) ?>">
        </div>
        <div class="col-sm-4 col-md-4">
            <label class="form-label small fw-semibold mb-1">Nama / NIK Karyawan</label>
            <input type="text" name="nik" class="form-control form-control-sm" placeholder="Opsional..." value="<?= e($filterNik) ?>">
        </div>
        <div class="col-md-2 d-flex align-items-end gap-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">Filter</button>
            <a href="<?= BASE_URL ?>/admin/laporan.php" class="btn btn-light border btn-sm">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:60px;">Nomor</th>
                    <th>Nama</th>
                    <th>NIK</th>
                    <th>Tanggal</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($laporanList)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data absensi pada rentang tanggal yang dipilih.</td></tr>
                <?php else: ?>
                    <?php foreach ($laporanList as $i => $row): ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td class="fw-semibold"><?= e($row['nama']) ?></td>
                        <td class="font-monospace small"><?= e($row['nik']) ?></td>
                        <td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
                        <td class="font-monospace text-primary"><?= e($row['jam_masuk'] ?? '-') ?></td>
                        <td class="font-monospace text-success"><?= e($row['jam_pulang'] ?? '-') ?></td>
                        <td>
                            <span class="badge <?= str_contains($row['status'], 'Terlambat') ? 'bg-warning-subtle text-dark border border-warning' : 'bg-success-subtle text-success border border-success-subtle' ?>">
                                <?= e($row['status']) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
