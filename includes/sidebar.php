<div class="d-flex flex-column h-100">
    <div class="d-lg-none d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <span class="brand-title">CATCH • ME</span>
        <button class="btn btn-sm btn-outline-secondary" onclick="document.querySelector('.sidebar').classList.toggle('open')">✕</button>
    </div>
    <ul class="nav flex-column flex-grow-1">
        <li class="nav-item">
            <a class="nav-link <?= basename($_SERVER['SCRIPT_NAME']) === 'index.php' && strpos($_SERVER['REQUEST_URI'], 'dashboard') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>/dashboard/index.php">
                01 / Ledger Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['SCRIPT_NAME'], 'transaksi') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>/transaksi/index.php">
                02 / Entries & Flow
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['SCRIPT_NAME'], 'kategori') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>/kategori/index.php">
                03 / Categories
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['SCRIPT_NAME'], 'dompet') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>/dompet/index.php">
                04 / Vaults & Dompet
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= strpos($_SERVER['SCRIPT_NAME'], 'profil') !== false ? 'active' : '' ?>" href="<?= BASE_URL ?>/profil/index.php">
                05 / Preferences
            </a>
        </li>
    </ul>
    <div class="pt-3 border-top mt-auto">
        <a class="nav-link text-danger d-flex align-items-center gap-2" href="<?= BASE_URL ?>/auth/logout.php">
            <span>⎋ Terminate Session</span>
        </a>
    </div>
</div>
