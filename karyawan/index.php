<?php
$pageTitle = 'Data Karyawan';
require_once __DIR__ . '/../includes/admin_header.php';

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT id, nik, nama, jabatan, no_hp, email, created_at FROM karyawan WHERE nik LIKE ? OR nama LIKE ? OR jabatan LIKE ? OR email LIKE ? ORDER BY id DESC");
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like, $like, $like]);
    $karyawanList = $stmt->fetchAll();
} else {
    $karyawanList = $pdo->query("SELECT id, nik, nama, jabatan, no_hp, email, created_at FROM karyawan ORDER BY id DESC")->fetchAll();
}
?>
<div class="card-modern p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h5 class="fw-bold mb-1">Daftar Data Karyawan</h5>
            <p class="text-muted small mb-0">Kelola data master karyawan dan notifikasi perubahan via WhatsApp.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form method="GET" action="" class="d-flex gap-2">
                <input type="text" name="q" class="form-control form-control-sm" placeholder="Cari NIK, nama, jabatan..." value="<?= e($search) ?>">
                <button type="submit" class="btn btn-outline-secondary btn-sm">Cari</button>
            </form>
            <a href="<?= BASE_URL ?>/karyawan/tambah.php" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-plus-lg me-1"></i>Tambah Karyawan
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>NIK</th>
                    <th>Nama Lengkap</th>
                    <th>Jabatan</th>
                    <th>No. WhatsApp</th>
                    <th>Email</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($karyawanList)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data karyawan ditemukan.</td></tr>
                <?php else: ?>
                    <?php foreach ($karyawanList as $i => $k): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace"><?= e($k['nik']) ?></span></td>
                        <td class="fw-semibold"><?= e($k['nama']) ?></td>
                        <td><?= e($k['jabatan']) ?></td>
                        <td class="font-monospace small"><i class="bi bi-whatsapp text-success me-1"></i><?= e($k['no_hp']) ?></td>
                        <td class="small text-muted"><?= e($k['email']) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= BASE_URL ?>/karyawan/edit.php?id=<?= (int)$k['id'] ?>" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-pencil-square"></i> Edit
                            </a>
                            <form method="POST" action="<?= BASE_URL ?>/karyawan/hapus.php" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data karyawan <?= e(addslashes($k['nama'])) ?>? Notifikasi WhatsApp akan dikirim terlebih dahulu sebelum data dihapus.');">
                                <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
                                <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/admin_footer.php'; ?>
