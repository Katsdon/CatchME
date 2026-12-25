<?php
// tests/self-check.php — TDD assertion checks for config/helpers
error_reporting(E_ALL);
ini_set('display_errors', '1');

require 'functions.php';

assert(formatRupiah(1000000) === 'Rp 1.000.000', formatRupiah(1000000));
assert(formatRupiah(0) === 'Rp 0', formatRupiah(0));
assert(tipeLabel('pemasukan') === 'Pemasukan');
assert(tipeLabel('pengeluaran') === 'Pengeluaran');
assert(h('<script>') === '&lt;script&gt;');

// --- Auth (Task 2) ---
require 'auth/register.php';
require 'auth/login.php';
require 'auth/logout.php';

$_SESSION['csrf_token'] = 'selftest-csrf';

$result = register([
    'nama' => 'Self Test',
    'email' => 'selftest@example.com',
    'password' => 'secret123',
    'csrf_token' => 'selftest-csrf',
]);
assert($result['ok'] === true, json_encode($result));

$s = pdo()->prepare('SELECT * FROM users WHERE email=?');
$s->execute(['selftest@example.com']);
$user = $s->fetch();
assert($user !== false, 'user not inserted');
assert(password_verify('secret123', $user['password_hash']), 'password hash not verifiable');

$s = pdo()->prepare("SELECT COUNT(*) FROM dompet WHERE user_id=?");
$s->execute([$user['id']]);
$dompet = (int) $s->fetchColumn();
assert($dompet === 1, 'seed dompet count: '.$dompet);

$s = pdo()->prepare("SELECT COUNT(*) FROM kategori WHERE user_id=?");
$s->execute([$user['id']]);
$kategori = (int) $s->fetchColumn();
assert($kategori === 3, 'seed kategori count: '.$kategori);

$s = pdo()->prepare("SELECT tipe FROM kategori WHERE user_id=? AND nama='Gaji'");
$s->execute([$user['id']]);
$katTipe = $s->fetchColumn();
assert($katTipe === 'pemasukan', 'Gaji tipe: '.$katTipe);

// login with correct password
$lr = login(['email' => 'selftest@example.com', 'password' => 'secret123']);
assert($lr['ok'] === true, json_encode($lr));
assert($_SESSION['user_id'] === (int)$user['id'], 'session user_id not set');

// login with wrong password
$wr = login(['email' => 'selftest@example.com', 'password' => 'salah']);
assert($wr['ok'] === false, 'wrong password should be rejected');

// --- Dompet (Task 4) ---
require 'dompet/index.php';
$_SESSION['user_id'] = 999999;

$s = pdo()->prepare("INSERT IGNORE INTO users (id,nama,email,password_hash) VALUES (999999,'U9','u9@example.com','x')");
$s->execute();
$s = pdo()->prepare("DELETE FROM dompet WHERE user_id=999999");
$s->execute();

$s = pdo()->prepare("INSERT INTO dompet (user_id, nama, saldo) VALUES (?, 'Dompet Awal', 0)");
$s->execute([999999]);
$dompetId = (int) pdo()->lastInsertId();

$r = dompetCreate(999999, 'BCA');
assert($r['ok'] === true, json_encode($r));

$list = dompetList(999999);
$hasBca = false;
foreach ($list as $d) {
    if ($d['nama'] === 'BCA') { $hasBca = true; assert((int)$d['saldo'] === 0, 'new dompet saldo not 0'); }
}
assert($hasBca === true, 'BCA dompet not in list');

$r = dompetUpdate($dompetId, 999999, 'Dompet Awal Edit');
assert($r['ok'] === true, 'update should succeed');
$s = pdo()->prepare("SELECT nama FROM dompet WHERE id=? AND user_id=?");
$s->execute([$dompetId, 999999]);
assert($s->fetchColumn() === 'Dompet Awal Edit', 'edit not persisted');

$r = dompetDelete($dompetId, 999999);
assert($r['ok'] === true, 'delete empty dompet should succeed');
$s = pdo()->prepare("SELECT COUNT(*) FROM dompet WHERE id=? AND user_id=?");
$s->execute([$dompetId, 999999]);
assert((int)$s->fetchColumn() === 0, 'dompet not deleted');

$s = pdo()->prepare("INSERT INTO dompet (user_id, nama, saldo) VALUES (?, 'Terpakai', 0)");
$s->execute([999999]);
$usedId = (int) pdo()->lastInsertId();
$s = pdo()->prepare("INSERT INTO kategori (user_id,nama,tipe) VALUES (?, 'K','pengeluaran')");
$s->execute([999999]);
$kid = (int) pdo()->lastInsertId();
$s = pdo()->prepare("INSERT INTO transaksi (user_id,dompet_id,kategori_id,tipe,jumlah,tanggal,catatan) VALUES (?,?,?,?,?,'2026-01-01','c')");
$s->execute([999999, $usedId, $kid, 'pengeluaran', 5000]);
$r = dompetDelete($usedId, 999999);
assert($r['ok'] === false, 'delete dompet with transaksi should be blocked');
$s = pdo()->prepare("SELECT COUNT(*) FROM dompet WHERE id=?");
$s->execute([$usedId]);
assert((int)$s->fetchColumn() === 1, 'restricted dompet should still exist');

$s = pdo()->prepare("DELETE FROM transaksi WHERE user_id=999999");
$s->execute();
$s = pdo()->prepare("DELETE FROM dompet WHERE user_id=999999");
$s->execute();
$s = pdo()->prepare("DELETE FROM kategori WHERE user_id=999999");
$s->execute();
$s = pdo()->prepare("DELETE FROM users WHERE id=999999");
$s->execute();

// --- Kategori (Task 5) ---
require 'kategori/index.php';
$_SESSION['user_id'] = 999999;

$s = pdo()->prepare("INSERT IGNORE INTO users (id,nama,email,password_hash) VALUES (999999,'U9','u9@example.com','x')");
$s->execute();
$s = pdo()->prepare("DELETE FROM kategori WHERE user_id=999999");
$s->execute();

$r = kategoriCreate(999999, 'Gaji Lembur', 'pemasukan');
assert($r['ok'] === true, json_encode($r));
$r = kategoriCreate(999999, 'Makanan Harian', 'pengeluaran');
assert($r['ok'] === true, json_encode($r));
$r = kategoriCreate(999999, '', 'pemasukan');
assert($r['ok'] === false, 'empty nama should be rejected');
$r = kategoriCreate(999999, 'X', 'invalid');
assert($r['ok'] === false, 'invalid tipe should be rejected');

$list = kategoriList(999999);
$found = false;
foreach ($list as $k) {
    if ($k['nama'] === 'Gaji Lembur') { $found = true; assert($k['tipe'] === 'pemasukan', 'tipe mismatch'); }
}
assert($found === true, 'kategori not in list');

$s = pdo()->prepare("SELECT id FROM kategori WHERE nama='Makanan Harian' AND user_id=999999");
$s->execute();
$katId = (int) $s->fetchColumn();
$r = kategoriUpdate($katId, 999999, 'Makanan Utama', 'pengeluaran');
assert($r['ok'] === true, 'update should succeed');
$s = pdo()->prepare("SELECT tipe FROM kategori WHERE id=? AND user_id=?");
$s->execute([$katId, 999999]);
assert($s->fetchColumn() === 'pengeluaran', 'update not persisted');

// delete empty kategori OK
$r = kategoriDelete($katId, 999999);
assert($r['ok'] === true, 'delete empty kategori should succeed');
$s = pdo()->prepare("SELECT COUNT(*) FROM kategori WHERE id=? AND user_id=?");
$s->execute([$katId, 999999]);
assert((int)$s->fetchColumn() === 0, 'kategori not deleted');

// delete restricted (kategori with transaksi)
$s = pdo()->prepare("INSERT INTO kategori (user_id,nama,tipe) VALUES (999999,'Terpakai','pengeluaran')");
$s->execute();
$usedId = (int) pdo()->lastInsertId();
$s = pdo()->prepare("INSERT INTO dompet (user_id,nama,saldo) VALUES (999999,'D',0)");
$s->execute();
$s = pdo()->prepare("INSERT INTO transaksi (user_id,dompet_id,kategori_id,tipe,jumlah,tanggal,catatan) VALUES (999999,(SELECT id FROM dompet WHERE user_id=999999 LIMIT 1),?,?,?,'2026-01-01','c')");
$s->execute([$usedId, 'pengeluaran', 5000]);
$r = kategoriDelete($usedId, 999999);
assert($r['ok'] === false, 'delete kategori with transaksi should be blocked');
$s = pdo()->prepare("SELECT COUNT(*) FROM kategori WHERE id=?");
$s->execute([$usedId]);
assert((int)$s->fetchColumn() === 1, 'restricted kategori should still exist');

$s = pdo()->prepare("DELETE FROM transaksi WHERE user_id=999999");
$s->execute();
$s = pdo()->prepare("DELETE FROM dompet WHERE user_id=999999");
$s->execute();
$s = pdo()->prepare("DELETE FROM kategori WHERE user_id=999999");
$s->execute();
$s = pdo()->prepare("DELETE FROM users WHERE id=999999");
$s->execute();

// --- Transaksi reversal (Task 6) ---
require 'transaksi/saldo.php';

assert(saldoApply(1000, 100000, 'pemasukan') === 101000, 'apply pemasukan adds');
assert(saldoApply(100000, 30000, 'pengeluaran') === 70000, 'apply pengeluaran subtracts');
assert(saldoReverse(101000, 100000, 'pemasukan') === 1000, 'reverse pemasukan undoes');
assert(saldoReverse(70000, 30000, 'pengeluaran') === 100000, 'reverse pengeluaran undoes');

// logout
logout();
assert(empty($_SESSION), 'session not destroyed on logout');

// cleanup
$s = pdo()->prepare("DELETE FROM transaksi WHERE user_id=?");
$s->execute([$user['id']]);
$s = pdo()->prepare("DELETE FROM dompet WHERE user_id=?");
$s->execute([$user['id']]);
$s = pdo()->prepare("DELETE FROM kategori WHERE user_id=?");
$s->execute([$user['id']]);
$s = pdo()->prepare("DELETE FROM users WHERE email=?");
$s->execute(['selftest@example.com']);

echo "All assertions passed.\n";