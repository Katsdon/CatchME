<?php
// functions.php — formatting and escaping helpers
declare(strict_types=1);

function formatRupiah(int $jumlah): string
{
    return 'Rp ' . number_format($jumlah, 0, ',', '.');
}

function tipeLabel(string $tipe): string
{
    return $tipe === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran';
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
