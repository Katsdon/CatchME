<?php
// transaksi/delete.php — POST hapus transaksi + kembalikan saldo dompet
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/saldo.php';

requireLogin();

$userId = (int)$_SESSION['user_id'];
$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValid($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        die('Token CSRF tidak valid.');
    }

    $id = (int)($_POST['id'] ?? 0);

    if ($id <= 0) {
        $errors[] = 'Transaksi tidak valid.';
    }

    $old = null;
    if ($errors === [] && $id > 0) {
        $s = pdo()->prepare('SELECT id, dompet_id, tipe, jumlah FROM transaksi WHERE id = ? AND user_id = ? LIMIT 1');
        $s->execute([$id, $userId]);
        $old = $s->fetch();
        if ($old === false) {
            $errors[] = 'Transaksi tidak ditemukan atau bukan milik Anda.';
        }
    }

    if ($errors === [] && $old !== false) {
        pdo()->beginTransaction();
        try {
            $oldDompetId = (int)$old['dompet_id'];
            $oldTipe = $old['tipe'];
            $oldJumlah = (int)$old['jumlah'];

            $s = pdo()->prepare('SELECT saldo FROM dompet WHERE id = ? LIMIT 1');
            $s->execute([$oldDompetId]);
            $oldSaldo = (int)$s->fetchColumn();
            $balik = saldoReverse($oldSaldo, $oldJumlah, $oldTipe);
            pdo()->prepare('UPDATE dompet SET saldo = ? WHERE id = ? AND user_id = ?')
                ->execute([$balik, $oldDompetId, $userId]);

            pdo()->prepare('DELETE FROM transaksi WHERE id = ? AND user_id = ?')
                ->execute([$id, $userId]);

            pdo()->commit();
            $success = 'Transaksi berhasil dihapus.';
        } catch (Throwable $e) {
            pdo()->rollBack();
            $errors[] = 'Gagal menghapus transaksi.';
        }
    }

    if ($success !== null || $errors !== []) {
        if ($success !== null) { flashSet('success', $success); }
        foreach ($errors as $e) { flashSet('error', $e); }
        header('Location: ' . BASE_URL . '/transaksi/index.php');
        exit;
    }
}
header('Location: ' . BASE_URL . '/transaksi/index.php');
exit;
