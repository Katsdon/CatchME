<?php
// transaksi/store.php — POST buat transaksi baru + update saldo dompet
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

    $tipe = $_POST['tipe'] ?? '';
    $jumlahRaw = $_POST['jumlah'] ?? '';
    $dompetId = (int)($_POST['dompet_id'] ?? 0);
    $kategoriId = (int)($_POST['kategori_id'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    if (!in_array($tipe, ['pemasukan', 'pengeluaran'], true)) {
        $errors[] = 'Tipe transaksi tidak valid.';
    }
    $jumlah = (float)$jumlahRaw;
    if ($jumlah <= 0) {
        $errors[] = 'Jumlah harus lebih dari 0.';
    }
    if ($dompetId <= 0) {
        $errors[] = 'Dompet wajib dipilih.';
    }
    if ($kategoriId <= 0) {
        $errors[] = 'Kategori wajib dipilih.';
    }
    if ($tanggal === '') {
        $errors[] = 'Tanggal wajib diisi.';
    }

    // kategori tipe harus cocok dengan tipe transaksi
    if ($errors === [] && $kategoriId > 0) {
        $s = pdo()->prepare('SELECT tipe FROM kategori WHERE id = ? AND user_id = ? LIMIT 1');
        $s->execute([$kategoriId, $userId]);
        $kt = $s->fetchColumn();
        if ($kt === false) {
            $errors[] = 'Kategori tidak valid.';
        } elseif ($kt !== $tipe) {
            $errors[] = 'Tipe kategori tidak sesuai dengan tipe transaksi.';
        }
    }
    // dompet milik user
    if ($errors === [] && $dompetId > 0) {
        $s = pdo()->prepare('SELECT id FROM dompet WHERE id = ? AND user_id = ? LIMIT 1');
        $s->execute([$dompetId, $userId]);
        if ($s->fetchColumn() === false) {
            $errors[] = 'Dompet tidak valid.';
        }
    }

    if ($errors === []) {
        pdo()->beginTransaction();
        try {
            $s = pdo()->prepare('INSERT INTO transaksi (user_id, dompet_id, kategori_id, tipe, jumlah, tanggal, catatan) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $s->execute([$userId, $dompetId, $kategoriId, $tipe, (int)$jumlah, $tanggal, $catatan]);

            // Fix: separate execute and fetchColumn
            $stmtDompet = pdo()->prepare('SELECT saldo FROM dompet WHERE id = ? LIMIT 1');
            $stmtDompet->execute([$dompetId]);
            $currentSaldo = (int)$stmtDompet->fetchColumn();

            $newSaldo = saldoApply($currentSaldo, (int)$jumlah, $tipe);
            pdo()->prepare('UPDATE dompet SET saldo = ? WHERE id = ? AND user_id = ?')
                ->execute([$newSaldo, $dompetId, $userId]);
            pdo()->commit();
            $success = 'Transaksi berhasil disimpan.';
        } catch (Throwable $e) {
            pdo()->rollBack();
            $errors[] = 'Gagal menyimpan transaksi: ' . $e->getMessage();
        }
    }
}

// redirect-after-post to avoid resubmit
if ($success !== null || $errors !== []) {
    if ($success !== null) { flashSet('success', $success); }
    foreach ($errors as $e) { flashSet('error', $e); }
    header('Location: ' . BASE_URL . '/transaksi/index.php');
    exit;
}
header('Location: ' . BASE_URL . '/transaksi/index.php');
exit;
