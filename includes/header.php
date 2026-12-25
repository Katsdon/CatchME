<?php
$isAuth = strpos($_SERVER['SCRIPT_NAME'], 'auth') !== false;
$scriptName = $_SERVER['SCRIPT_NAME'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= h(csrfToken()) ?>">
    <title>CatchME — Financial Terminal</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Tailwind CSS (via CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/gh/alpinejs/alpine@v3.x/dist/cdn.min.js"></script>
    <style>
        :root {
            --bg-parchment: #f7f5f0;
            --surface-card: #ffffff;
            --border-hairline: #e6e2d6;
            --text-main: #1c1917;
            --text-muted: #78716c;
            --accent-green: #059669;
            --accent-red: #dc2626;
            --shadow-soft: 0 4px 20px -2px rgba(28,25,23,0.06), 0 2px 6px -2px rgba(28,25,23,0.04);
            --shadow-hover: 0 12px 30px -6px rgba(28,25,23,0.1), 0 8px 12px -6px rgba(28,25,23,0.05);
        }
        html {
            scroll-behavior: smooth;
        }
        body {
            background-color: var(--bg-parchment);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.01em;
            padding-bottom: 5rem;
        }
        code, pre, .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        .form-select, .form-control {
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            border-color: var(--border-hairline);
            border-radius: 10px;
        }
        .form-select:focus, .form-control:focus {
            border-color: var(--text-main);
            box-shadow: 0 0 0 3px rgba(28,25,23,0.08);
        }
        /* Floating Pill Navbar (Desktop) with Auto-Shrink */
        .floating-pill-nav {
            position: fixed;
            top: 1.25rem;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1080;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--border-hairline);
            border-radius: 9999px;
            padding: 0.5rem 1rem;
            box-shadow: var(--shadow-soft);
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }
        .floating-pill-nav.shrunk {
            padding: 0.35rem 0.85rem;
            background: rgba(28, 25, 23, 0.92);
            color: #ffffff;
            box-shadow: 0 10px 25px -5px rgba(0,0,0,0.2);
        }
        .floating-pill-nav.shrunk .nav-links-wrap {
            max-width: 0;
            opacity: 0;
            overflow: hidden;
            margin: 0;
            padding: 0;
            transition: all 0.3s ease;
        }
        .floating-pill-nav:hover .nav-links-wrap,
        .floating-pill-nav:not(.shrunk) .nav-links-wrap {
            max-width: 600px;
            opacity: 1;
            transition: all 0.4s ease;
        }
        .pill-brand {
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: 0.04em;
            text-decoration: none;
            color: var(--text-main);
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 0.4rem;
            transition: color 0.2s ease;
        }
        .floating-pill-nav.shrunk .pill-brand {
            color: #ffffff;
        }
        .pill-link {
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text-muted);
            text-decoration: none;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .pill-link:hover {
            color: var(--text-main);
            background: rgba(28, 25, 23, 0.05);
        }
        .pill-link.active {
            background: var(--text-main);
            color: #ffffff !important;
            font-weight: 600;
        }

        /* Mobile Bottom Tab Bar */
        .mobile-bottom-dock {
            position: fixed;
            bottom: 1rem;
            left: 1rem;
            right: 1rem;
            z-index: 1080;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--border-hairline);
            border-radius: 24px;
            padding: 0.5rem 0.75rem;
            box-shadow: 0 10px 30px rgba(28,25,23,0.12);
            display: flex;
            justify-content: space-around;
            align-items: center;
        }
        .mobile-tab-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: var(--text-muted);
            font-size: 0.7rem;
            font-weight: 500;
            padding: 0.3rem 0.5rem;
            border-radius: 12px;
            transition: all 0.2s ease;
        }
        .mobile-tab-item.active {
            color: var(--text-main);
            background: rgba(28, 25, 23, 0.08);
            font-weight: 700;
        }
        .mobile-tab-item span {
            margin-top: 2px;
        }

        /* Soft 3D Tactile Cards */
        .card, .terminal-card {
            background: var(--surface-card);
            border: 1px solid var(--border-hairline);
            border-radius: 14px;
            box-shadow: var(--shadow-soft);
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
        }
        .btn-primary {
            background: var(--text-main);
            border: 1px solid var(--text-main);
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .btn-primary:hover {
            background: #292524;
            border-color: #292524;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(28,25,23,0.15);
        }
    </style>
</head>
<body>

<?php if (!$isAuth): ?>
<!-- Floating Pill Navbar (Desktop) -->
<nav class="floating-pill-nav d-none d-lg-flex" id="floatingNav">
    <a href="<?= BASE_URL ?>/dashboard/index.php" class="pill-brand">
        <span>✦</span> CATCHME
    </a>
    <div class="nav-links-wrap d-flex align-items-center gap-1">
        <a href="<?= BASE_URL ?>/dashboard/index.php" class="pill-link <?= strpos($scriptName, 'dashboard') !== false ? 'active' : '' ?>">Dashboard</a>
        <a href="<?= BASE_URL ?>/transaksi/index.php" class="pill-link <?= strpos($scriptName, 'transaksi') !== false ? 'active' : '' ?>">Transaksi</a>
        <a href="<?= BASE_URL ?>/kategori/index.php" class="pill-link <?= strpos($scriptName, 'kategori') !== false ? 'active' : '' ?>">Kategori</a>
        <a href="<?= BASE_URL ?>/dompet/index.php" class="pill-link <?= strpos($scriptName, 'dompet') !== false ? 'active' : '' ?>">Dompet</a>
        <a href="<?= BASE_URL ?>/profil/index.php" class="pill-link <?= strpos($scriptName, 'profil') !== false ? 'active' : '' ?>">Profil</a>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="pill-link text-danger">Keluar</a>
    </div>
</nav>

<!-- Mobile Bottom Tab Bar -->
<nav class="mobile-bottom-dock d-lg-none">
    <a href="<?= BASE_URL ?>/dashboard/index.php" class="mobile-tab-item <?= strpos($scriptName, 'dashboard') !== false ? 'active' : '' ?>">
        📊 <span>Dashboard</span>
    </a>
    <a href="<?= BASE_URL ?>/transaksi/index.php" class="mobile-tab-item <?= strpos($scriptName, 'transaksi') !== false ? 'active' : '' ?>">
        💸 <span>Transaksi</span>
    </a>
    <a href="<?= BASE_URL ?>/kategori/index.php" class="mobile-tab-item <?= strpos($scriptName, 'kategori') !== false ? 'active' : '' ?>">
        🗂️ <span>Kategori</span>
    </a>
    <a href="<?= BASE_URL ?>/dompet/index.php" class="mobile-tab-item <?= strpos($scriptName, 'dompet') !== false ? 'active' : '' ?>">
        💳 <span>Dompet</span>
    </a>
    <a href="<?= BASE_URL ?>/profil/index.php" class="mobile-tab-item <?= strpos($scriptName, 'profil') !== false ? 'active' : '' ?>">
        ⚙️ <span>Profil</span>
    </a>
</nav>
<?php endif; ?>

<main class="container py-5 mt-3" style="max-width: 1200px;">
    <?php if ($isAuth): ?>
        <div class="text-center mb-4">
            <span class="brand-title h4">✦ CATCH • ME FINANCIAL TERMINAL</span>
        </div>
    <?php endif; ?>

<script>
// Floating Pill Navbar: Auto-shrink on scroll, expand on hover or scroll to top
const nav = document.getElementById('floatingNav');

if (nav) {
    window.addEventListener('scroll', () => {
        if (window.scrollY > 40) {
            nav.classList.add('shrunk');
        } else {
            nav.classList.remove('shrunk');
        }
    });

    nav.addEventListener('mouseenter', () => {
        nav.classList.remove('shrunk');
    });
}
</script>
