<?php
// profil/index.php — nama, email, logout
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

requireLogin();

$userId = (int)$_SESSION['user_id'];
$s = pdo()->prepare('SELECT nama, email, created_at FROM users WHERE id = ? LIMIT 1');
$s->execute([$userId]);
$user = $s->fetch();

include __DIR__ . '/../includes/header.php';
?>
<main class="container py-4">
    <?php include __DIR__ . '/../includes/flash.php'; ?>
    <div class="card">
        <div class="card-body">
            <h5 class="card-title">Profil</h5>
            <table class="table table-borderless">
                <tr><th style="width:35%">Nama</th><td><?= h($user['nama'] ?? '-') ?></td></tr>
                <tr><th>Email</th><td><?= h($user['email'] ?? '-') ?></td></tr>
                <tr><th>Daftar pada</th><td><?= h($user['created_at'] ?? '-') ?></td></tr>
            </table>
            <a href="../auth/logout.php" class="btn btn-danger">Keluar</a>
        </div>
    </div>
</main>
    <?php include __DIR__ . '/../includes/footer.php'; ?>