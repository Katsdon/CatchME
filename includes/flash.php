<?php
// includes/flash.php — render one-off success/error alerts
$flashKey = null;
$flashMsg = null;
foreach ((array)($_SESSION['flash'] ?? []) as $k => $v) {
    $flashKey = $k;
    $flashMsg = $v;
    break;
}
if ($flashMsg === null) {
    return;
}
$class = $flashKey === 'success' ? 'alert-success' : 'alert-danger';
?>
<div class="alert <?= $class ?> alert-dismissible fade show" role="alert">
    <?= h($flashMsg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
