<?php
require __DIR__ . '/../includes/bootstrap.php';

use App\Auth;
use App\Pesanan;
use App\Helper as H;

Auth::wajib('admin');
$filter = $_GET['status'] ?? '';
$judul = 'Pantau Pesanan';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><h3 class="mb-0">Pantau Pesanan</h3>
    <form method="get"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">Semua status</option>
        <?php foreach (['menunggu_keputusan', 'menunggu_dibayar', 'siap_diserahkan', 'sedang_dipakai', 'menunggu_dikembalikan', 'selesai', 'ditolak'] as $s): ?>
            <option value="<?= $s ?>" <?= $filter === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option><?php endforeach; ?></select></form></div>
<div class="table-responsive card"><table class="table align-middle mb-0">
    <thead class="table-light"><tr><th>Kode</th><th>Barang</th><th>Pelanggan</th><th>Toko</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead><tbody>
    <?php foreach (Pesanan::semua($filter) as $p): ?>
        <tr><td class="small"><?= H::e($p['kode_pesanan']) ?></td><td><?= H::e($p['nama_barang']) ?> &times; <?= $p['jumlah'] ?></td><td><?= H::e($p['nama_pelanggan']) ?></td><td><?= H::e($p['nama_toko']) ?></td>
            <td class="small"><?= H::tgl($p['tgl_mulai']) ?> &ndash; <?= H::tgl($p['tgl_selesai']) ?></td><td><?= H::rupiah($p['total_harga']) ?></td><td><?= H::status($p['status_pesanan']) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
