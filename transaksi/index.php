<?php
// transaksi/index.php — daftar transaksi dengan filter tanggal, tipe, kategori, pencarian
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

requireLogin();

$userId = (int)$_SESSION['user_id'];
$filterTanggal = $_GET['tanggal'] ?? '';
$filterTipe = $_GET['tipe'] ?? '';
$filterKategori = (int)($_GET['kategori'] ?? 0);
$search = trim($_GET['search'] ?? '');

$sql = 'SELECT t.id, t.tanggal, d.nama AS dompet, k.nama AS kategori, t.tipe, t.jumlah, t.catatan
        FROM transaksi t
        JOIN dompet d ON d.id = t.dompet_id
        JOIN kategori k ON k.id = t.kategori_id
        WHERE t.user_id = ?';
$params = [$userId];

if ($filterTanggal !== '') {
    $sql .= ' AND t.tanggal = ?';
    $params[] = $filterTanggal;
}
if ($filterTipe !== '') {
    $sql .= ' AND t.tipe = ?';
    $params[] = $filterTipe;
}
if ($filterKategori > 0) {
    $sql .= ' AND t.kategori_id = ?';
    $params[] = $filterKategori;
}
if ($search !== '') {
    $sql .= ' AND t.catatan LIKE ?';
    $params[] = '%' . $search . '%';
}
$sql .= ' ORDER BY t.tanggal DESC, t.id DESC LIMIT 100';

$s = pdo()->prepare($sql);
$s->execute($params);
$transaksiList = $s->fetchAll();

// daftar kategori milik user untuk filter dropdown
$s = pdo()->prepare('SELECT id, nama, tipe FROM kategori WHERE user_id = ? ORDER BY nama');
$s->execute([$userId]);
$kategoriList = $s->fetchAll();

// dompet milik user untuk form (rendered via JS modal or inline — here we expose data)
$s = pdo()->prepare('SELECT id, nama FROM dompet WHERE user_id = ? ORDER BY nama');
$s->execute([$userId]);
$dompetList = $s->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<main class="container py-4">
    <?php include __DIR__ . '/../includes/flash.php'; ?>
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Daftar Transaksi</h5>
            <form method="GET" action="" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="date" name="tanggal" class="form-control" value="<?= h($filterTanggal) ?>">
                </div>
                <div class="col-md-3">
                    <select name="tipe" class="form-select">
                        <option value="">Semua Tipe</option>
                        <option value="pemasukan" <?= $filterTipe === 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
                        <option value="pengeluaran" <?= $filterTipe === 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="kategori" class="form-select">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($kategoriList as $k): ?>
                            <option value="<?= (int)$k['id'] ?>" <?= $filterKategori === $k['id'] ? 'selected' : '' ?>><?= h($k['nama']) ?> (<?= tipeLabel($k['tipe']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="text" name="search" class="form-control" placeholder="Cari catatan" value="<?= h($search) ?>">
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                    <a href="index.php" class="btn btn-outline-secondary w-100 mt-2 mt-md-0">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($transaksiList)): ?>
        <div class="alert alert-info">Belum ada transaksi.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped align-middle">
                <thead>
                    <tr><th>Tanggal</th><th>Dompet</th><th>Kategori</th><th>Tipe</th><th>Jumlah</th><th>Catatan</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($transaksiList as $t): ?>
                    <tr>
                        <td><?= h($t['tanggal']) ?></td>
                        <td><?= h($t['dompet']) ?></td>
                        <td><?= h($t['kategori']) ?></td>
                        <td><span class="badge <?= $t['tipe'] === 'pemasukan' ? 'bg-success' : 'bg-danger' ?>"><?= tipeLabel($t['tipe']) ?></span></td>
                        <td><?= formatRupiah((int)$t['jumlah']) ?></td>
                        <td><?= h($t['catatan']) ?></td>
                        <td>
                            <form method="POST" action="delete.php" class="d-inline" onsubmit="return confirm('Yakin menghapus transaksi ini? Saldo dompet akan dikembalikan.')">
                                <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= (int)$t['id'] ?>">Ubah</button>
                            <!-- edit modal -->
                            <div class="modal fade" id="editModal<?= (int)$t['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST" action="update.php">
                                            <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Tanggal</label>
                                                    <input type="date" name="tanggal" class="form-control" value="<?= h($t['tanggal']) ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Dompet</label>
                                                    <select name="dompet_id" class="form-select" required>
                                                        <?php foreach ($dompetList as $d): ?>
                                                            <option value="<?= (int)$d['id'] ?>" <?= (int)$d['id'] === (int)$t['dompet_id'] ? 'selected' : '' ?>><?= h($d['nama']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Kategori</label>
                                                    <select name="kategori_id" class="form-select" required>
                                                        <?php foreach ($kategoriList as $k): ?>
                                                            <?php if ($k['tipe'] !== $t['tipe']) continue; ?>
                                                            <option value="<?= (int)$k['id'] ?>" <?= (int)$k['id'] === (int)$t['kategori_id'] ? 'selected' : '' ?>><?= h($k['nama']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Jumlah</label>
                                                    <input type="number" name="jumlah" class="form-control" value="<?= (int)$t['jumlah'] ?>" min="1" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Catatan</label>
                                                    <input type="text" name="catatan" class="form-control" value="<?= h($t['catatan']) ?>">
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" class="btn btn-primary">Simpan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>