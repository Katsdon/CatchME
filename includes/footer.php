<?php
$isAuth = strpos($_SERVER['SCRIPT_NAME'], 'auth') !== false;
?>
<?php if (!$isAuth): ?>
    </main>
</div>
<?php else: ?>
</main>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
</body>
</html>
