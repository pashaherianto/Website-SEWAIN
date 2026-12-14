<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/penyedia.php';

use App\Barang;
use App\Ketersediaan;
use App\Helper as H;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    H::cekCsrf();
    if (isset($_POST['hapus'])) {
        Ketersediaan::hapusBlokir((int) $_POST['hapus'], $toko['id_toko']);
        H::flash('Blokir dihapus, unit kembali tersedia.');
    } else {
        $err = Ketersediaan::blokir($toko['id_toko'], $_POST);
        $err ? H::flash($err, 'danger') : H::flash('Unit berhasil diblokir.');
    }
    H::redirect('penyedia/blokir.php');
}
$barang = Barang::milikToko($toko['id_toko']);
$judul = 'Blokir Ketersediaan';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-1">Blokir Ketersediaan</h3>
<p class="text-muted">Tandai unit yang dipakai di luar website (sewa offline) agar tidak muncul sebagai tersedia.</p>
<form method="post" class="card card-body mb-4 needs-validation" novalidate><?= H::csrf() ?>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Barang</label><select name="id_barang" class="form-select" required><?php foreach ($barang as $b): ?><option value="<?= $b['id_barang'] ?>"><?= H::e($b['nama_barang']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Mulai</label><input type="date" name="tgl_mulai" class="form-control" min="<?= date('Y-m-d') ?>" required></div>
        <div class="col-md-2"><label class="form-label">Selesai</label><input type="date" name="tgl_selesai" class="form-control" min="<?= date('Y-m-d') ?>" required></div>
        <div class="col-md-1"><label class="form-label">Unit</label><input type="number" name="jumlah" min="1" value="1" class="form-control" required></div>
        <div class="col-md-3"><label class="form-label">Alasan</label><input name="alasan" class="form-control" placeholder="Disewa langsung di toko"></div>
    </div>
    <button class="btn btn-primary mt-3 align-self-start">Blokir unit</button>
</form>
<div class="table-responsive card"><table class="table align-middle mb-0">
    <thead class="table-light"><tr><th>Barang</th><th>Tanggal</th><th>Unit</th><th>Alasan</th><th></th></tr></thead><tbody>
    <?php foreach (Ketersediaan::blokirToko($toko['id_toko']) as $k): ?>
        <tr><td><?= H::e($k['nama_barang']) ?></td><td><?= H::tgl($k['tgl_mulai']) ?> &ndash; <?= H::tgl($k['tgl_selesai']) ?></td><td><?= $k['jumlah'] ?></td><td><?= H::e($k['alasan']) ?></td>
            <td class="text-end"><form method="post"><?= H::csrf() ?><button class="btn btn-sm btn-outline-danger" name="hapus" value="<?= $k['id_blokir'] ?>" data-konfirmasi="Hapus blokir ini?">Hapus</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
