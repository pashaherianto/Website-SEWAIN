<?php use App\Helper as H; ?>
</main>
<footer class="footer-sewain text-center py-3 small">&copy; <?= date('Y') ?> SEWAIN &mdash; Penyewaan barang dengan reservasi dan ketersediaan stok real-time.</footer>
<script src="<?= H::url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script>const BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= H::url('assets/js/app.js') ?>"></script>
</body>
</html>
