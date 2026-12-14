<?php
require __DIR__ . '/../includes/bootstrap.php';

use App\Auth;
use App\Laporan;
use App\Pesanan;
use App\Toko;
use App\Helper as H;

Auth::wajib('penyedia');
$toko = Toko::milikUser(Auth::id());
$judul = 'Dashboard Penyedia';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Dashboard Penyedia</h3>
<?php if (!$toko): ?>
    <div class="alert alert-warning">Anda belum mengisi data toko. <a href="<?= H::url('penyedia/toko.php') ?>" class="alert-link">Isi data toko &amp; ajukan verifikasi</a> agar bisa menyewakan barang.</div>
<?php else: ?>
    <div class="card mb-4"><div class="card-body d-flex justify-content-between flex-wrap gap-2 align-items-center">
        <div><h5 class="mb-0"><?= H::e($toko['nama_toko']) ?></h5><small class="text-muted"><?= H::e($toko['alamat']) ?>, <?= H::e($toko['kota']) ?></small></div>
        <div class="text-end"><?= H::status($toko['status_verifikasi']) ?><br><a href="<?= H::url('penyedia/toko.php') ?>" class="small">Ubah data toko</a></div>
    </div></div>
    <?php if ($toko['catatan_admin']): ?><div class="alert alert-warning"><strong>Catatan admin:</strong> <?= H::e($toko['catatan_admin']) ?></div><?php endif; ?>
    <?php if ($toko['status_verifikasi'] === 'menunggu'): ?><div class="alert alert-info">Data toko sedang diperiksa admin. Anda dapat mengelola barang setelah disetujui.</div><?php endif; ?>
    <?php if ($toko['status_verifikasi'] === 'disetujui'): $s = Laporan::penyedia($toko['id_toko']); ?>
    <div class="row g-3 mb-4">
        <?php foreach ([['Barang aktif', $s['barang'], 'box-seam'], ['Permintaan baru', $s['baru'] ?? 0, 'bell'], ['Sedang disewa', $s['dipakai'] ?? 0, 'clock-history'], ['Pendapatan', H::rupiah($s['nilai']), 'cash-coin']] as [$l, $v, $i]): ?>
            <div class="col-6 col-lg-3"><div class="card stat"><div class="card-body"><i class="bi bi-<?= $i ?>"></i><div class="fs-4 fw-bold"><?= $v ?></div><small class="text-muted"><?= $l ?></small></div></div></div>
        <?php endforeach; ?>
    </div>
    <h5>Permintaan menunggu keputusan</h5>
    <?php $baru = Pesanan::milikToko($toko['id_toko'], 'menunggu_keputusan');
    if (!$baru): ?><p class="text-muted">Tidak ada permintaan baru.</p><?php endif; ?>
    <?php foreach ($baru as $p): ?>
        <div class="card mb-2"><div class="card-body d-flex justify-content-between flex-wrap gap-2">
            <div><strong><?= H::e($p['nama_barang']) ?> &times; <?= $p['jumlah'] ?></strong> &middot; <?= H::e($p['nama_pelanggan']) ?><br>
                <small class="text-muted"><?= H::tgl($p['tgl_mulai']) ?> &ndash; <?= H::tgl($p['tgl_selesai']) ?> &middot; <?= H::rupiah($p['total_harga']) ?></small></div>
            <a href="<?= H::url('penyedia/pesanan.php') ?>" class="btn btn-sm btn-primary align-self-center">Proses</a>
        </div></div>
    <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
