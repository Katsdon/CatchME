<?php
// transaksi/saldo.php — saldo application & reversal (shared by store/update/delete)
declare(strict_types=1);

// saldoApply: current dompet saldo + effect of a transaksi of given tipe/jumlah.
// pemasukan adds, pengeluaran subtracts.
function saldoApply(int $saldoLama, int $jumlah, string $tipe): int
{
    return $tipe === 'pemasukan' ? $saldoLama + $jumlah : $saldoLama - $jumlah;
}

// saldoReverse: undo a previously applied transaksi (inverse of saldoApply).
function saldoReverse(int $saldoLama, int $jumlah, string $tipe): int
{
    return $tipe === 'pemasukan' ? $saldoLama - $jumlah : $saldoLama + $jumlah;
}

// dompetSaldo(int $dompetId): read-only helper to fetch a dompet's current saldo.
function dompetSaldo(int $dompetId): int
{
    $s = pdo()->prepare('SELECT saldo FROM dompet WHERE id = ? LIMIT 1');
    $s->execute([$dompetId]);
    $row = $s->fetch();
    return $row === false ? 0 : (int)$row['saldo'];
}
