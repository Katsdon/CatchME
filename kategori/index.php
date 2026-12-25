<?php
// kategori/index.php — kelola kategori (list, create, edit, delete dengan restrict)
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

/* ---------- production functions ---------- */

function kategoriList(int $userId): array
{
    $s = pdo()->prepare('SELECT id, nama, tipe, created_at FROM kategori WHERE user_id = ? ORDER BY created_at DESC');
    $s->execute([$userId]);
    return $s->fetchAll();
}

function kategoriCreate(int $userId, string $nama, string $tipe): array
{
    if (trim($nama) === '') {
        return ['ok' => false, 'errors' => ['Nama kategori wajib diisi.']];
    }
    if (!in_array($tipe, ['pemasukan', 'pengeluaran'], true)) {
        return ['ok' => false, 'errors' => ['Tipe kategori tidak valid.']];
    }
    pdo()->prepare('INSERT INTO kategori (user_id, nama, tipe) VALUES (?, ?, ?)')
        ->execute([$userId, trim($nama), $tipe]);
    return ['ok' => true];
}

function kategoriUpdate(int $kategoriId, int $userId, string $nama, string $tipe): array
{
    if (trim($nama) === '') {
        return ['ok' => false, 'errors' => ['Nama kategori wajib diisi.']];
    }
    if (!in_array($tipe, ['pemasukan', 'pengeluaran'], true)) {
        return ['ok' => false, 'errors' => ['Tipe kategori tidak valid.']];
    }
    $s = pdo()->prepare('UPDATE kategori SET nama = ?, tipe = ? WHERE id = ? AND user_id = ?');
    $s->execute([trim($nama), $tipe, $kategoriId, $userId]);
    return ['ok' => $s->rowCount() > 0];
}

function kategoriDelete(int $kategoriId, int $userId): array
{
    $s = pdo()->prepare('SELECT COUNT(*) FROM transaksi WHERE kategori_id = ? AND user_id = ?');
    $s->execute([$kategoriId, $userId]);
    if ((int)$s->fetchColumn() > 0) {
        return ['ok' => false, 'errors' => ['Kategori tidak dapat dihapus karena masih digunakan oleh transaksi.']];
    }
    pdo()->prepare('DELETE FROM kategori WHERE id = ? AND user_id = ?')
        ->execute([$kategoriId, $userId]);
    return ['ok' => true];
}

/* ---------- page handler (only when requested directly) ---------- */
if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'index.php') {
    requireLogin();
    $userId = (int)$_SESSION['user_id'];
    $message = null;
    $messageType = 'danger';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrfValid($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            die('Token CSRF tidak valid.');
        }
        $action = $_POST['action'] ?? '';
        if ($action === 'create') {
            $r = kategoriCreate($userId, $_POST['nama'] ?? '', $_POST['tipe'] ?? '');
            if ($r['ok']) { $message = 'Kategori berhasil ditambahkan.'; $messageType = 'success'; }
            else { $message = implode(' ', $r['errors']); }
        } elseif ($action === 'update') {
            $r = kategoriUpdate((int)($_POST['id'] ?? 0), $userId, $_POST['nama'] ?? '', $_POST['tipe'] ?? '');
            if ($r['ok']) { $message = 'Kategori berhasil diperbarui.'; $messageType = 'success'; }
            else { $message = $r['errors'] ? implode(' ', $r['errors']) : 'Kategori tidak ditemukan.'; }
        } elseif ($action === 'delete') {
            $r = kategoriDelete((int)($_POST['id'] ?? 0), $userId);
            if ($r['ok']) { $message = 'Kategori berhasil dihapus.'; $messageType = 'success'; }
            else { $message = implode(' ', $r['errors']); }
        }
        if ($message !== null) {
            flashSet($messageType === 'success' ? 'success' : 'error', $message);
            header('Location: ' . BASE_URL . '/kategori/index.php');
            exit;
        }
    }

    $kategoriList = kategoriList($userId);

    include __DIR__ . '/../includes/header.php';
    ?>
<main class="container py-4">
    <?php include __DIR__ . '/../includes/flash.php'; ?>
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Tambah Kategori</h5>
            <form method="POST" action="">
                <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                <input type="hidden" name="action" value="create">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <input type="text" name="nama" class="form-control" placeholder="Mis. Makanan, Gaji" required>
                    </div>
                    <div class="col-md-3">
                        <select name="tipe" class="form-select">
                            <option value="pemasukan">Pemasukan</option>
                            <option value="pengeluaran">Pengeluaran</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">Simpan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Daftar Kategori</h5>
            <?php if (empty($kategoriList)): ?>
                <div class="text-muted">Belum ada kategori.</div>
            <?php else: ?>
                <table class="table table-striped align-middle">
                    <thead>
                        <tr><th>Nama</th><th>Tipe</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kategoriList as $k): ?>
                        <tr>
                            <td><?= h($k['nama']) ?></td>
                            <td><?= tipeLabel($k['tipe']) ?></td>
                            <td>
                                <form method="POST" action="" class="d-inline me-2" onsubmit="return confirm('Ubah kategori ini?')">
                                    <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                                    <input type="text" name="nama" value="<?= h($k['nama']) ?>" class="form-control form-control-sm d-inline-block" style="width:130px">
                                    <select name="tipe" class="form-select form-select-sm d-inline-block" style="width:110px">
                                        <option value="pemasukan" <?= $k['tipe'] === 'pemasukan' ? 'selected' : '' ?>>Pemasukan</option>
                                        <option value="pengeluaran" <?= $k['tipe'] === 'pengeluaran' ? 'selected' : '' ?>>Pengeluaran</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Ubah</button>
                                </form>
                                <form method="POST" action="" class="d-inline" onsubmit="return confirm('Hapus kategori ini? Tidak boleh jika ada transaksi yang merujuk.')">
                                    <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    <?php }