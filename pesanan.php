<?php
require __DIR__ . '/includes/bootstrap.php';

use App\Auth;
use App\Pesanan;
use App\Helper as H;

Auth::wajib('pelanggan');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    H::cekCsrf();
    $err = Pesanan::ajukanPengembalian((int) $_POST['id'], Auth::id(), $_POST['catatan'] ?? '');
    $err ? H::flash($err, 'danger') : H::flash('Pengembalian dilaporkan. Menunggu konfirmasi penyedia.');
    H::redirect('pesanan.php');
}
$daftar = Pesanan::milikPelanggan(Auth::id());
$judul = 'Pesanan Saya';
require __DIR__ . '/includes/header.php';
?>
<h3 class="mb-3">Pesanan Saya</h3>
<?php if (!$daftar): ?><div class="alert alert-light border">Belum ada pesanan. <a href="<?= H::url('index.php') ?>">Lihat katalog</a></div><?php endif; ?>
<?php foreach ($daftar as $p): ?>
<div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between flex-wrap gap-2">
        <div><span class="text-muted small"><?= H::e($p['kode_pesanan']) ?></span>
            <h6 class="mb-0"><?= H::e($p['nama_barang']) ?> &times; <?= $p['jumlah'] ?></h6>
            <small class="text-muted"><?= H::e($p['nama_toko']) ?>, <?= H::e($p['kota']) ?></small></div>
        <div class="text-end"><?= H::status($p['status_pesanan']) ?><div class="fw-bold text-sewain mt-1"><?= H::rupiah($p['total_harga']) ?></div></div>
    </div>
    <div class="small mt-2"><i class="bi bi-calendar-event"></i> <?= H::tgl($p['tgl_mulai']) ?> &ndash; <?= H::tgl($p['tgl_selesai']) ?></div>
    <?php if ($p['status_pesanan'] === 'ditolak'): ?>
        <div class="alert alert-danger py-2 small mt-2 mb-0">Alasan penolakan: <?= H::e($p['alasan_penolakan']) ?></div>
    <?php elseif ($p['status_pesanan'] === 'menunggu_dibayar'): ?>
        <div class="alert alert-info py-2 small mt-2 mb-0">Disetujui. Silakan bayar <strong><?= H::rupiah($p['total_harga']) ?></strong> langsung ke penyedia (HP: <?= H::e($p['hp_penyedia']) ?>), lalu penyedia akan mengonfirmasi.</div>
    <?php elseif ($p['status_pesanan'] === 'siap_diserahkan'): ?>
        <div class="alert alert-primary py-2 small mt-2 mb-0">Pembayaran terkonfirmasi. Ambil barang sesuai tanggal sewa dan hubungi penyedia (<?= H::e($p['hp_penyedia']) ?>).</div>
    <?php elseif ($p['status_pesanan'] === 'sedang_dipakai'): ?>
        <form method="post" class="row g-2 mt-2">
            <?= H::csrf() ?><input type="hidden" name="id" value="<?= $p['id_pesanan'] ?>">
            <div class="col-md-8"><input class="form-control form-control-sm" name="catatan" placeholder="Catatan kondisi barang saat dikembalikan (opsional)"></div>
            <div class="col-md-4 d-grid"><button class="btn btn-sm btn-success" data-konfirmasi="Laporkan barang sudah dikembalikan?">Laporkan pengembalian</button></div>
        </form>
    <?php endif; ?>
</div></div>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
