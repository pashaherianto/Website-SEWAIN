<?php
require __DIR__ . '/includes/bootstrap.php';

use App\Auth;
use App\Ketersediaan;
use App\Pesanan;
use App\Helper as H;

Auth::wajib('pelanggan');
$hold = Ketersediaan::hold((int) ($_GET['hold'] ?? 0), Auth::id());
if (!$hold) {
    H::redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    H::cekCsrf();
    if (isset($_POST['batal'])) {
        Ketersediaan::batalHold($hold['id_hold'], Auth::id());
        H::flash('Penahanan unit dibatalkan.', 'info');
        H::redirect('barang.php?id=' . $hold['id_barang']);
    }
    $hasil = Pesanan::ajukan($hold['id_hold'], Auth::id());
    if (isset($hasil['error'])) {
        H::flash($hasil['error'], 'danger');
        H::redirect('barang.php?id=' . $hold['id_barang']);
    }
    H::flash('Permintaan sewa ' . $hasil['kode'] . ' terkirim. Tunggu keputusan penyedia.');
    H::redirect('pesanan.php');
}

$hari = Ketersediaan::lamaHari($hold['tgl_mulai'], $hold['tgl_selesai']);
$total = $hari * $hold['jumlah'] * $hold['harga_sewa'];
$aktif = $hold['status'] === 'aktif' && $hold['sisa_detik'] > 0;
$judul = 'Ajukan Sewa';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-7">
<div class="card"><div class="card-body">
    <h4 class="mb-3">Ajukan Permintaan Sewa</h4>
    <?php if ($aktif): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center">
            <span><i class="bi bi-hourglass-split"></i> Unit ditahan untuk Anda</span>
            <strong id="hitungMundur" data-sisa="<?= (int) $hold['sisa_detik'] ?>">--:--</strong>
        </div>
    <?php else: ?>
        <div class="alert alert-danger">Waktu penahanan telah habis. <a href="<?= H::url('barang.php?id=' . $hold['id_barang']) ?>">Cek ketersediaan lagi</a>.</div>
    <?php endif; ?>
    <table class="table table-sm">
        <tr><th width="35%">Barang</th><td><?= H::e($hold['nama_barang']) ?> <span class="text-muted">(<?= H::e($hold['nama_toko']) ?>)</span></td></tr>
        <tr><th>Tanggal sewa</th><td><?= H::tgl($hold['tgl_mulai']) ?> &ndash; <?= H::tgl($hold['tgl_selesai']) ?> (<?= $hari ?> hari)</td></tr>
        <tr><th>Jumlah</th><td><?= $hold['jumlah'] ?> unit &times; <?= H::rupiah($hold['harga_sewa']) ?></td></tr>
        <tr><th>Total</th><td class="fw-bold text-sewain"><?= H::rupiah($total) ?></td></tr>
    </table>
    <p class="small text-muted">Pembayaran dilakukan di luar website setelah penyedia menyetujui permintaan Anda. Penyedia akan mengonfirmasi pembayaran di sistem.</p>
    <?php if ($aktif): ?>
    <form method="post" class="d-flex gap-2">
        <?= H::csrf() ?>
        <button class="btn btn-primary flex-grow-1">Kirim Permintaan Sewa</button>
        <button class="btn btn-outline-secondary" name="batal" value="1">Batalkan</button>
    </form>
    <?php endif; ?>
</div></div></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
