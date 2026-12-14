<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/penyedia.php';

use App\Pesanan;
use App\Helper as H;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    H::cekCsrf();
    $err = Pesanan::aksiPenyedia((int) $_POST['id'], $toko['id_toko'], $_POST['aksi'], $_POST);
    $err ? H::flash($err, 'danger') : H::flash('Pesanan diperbarui.');
    H::redirect('penyedia/pesanan.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}
$filter = $_GET['status'] ?? '';
$daftar = Pesanan::milikToko($toko['id_toko'], $filter);
$judul = 'Pesanan Masuk';
require __DIR__ . '/../includes/header.php';
$tab = ['' => 'Semua', 'menunggu_keputusan' => 'Baru', 'menunggu_dibayar' => 'Menunggu bayar', 'siap_diserahkan' => 'Siap diserahkan', 'sedang_dipakai' => 'Dipakai', 'menunggu_dikembalikan' => 'Dikembalikan', 'selesai' => 'Selesai'];
?>
<h3 class="mb-3">Pesanan Masuk</h3>
<ul class="nav nav-pills mb-3 flex-wrap">
    <?php foreach ($tab as $k => $v): ?><li class="nav-item"><a class="nav-link py-1 <?= $filter === $k ? 'active' : '' ?>" href="?status=<?= $k ?>"><?= $v ?></a></li><?php endforeach; ?>
</ul>
<?php if (!$daftar): ?><p class="text-muted">Tidak ada pesanan.</p><?php endif; ?>
<?php foreach ($daftar as $p): $st = $p['status_pesanan']; ?>
<div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between flex-wrap gap-2">
        <div><span class="text-muted small"><?= H::e($p['kode_pesanan']) ?></span><h6 class="mb-0"><?= H::e($p['nama_barang']) ?> &times; <?= $p['jumlah'] ?></h6>
            <small>Pelanggan: <?= H::e($p['nama_pelanggan']) ?> (<?= H::e($p['hp_pelanggan']) ?>)</small></div>
        <div class="text-end"><?= H::status($st) ?><div class="fw-bold text-sewain mt-1"><?= H::rupiah($p['total_harga']) ?></div></div>
    </div>
    <div class="small mt-2"><i class="bi bi-calendar-event"></i> <?= H::tgl($p['tgl_mulai']) ?> &ndash; <?= H::tgl($p['tgl_selesai']) ?></div>
    <?php if ($st === 'menunggu_keputusan'): ?>
        <form method="post" class="row g-2 mt-2"><?= H::csrf() ?><input type="hidden" name="id" value="<?= $p['id_pesanan'] ?>">
            <div class="col-md-5"><input name="alasan" class="form-control form-control-sm" placeholder="Alasan (wajib jika menolak)"></div>
            <div class="col-auto"><button class="btn btn-sm btn-success" name="aksi" value="terima">Terima</button> <button class="btn btn-sm btn-outline-danger" name="aksi" value="tolak">Tolak</button></div></form>
    <?php elseif ($st === 'menunggu_dibayar'): ?>
        <form method="post" class="row g-2 mt-2"><?= H::csrf() ?><input type="hidden" name="id" value="<?= $p['id_pesanan'] ?>"><input type="hidden" name="aksi" value="bayar">
            <div class="col-md-3"><select name="metode" class="form-select form-select-sm"><option>tunai</option><option>transfer</option><option>e-wallet</option></select></div>
            <div class="col-md-3"><input type="number" name="nominal" class="form-control form-control-sm" value="<?= (int) $p['total_harga'] ?>"></div>
            <div class="col-auto"><button class="btn btn-sm btn-primary" data-konfirmasi="Pastikan uang sewa sudah diterima. Lanjutkan?">Konfirmasi pembayaran diterima</button></div></form>
    <?php elseif ($st === 'siap_diserahkan'): ?>
        <form method="post" class="row g-2 mt-2"><?= H::csrf() ?><input type="hidden" name="id" value="<?= $p['id_pesanan'] ?>"><input type="hidden" name="aksi" value="serah">
            <div class="col-md-7"><input name="catatan" class="form-control form-control-sm" placeholder="Catatan kondisi barang saat diserahkan"></div>
            <div class="col-auto"><button class="btn btn-sm btn-primary">Catat serah terima</button></div></form>
    <?php elseif ($st === 'menunggu_dikembalikan'): ?>
        <form method="post" class="row g-2 mt-2"><?= H::csrf() ?><input type="hidden" name="id" value="<?= $p['id_pesanan'] ?>"><input type="hidden" name="aksi" value="kembali">
            <div class="col-md-7"><input name="kondisi" class="form-control form-control-sm" placeholder="Kondisi barang saat kembali" value="Baik"></div>
            <div class="col-auto"><button class="btn btn-sm btn-success" data-konfirmasi="Barang sudah diterima kembali dan unit tersedia lagi?">Konfirmasi barang kembali</button></div></form>
    <?php elseif ($st === 'ditolak'): ?><div class="small text-danger mt-2">Ditolak: <?= H::e($p['alasan_penolakan']) ?></div>
    <?php endif; ?>
</div></div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
