<?php
// dashboard/index.php — High-end financial dashboard
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

requireLogin();

$userId = (int)$_SESSION['user_id'];

// total pemasukan & pengeluaran (all time, semua dompet user)
$s = pdo()->prepare('SELECT
    SUM(CASE WHEN tipe = "pemasukan" THEN jumlah ELSE 0 END) AS totalMasuk,
    SUM(CASE WHEN tipe = "pengeluaran" THEN jumlah ELSE 0 END) AS totalKeluar
    FROM transaksi WHERE user_id = ?');
$s->execute([$userId]);
$ringkasan = $s->fetch();
$totalMasuk = (int)($ringkasan['totalMasuk'] ?? 0);
$totalKeluar = (int)($ringkasan['totalKeluar'] ?? 0);
$saldo = $totalMasuk - $totalKeluar;

// saldo per dompet
$s = pdo()->prepare('SELECT nama, saldo FROM dompet WHERE user_id = ? ORDER BY nama');
$s->execute([$userId]);
$dompetSaldoList = $s->fetchAll();

// transaksi terbaru
$s = pdo()->prepare('SELECT t.tanggal, d.nama AS dompet, k.nama AS kategori, t.tipe, t.jumlah, t.catatan
    FROM transaksi t
    JOIN dompet d ON d.id = t.dompet_id
    JOIN kategori k ON k.id = t.kategori_id
    WHERE t.user_id = ?
    ORDER BY t.tanggal DESC, t.id DESC LIMIT 10');
$s->execute([$userId]);
$transaksiTerbaru = $s->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="container-fluid px-0">
    <?php include __DIR__ . '/../includes/flash.php'; ?>
    <!-- Header banner -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">01 / Financial Position & Ledger</h1>
            <p class="text-muted small mb-0">Overview of all vaults, liquidity flows, and categorised allocations.</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/transaksi/index.php" class="btn btn-primary btn-sm">+ New Entry</a>
        </div>
    </div>

    <!-- 3 Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card p-3 h-100">
                <span class="text-xs text-muted font-mono mb-2 d-block">01.1 / NET BALANCE [IDR]</span>
                <div class="h3 fw-bold font-mono text-stone-900 mb-1"><?= formatRupiah($saldo) ?></div>
                <span class="text-xs text-emerald-600 font-mono">LIQUIDITY SECURE</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 h-100">
                <span class="text-xs text-muted font-mono mb-2 d-block">01.2 / TOTAL INFLOWS</span>
                <div class="h3 fw-bold font-mono text-emerald-700 mb-1"><?= formatRupiah($totalMasuk) ?></div>
                <span class="text-xs text-stone-500 font-mono">ALL-TIME REVENUE</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-3 h-100">
                <span class="text-xs text-muted font-mono mb-2 d-block">01.3 / TOTAL OUTFLOWS</span>
                <div class="h3 fw-bold font-mono text-red-600 mb-1"><?= formatRupiah($totalKeluar) ?></div>
                <span class="text-xs text-stone-500 font-mono">ALL-TIME EXPENDITURE</span>
            </div>
        </div>
    </div>

    <!-- Chart & Vaults Row -->
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title h6 fw-bold mb-0">02 / INFLOWS VS OUTFLOWS PROPORTION</h5>
                    <span class="font-mono text-xs text-muted">ALL DOMPETS</span>
                </div>
                <?php if ($totalMasuk === 0 && $totalKeluar === 0): ?>
                    <div class="text-muted text-center py-5 font-mono text-sm">NO TRANSACTIONS RECORDED YET.</div>
                <?php else: ?>
                    <div style="max-height: 260px; display: flex; justify-content: center;">
                        <canvas id="donutChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card p-4 h-100">
                <h5 class="card-title h6 fw-bold mb-3">03 / VAULT BALANCES (DOMPET)</h5>
                <?php if (empty($dompetSaldoList)): ?>
                    <div class="text-muted font-mono text-sm">NO VAULTS INITIALIZED.</div>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($dompetSaldoList as $dp): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <span class="fw-medium text-stone-800"><?= h($dp['nama']) ?></span>
                            <span class="font-mono fw-bold text-stone-900"><?= formatRupiah((int)$dp['saldo']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="mt-3 pt-2">
                    <a href="<?= BASE_URL ?>/dompet/index.php" class="text-xs text-stone-600 hover:text-stone-950 font-mono text-decoration-none">Manage Vaults →</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Entries Table -->
    <div class="card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="card-title h6 fw-bold mb-0">04 / RECENT ENTRIES [LEDGER]</h5>
            <a href="<?= BASE_URL ?>/transaksi/index.php" class="text-xs text-stone-600 hover:text-stone-950 font-mono text-decoration-none">View All →</a>
        </div>
        <?php if (empty($transaksiTerbaru)): ?>
            <div class="text-muted font-mono text-sm py-3">No recent entries found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-borderless align-middle mb-0">
                    <thead>
                        <tr class="text-xs text-muted font-mono border-bottom">
                            <th>DATE</th>
                            <th>VAULT</th>
                            <th>CATEGORY</th>
                            <th>TYPE</th>
                            <th class="text-end">AMOUNT</th>
                        </tr>
                    </thead>
                    <tbody class="font-mono text-sm">
                        <?php foreach ($transaksiTerbaru as $t): ?>
                        <tr class="border-bottom border-stone-100">
                            <td class="text-stone-600"><?= h($t['tanggal']) ?></td>
                            <td class="fw-medium text-stone-900"><?= h($t['dompet']) ?></td>
                            <td class="text-stone-700"><?= h($t['kategori']) ?></td>
                            <td>
                                <span class="badge <?= $t['tipe'] === 'pemasukan' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' ?> font-mono text-xs">
                                    <?= strtoupper(tipeLabel($t['tipe'])) ?>
                                </span>
                            </td>
                            <td class="text-end fw-bold <?= $t['tipe'] === 'pemasukan' ? 'text-emerald-700' : 'text-red-600' ?>">
                                <?= ($t['tipe'] === 'pemasukan' ? '+' : '-') . formatRupiah((int)$t['jumlah']) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
<?php if ($totalMasuk !== 0 || $totalKeluar !== 0): ?>
const ctx = document.getElementById('donutChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Pemasukan', 'Pengeluaran'],
        datasets: [{
            data: [<?= $totalMasuk ?>, <?= $totalKeluar ?>],
            backgroundColor: ['#059669', '#dc2626'],
            borderWidth: 0,
            hoverOffset: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { font: { family: 'Plus Jakarta Sans', weight: 500 } } },
            title: { display: false }
        }
    }
});
<?php endif; ?>
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>