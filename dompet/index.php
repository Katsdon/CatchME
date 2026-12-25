<?php
// dompet/index.php — kelola dompet (list, create, edit, delete dengan restrict)
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

/* ---------- production functions ---------- */

function dompetList(int $userId): array
{
    $s = pdo()->prepare('SELECT id, nama, saldo, created_at FROM dompet WHERE user_id = ? ORDER BY created_at DESC');
    $s->execute([$userId]);
    return $s->fetchAll();
}

function dompetCreate(int $userId, string $nama): array
{
    if (trim($nama) === '') {
        return ['ok' => false, 'errors' => ['Nama dompet wajib diisi.']];
    }
    pdo()->prepare('INSERT INTO dompet (user_id, nama, saldo) VALUES (?, ?, 0)')
        ->execute([$userId, trim($nama)]);
    return ['ok' => true];
}

function dompetUpdate(int $dompetId, int $userId, string $nama): array
{
    if (trim($nama) === '') {
        return ['ok' => false, 'errors' => ['Nama dompet wajib diisi.']];
    }
    $stmt = pdo()->prepare('UPDATE dompet SET nama = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([trim($nama), $dompetId, $userId]);
    return ['ok' => $stmt->rowCount() > 0];
}

function dompetDelete(int $dompetId, int $userId): array
{
    $s = pdo()->prepare('SELECT COUNT(*) FROM transaksi WHERE dompet_id = ? AND user_id = ?');
    $s->execute([$dompetId, $userId]);
    if ((int)$s->fetchColumn() > 0) {
        return ['ok' => false, 'errors' => ['Dompet tidak dapat dihapus karena masih digunakan oleh transaksi.']];
    }
    pdo()->prepare('DELETE FROM dompet WHERE id = ? AND user_id = ?')
        ->execute([$dompetId, $userId]);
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
            $r = dompetCreate($userId, $_POST['nama'] ?? '');
            if ($r['ok']) { $message = 'Dompet berhasil ditambahkan.'; $messageType = 'success'; }
            else { $message = implode(' ', $r['errors']); }
        } elseif ($action === 'update') {
            $r = dompetUpdate((int)($_POST['id'] ?? 0), $userId, $_POST['nama'] ?? '');
            if ($r['ok']) { $message = 'Dompet berhasil diperbarui.'; $messageType = 'success'; }
            else { $message = $r['errors'] ? implode(' ', $r['errors']) : 'Dompet tidak ditemukan.'; }
        } elseif ($action === 'delete') {
            $r = dompetDelete((int)($_POST['id'] ?? 0), $userId);
            if ($r['ok']) { $message = 'Dompet berhasil dihapus.'; $messageType = 'success'; }
            else { $message = implode(' ', $r['errors']); }
        }
        if ($message !== null) {
            flashSet($messageType === 'success' ? 'success' : 'error', $message);
            header('Location: ' . BASE_URL . '/dompet/index.php');
            exit;
        }
    }

    $dompetList = dompetList($userId);

    include __DIR__ . '/../includes/header.php';
    ?>
<main class="container py-4">
    <?php include __DIR__ . '/../includes/flash.php'; ?>
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title">Tambah Dompet</h5>
            <form method="POST" action="">
                <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                <input type="hidden" name="action" value="create">
                <div class="row g-2 align-items-end">
                    <div class="col-md-5">
                        <input type="text" name="nama" class="form-control" placeholder="Mis. Tunai, BCA, OVO" required>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100">Simpan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Daftar Dompet</h5>
            <?php if (empty($dompetList)): ?>
                <div class="text-muted">Belum ada dompet.</div>
            <?php else: ?>
                <table class="table table-striped align-middle">
                    <thead>
                        <tr><th>Nama</th><th>Saldo</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dompetList as $d): ?>
                        <tr>
                            <td><?= h($d['nama']) ?></td>
                            <td><?= formatRupiah((int)$d['saldo']) ?></td>
                            <td>
                                <form method="POST" action="" class="d-inline me-2" onsubmit="return confirm('Ubah nama dompet ini?')">
                                    <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                                    <input type="text" name="nama" value="<?= h($d['nama']) ?>" class="form-control form-control-sm d-inline-block" style="width:140px">
                                    <button type="submit" class="btn btn-sm btn-outline-primary">Ubah</button>
                                </form>
                                <form method="POST" action="" class="d-inline" onsubmit="return confirm('Hapus dompet ini? Saldo harus 0 dan tidak ada transaksi yang merujuk.')">
                                    <?php include __DIR__ . '/../includes/csrf-field.php'; ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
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
