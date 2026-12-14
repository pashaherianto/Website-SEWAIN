<?php
require __DIR__ . '/../includes/bootstrap.php';

use App\Auth;
use App\Log;
use App\Helper as H;

Auth::wajib('admin');
$judul = 'Jejak Aktivitas';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Jejak Aktivitas</h3>
<div class="table-responsive card"><table class="table table-sm align-middle mb-0">
    <thead class="table-light"><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Tabel</th><th>Keterangan</th></tr></thead><tbody>
    <?php foreach (Log::terbaru(100) as $l): ?>
        <tr><td class="small text-nowrap"><?= H::tgl($l['created_at'], true) ?></td><td><?= H::e($l['nama'] ?? '-') ?> <span class="badge text-bg-light border"><?= H::e($l['role'] ?? '') ?></span></td>
            <td><code><?= H::e($l['aksi']) ?></code></td><td><?= H::e($l['tabel_terkait']) ?> #<?= $l['id_terkait'] ?></td><td class="small"><?= H::e($l['keterangan']) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
