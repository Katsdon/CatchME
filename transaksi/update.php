<?php
// transaksi/update.php — POST ubah transaksi dengan pembalikan saldo dompet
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
    $tipe = $_POST['tipe'] ?? '';
    $jumlahRaw = $_POST['jumlah'] ?? '';
    $dompetId = (int)($_POST['dompet_id'] ?? 0);
    $kategoriId = (int)($_POST['kategori_id'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? '';
    $catatan = trim($_POST['catatan'] ?? '');

    if ($id <= 0) {
        $errors[] = 'Transaksi tidak valid.';
    }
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

    // ambil transaksi lama (milik user ini) untuk pembalikan
    $old = null;
    if ($errors === [] && $id > 0) {
        $s = pdo()->prepare('SELECT id, dompet_id, kategori_id, tipe, jumlah FROM transaksi WHERE id = ? AND user_id = ? LIMIT 1');
        $s->execute([$id, $userId]);
        $old = $s->fetch();
        if ($old === false) {
            $errors[] = 'Transaksi tidak ditemukan atau bukan milik Anda.';
        }
    }
    // kategori tipe cocok & milik user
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
    // dompet baru milik user
    if ($errors === [] && $dompetId > 0) {
        $s = pdo()->prepare('SELECT id FROM dompet WHERE id = ? AND user_id = ? LIMIT 1');
        $s->execute([$dompetId, $userId]);
        if ($s->fetchColumn() === false) {
            $errors[] = 'Dompet tidak valid.';
        }
    }

    if ($errors === [] && $old !== false) {
        pdo()->beginTransaction();
        try {
            $oldDompetId = (int)$old['dompet_id'];
            $oldTipe = $old['tipe'];
            $oldJumlah = (int)$old['jumlah'];
            $newDompetId = $dompetId;
            $newJumlah = (int)$jumlah;

            // 1. balik saldo dompet lama
            $s = pdo()->prepare('SELECT saldo FROM dompet WHERE id = ? LIMIT 1');
            $s->execute([$oldDompetId]);
            $oldSaldo = (int)$s->fetchColumn();
            $balik = saldoReverse($oldSaldo, $oldJumlah, $oldTipe);
            pdo()->prepare('UPDATE dompet SET saldo = ? WHERE id = ? AND user_id = ?')
                ->execute([$balik, $oldDompetId, $userId]);

            // 2. terapkan saldo baru ke dompet tujuan (bisa sama atau berbeda)
            $s = pdo()->prepare('SELECT saldo FROM dompet WHERE id = ? LIMIT 1');
            $s->execute([$newDompetId]);
            $newSaldo = (int)$s->fetchColumn();
            $terapkan = saldoApply($newSaldo, $newJumlah, $tipe);
            pdo()->prepare('UPDATE dompet SET saldo = ? WHERE id = ? AND user_id = ?')
                ->execute([$terapkan, $newDompetId, $userId]);

            // 3. update baris transaksi
            pdo()->prepare('UPDATE transaksi SET dompet_id=?, kategori_id=?, tipe=?, jumlah=?, tanggal=?, catatan=? WHERE id=? AND user_id=?')
                ->execute([$newDompetId, $kategoriId, $tipe, $newJumlah, $tanggal, $catatan, $id, $userId]);

            pdo()->commit();
            $success = 'Transaksi berhasil diperbarui.';
        } catch (Throwable $e) {
            pdo()->rollBack();
            $errors[] = 'Gagal memperbarui transaksi.';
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
