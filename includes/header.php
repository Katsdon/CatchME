<?php
$isAuth = strpos($_SERVER['SCRIPT_NAME'], 'auth') !== false;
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
            --accent-blue: #2563eb;
            --shadow-soft: 0 4px 16px -2px rgba(28,25,23,0.05), 0 2px 4px -2px rgba(28,25,23,0.04);
            --shadow-hover: 0 10px 25px -5px rgba(28,25,23,0.08), 0 8px 10px -6px rgba(28,25,23,0.04);
        }
        body {
            background-color: var(--bg-parchment);
            color: var(--text-main);
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: -0.01em;
        }
        code, pre, .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
        /* Top terminal bar */
        .terminal-nav {
            background: #ffffff;
            border-bottom: 1px solid var(--border-hairline);
            padding: 0.75rem 1.5rem;
        }
        .brand-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700;
            letter-spacing: 0.05em;
            color: var(--text-main);
            font-size: 1.1rem;
        }
        /* Soft 3D Tactile Cards */
        .card, .terminal-card {
            background: var(--surface-card);
            border: 1px solid var(--border-hairline);
            border-radius: 12px;
            box-shadow: var(--shadow-soft);
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .card:hover {
            box-shadow: var(--shadow-hover);
            transform: translateY(-2px);
        }
        /* Sidebar styling */
        .sidebar {
            width: 280px;
            background: #ffffff;
            border-right: 1px solid var(--border-hairline);
            min-height: calc(100vh - 61px);
        }
        .sidebar .nav-link {
            color: var(--text-muted);
            font-weight: 500;
            border-radius: 8px;
            padding: 0.65rem 1rem;
            margin-bottom: 0.25rem;
            transition: all 0.2s ease;
        }
        .sidebar .nav-link:hover {
            color: var(--text-main);
            background: var(--bg-parchment);
        }
        .sidebar .nav-link.active {
            color: #ffffff !important;
            background: var(--text-main);
            font-weight: 600;
            box-shadow: 0 4px 12px rgba(28,25,23,0.15);
        }
        /* Tactile buttons */
        .btn-primary {
            background: var(--text-main);
            border: 1px solid var(--text-main);
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .btn-primary:hover {
            background: #292524;
            border-color: #292524;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(28,25,23,0.15);
        }
        .btn-outline-secondary {
            border-color: var(--border-hairline);
            color: var(--text-main);
            border-radius: 8px;
            font-weight: 500;
        }
        .btn-outline-secondary:hover {
            background: var(--bg-parchment);
            border-color: var(--text-muted);
            color: var(--text-main);
        }
        @media (max-width: 767.98px) {
            .sidebar {
                position: fixed;
                top: 0; left: 0; bottom: 0;
                width: 280px;
                transform: translateX(-100%);
                transition: transform 0.25s ease;
                z-index: 1050;
                background: #ffffff;
                box-shadow: 10px 0 30px rgba(0,0,0,0.1);
            }
            .sidebar.open { transform: translateX(0); }
        }
    </style>
</head>
<body>

<header class="terminal-nav d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-3">
        <span class="brand-title">✦ CATCH • ME</span>
        <span class="text-muted small font-mono d-none d-md-inline">SYSTEM / ACTIVE — <?= date('Y.m.d') ?> — <?= $isAuth ? 'AUTHENTICATION' : h($_SESSION['nama'] ?? 'FINANCIAL VAULT') ?></span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-emerald-100 text-emerald-800 font-mono text-xs px-2 py-1 rounded-full border border-emerald-200">AUTO-SYNC [ON]</span>
        <?php if (!$isAuth): ?>
        <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" onclick="document.getElementById('mobileSidebar').classList.toggle('open')">☰ Menu</button>
        <?php endif; ?>
    </div>
</header>

<?php if ($isAuth): ?>
<main class="container py-5">
    <?php if (isset($_SESSION['flash']) && !empty($_SESSION['flash'])): ?>
        <?php include __DIR__ . '/flash.php'; ?>
    <?php endif; ?>
<?php else: ?>
<div class="row g-0">
    <aside class="sidebar p-3 d-none d-lg-block">
        <?php include __DIR__ . '/sidebar.php'; ?>
    </aside>
    <!-- mobile drawer helper -->
    <div class="sidebar d-lg-none position-fixed top-0 start-0 bottom-0 p-3 shadow-lg" id="mobileSidebar" style="z-index: 1060; transform: translateX(-100%); transition: transform 0.25s ease;">
        <?php include __DIR__ . '/sidebar.php'; ?>
    </div>

    <main class="col p-4" style="min-height: calc(100vh - 61px);">
        <?php if (isset($_SESSION['flash']) && !empty($_SESSION['flash'])): ?>
            <?php include __DIR__ . '/flash.php'; ?>
        <?php endif; ?>
<?php endif; ?>
