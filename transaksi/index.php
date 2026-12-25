<?php
// transaksi/index.php — tambah transaksi, daftar transaksi dengan filter tanggal, tipe, kategori, pencarian
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

requireLogin();

$userId = (int)$_SESSION['user_id'];
$filterTanggal = $_GET['tanggal'] ?? '';
$filterTipe = $_GET['tipe'] ?? '';
$filterKategori = (int)($_GET['kategori'] ?? 0);
$search = trim($_GET['search'] ?? '');

$sql = 'SELECT t.id, t.tanggal, t.dompet_id, t.kategori_id, d.nama AS dompet, k.nama AS kategori, t.tipe, t.jumlah, t.catatan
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

// daftar kategori milik user
$s = pdo()->prepare('SELECT id, nama, tipe FROM kategori WHERE user_id = ? ORDER BY nama');
$s->execute([$userId]);
$kategoriList = $s->fetchAll();

// dompet milik user
$s = pdo()->prepare('SELECT id, nama FROM dompet WHERE user_id = ? ORDER BY nama');
$s->execute([$userId]);
$dompetList = $s->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-0">
    <?php include __DIR__ . '/../includes/flash.php'; ?>

    <!-- Form Tambah Transaksi -->
    <div class="card mb-4 p-4">
        <h5 class="card-title h6 fw-bold mb-3">Catat Pemasukan atau Pengeluaran</h5>
        <form method="POST" action="store.php" class="row g-3">
            <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
            <div class="col-md-2">
                <label class="form-label text-xs font-mono text-muted">TANGGAL</label>
                <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-2">
                <label class="form-label text-xs font-mono text-muted">DOMPET</label>
                <select name="dompet_id" class="form-select" required>
                    <?php foreach ($dompetList as $d): ?>
                        <option value="<?= (int)$d['id'] ?>"><?= h($d['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label text-xs font-mono text-muted">TIPE</label>
                <select name="tipe" id="tipeSelect" class="form-select" required onchange="filterKategoriOptions(this.value)">
                    <option value="pengeluaran" selected>Pengeluaran</option>
                    <option value="pemasukan">Pemasukan</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label text-xs font-mono text-muted">KATEGORI</label>
                <select name="kategori_id" id="kategoriSelect" class="form-select" required>
                    <?php foreach ($kategoriList as $k): ?>
                        <option value="<?= (int)$k['id'] ?>" data-tipe="<?= $k['tipe'] ?>"><?= h($k['nama']) ?> (<?= tipeLabel($k['tipe']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label text-xs font-mono text-muted">JUMLAH (IDR)</label>
                <input type="number" name="jumlah" class="form-control" placeholder="0" min="1" required>
            </div>
            <div class="col-md-10">
                <label class="form-label text-xs font-mono text-muted">CATATAN</label>
                <input type="text" name="catatan" class="form-control" placeholder="Keterangan transaksi (opsional)">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">Simpan</button>
            </div>
        </form>
    </div>

    <!-- Filter & Daftar Transaksi -->
    <div class="card mb-4 p-4">
        <h5 class="card-title h6 fw-bold mb-3">Daftar & Filter Transaksi</h5>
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
                <button type="submit" class="btn btn-outline-secondary w-100">Filter</button>
            </div>
        </form>
    </div>

    <?php if (empty($transaksiList)): ?>
        <div class="alert alert-info font-mono text-sm">Belum ada transaksi tercatat.</div>
    <?php else: ?>
        <div class="card p-4">
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead>
                        <tr class="text-xs text-muted font-mono border-bottom">
                            <th>TANGGAL</th>
                            <th>DOMPET</th>
                            <th>KATEGORI</th>
                            <th>TIPE</th>
                            <th>JUMLAH</th>
                            <th>CATATAN</th>
                            <th class="text-end">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="font-mono text-sm">
                        <?php foreach ($transaksiList as $t): ?>
                        <tr class="border-bottom border-stone-100">
                            <td><?= h($t['tanggal']) ?></td>
                            <td class="fw-medium"><?= h($t['dompet']) ?></td>
                            <td><?= h($t['kategori']) ?></td>
                            <td><span class="badge <?= $t['tipe'] === 'pemasukan' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' ?>"><?= strtoupper(tipeLabel($t['tipe'])) ?></span></td>
                            <td class="fw-bold <?= $t['tipe'] === 'pemasukan' ? 'text-emerald-700' : 'text-red-600' ?>">
                                <?= ($t['tipe'] === 'pemasukan' ? '+' : '-') . formatRupiah((int)$t['jumlah']) ?>
                            </td>
                            <td><?= h($t['catatan']) ?></td>
                            <td class="text-end">
                                <form method="POST" action="delete.php" class="d-inline" onsubmit="return confirm('Yakin menghapus transaksi ini? Saldo dompet akan dikembalikan.')">
                                    <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModal<?= (int)$t['id'] ?>">Ubah</button>
                                <!-- edit modal -->
                                <div class="modal fade" id="editModal<?= (int)$t['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content text-start">
                                            <form method="POST" action="update.php">
                                                <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                                <div class="modal-body">
                                                    <h5 class="h6 fw-bold mb-3">Ubah Transaksi #<?= (int)$t['id'] ?></h5>
                                                    <div class="mb-3">
                                                        <label class="form-label text-xs font-mono text-muted">TANGGAL</label>
                                                        <input type="date" name="tanggal" class="form-control" value="<?= h($t['tanggal']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label text-xs font-mono text-muted">DOMPET</label>
                                                        <select name="dompet_id" class="form-select" required>
                                                            <?php foreach ($dompetList as $d): ?>
                                                                <option value="<?= (int)$d['id'] ?>" <?= (int)$d['id'] === (int)$t['dompet_id'] ? 'selected' : '' ?>><?= h($d['nama']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label text-xs font-mono text-muted">KATEGORI</label>
                                                        <select name="kategori_id" class="form-select" required>
                                                            <?php foreach ($kategoriList as $k): ?>
                                                                <?php if ($k['tipe'] !== $t['tipe']) continue; ?>
                                                                <option value="<?= (int)$k['id'] ?>" <?= (int)$k['id'] === (int)$t['kategori_id'] ? 'selected' : '' ?>><?= h($k['nama']) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label text-xs font-mono text-muted">JUMLAH (IDR)</label>
                                                        <input type="number" name="jumlah" class="form-control" value="<?= (int)$t['jumlah'] ?>" min="1" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label text-xs font-mono text-muted">CATATAN</label>
                                                        <input type="text" name="catatan" class="form-control" value="<?= h($t['catatan']) ?>">
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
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
        </div>
    <?php endif; ?>
</div>

<script>
function filterKategoriOptions(tipe) {
    const select = document.getElementById('kategoriSelect');
    const options = select.options;
    let firstVisible = null;
    for (let i = 0; i < options.length; i++) {
        const opt = options[i];
        const optTipe = opt.getAttribute('data-tipe');
        if (optTipe === tipe) {
            opt.style.display = '';
            if (!firstVisible) firstVisible = opt.value;
        } else {
            opt.style.display = 'none';
        }
    }
    if (firstVisible) select.value = firstVisible;
}
// Initialize on load
filterKategoriOptions('pengeluaran');
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
