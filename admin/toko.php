<?php
require __DIR__ . '/../includes/bootstrap.php';

use App\Auth;
use App\Toko;
use App\Helper as H;

Auth::wajib('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    H::cekCsrf();
    Toko::verifikasi((int) $_POST['id'], Auth::id(), $_POST['keputusan'], trim($_POST['catatan'] ?? ''));
    H::flash('Keputusan verifikasi disimpan.');
    H::redirect('admin/toko.php');
}
$judul = 'Verifikasi Toko';
require __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Verifikasi Toko</h3>
<?php foreach (Toko::semua() as $t): ?>
<div class="card mb-3"><div class="card-body">
    <div class="d-flex justify-content-between flex-wrap gap-2">
        <div><h5 class="mb-0"><?= H::e($t['nama_toko']) ?></h5>
            <small class="text-muted"><?= H::e($t['alamat']) ?>, <?= H::e($t['kota']) ?><br>Pemilik: <?= H::e($t['nama']) ?> &middot; <?= H::e($t['email']) ?> &middot; <?= H::e($t['no_hp']) ?></small></div>
        <div class="text-end"><?= H::status($t['status_verifikasi']) ?><div class="small mt-1"><?= $t['jml_barang'] ?> barang</div>
            <?php if ($t['bukti_identitas']): ?><a class="small" target="_blank" href="<?= H::url('uploads/identitas/' . $t['bukti_identitas']) ?>"><i class="bi bi-paperclip"></i> Lihat bukti identitas</a><?php endif; ?></div>
    </div>
    <?php if ($t['status_verifikasi'] === 'menunggu'): ?>
    <form method="post" class="row g-2 mt-2"><?= H::csrf() ?><input type="hidden" name="id" value="<?= $t['id_toko'] ?>">
        <div class="col-md-5"><input name="catatan" class="form-control form-control-sm" placeholder="Catatan untuk penyedia (wajib jika minta perbaikan / tolak)"></div>
        <div class="col-auto"><button class="btn btn-sm btn-success" name="keputusan" value="disetujui">Setujui</button>
            <button class="btn btn-sm btn-warning" name="keputusan" value="perlu_perbaikan">Minta perbaikan</button>
            <button class="btn btn-sm btn-outline-danger" name="keputusan" value="ditolak" data-konfirmasi="Tolak toko ini?">Tolak</button></div></form>
    <?php elseif ($t['catatan_admin']): ?><div class="small text-muted mt-2">Catatan: <?= H::e($t['catatan_admin']) ?></div><?php endif; ?>
</div></div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
