<?php
require __DIR__ . '/../includes/bootstrap.php';

use App\Auth;
use App\Laporan;
use App\Helper as H;

Auth::wajib('admin');
$s = Laporan::admin();
$status = Laporan::perStatus();
$judul = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Dashboard Admin</h3>
<div class="row g-3 mb-4">
<?php foreach ([['Pelanggan', $s['pelanggan'], 'people'], ['Toko terverifikasi', $s['toko'], 'shop'], ['Menunggu verifikasi', $s['verifikasi'], 'patch-question'], ['Barang aktif', $s['barang'], 'box-seam'], ['Total pesanan', $s['pesanan'], 'receipt'], ['Nilai transaksi', H::rupiah($s['nilai']), 'cash-coin']] as [$l, $v, $i]): ?>
    <div class="col-6 col-lg-2"><div class="card stat h-100"><div class="card-body"><i class="bi bi-<?= $i ?>"></i><div class="fs-5 fw-bold"><?= $v ?></div><small class="text-muted"><?= $l ?></small></div></div></div>
<?php endforeach; ?>
</div>
<div class="row g-4">
    <div class="col-lg-5"><div class="card"><div class="card-header bg-white fw-semibold">Pesanan per status</div>
        <ul class="list-group list-group-flush">
            <?php foreach ($status as $k => $n): ?><li class="list-group-item d-flex justify-content-between"><span><?= H::status($k) ?></span><strong><?= $n ?></strong></li><?php endforeach; ?>
            <?php if (!$status): ?><li class="list-group-item text-muted">Belum ada pesanan.</li><?php endif; ?>
        </ul></div></div>
    <div class="col-lg-7"><div class="card"><div class="card-header bg-white fw-semibold">Laporan per toko</div>
        <div class="table-responsive"><table class="table mb-0 align-middle"><thead class="table-light"><tr><th>Toko</th><th>Kota</th><th>Pesanan</th><th>Nilai</th></tr></thead><tbody>
            <?php foreach (Laporan::perToko() as $t): ?><tr><td><?= H::e($t['nama_toko']) ?></td><td><?= H::e($t['kota']) ?></td><td><?= $t['jml_pesanan'] ?></td><td><?= H::rupiah($t['nilai']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
