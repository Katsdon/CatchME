<?php
// includes/flash.php — render one-off success/error alerts with auto-dismiss
$flashKey = null;
$flashMsg = null;
foreach ((array)($_SESSION['flash'] ?? []) as $k => $v) {
    $flashKey = $k;
    $flashMsg = $v;
    unset($_SESSION['flash'][$k]);
    break;
}
if ($flashMsg === null) {
    return;
}
$class = $flashKey === 'success' ? 'alert-success' : 'alert-danger';
$alertId = 'flash-alert-' . uniqid();
?>
<div id="<?= $alertId ?>" class="alert <?= $class ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
    <?= h($flashMsg) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
</div>
<script>
setTimeout(function() {
    var alertEl = document.getElementById('<?= $alertId ?>');
    if (alertEl) {
        var bsAlert = new bootstrap.Alert(alertEl);
        bsAlert.close();
    }
}, 4000);
</script>
