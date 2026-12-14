<?php
require __DIR__ . '/../includes/bootstrap.php';

use App\Auth;
use App\Toko;
use App\Upload;
use App\Helper as H;

Auth::wajib('penyedia');
$toko = Toko::milikUser(Auth::id());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    H::cekCsrf();
    try {
        $bukti = null;
        if (!empty($_FILES['bukti']['name'])) {
            [$bukti] = Upload::simpan($_FILES['bukti'], 'identitas', ['gambar', 'dokumen'], 3);
        } elseif (!$toko) {
            throw new RuntimeException('Bukti identitas wajib diunggah.');
        }
        Toko::ajukan(Auth::id(), ['nama_toko' => trim($_POST['nama_toko']), 'alamat' => trim($_POST['alamat']), 'kota' => trim($_POST['kota'])], $bukti);
        H::flash('Data toko dikirim. Menunggu pemeriksaan admin.');
        H::redirect('penyedia/index.php');
    } catch (RuntimeException $e) {
        H::flash($e->getMessage(), 'danger');
        H::redirect('penyedia/toko.php');
    }
}
$judul = 'Data Toko';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center"><div class="col-lg-7">
<form method="post" enctype="multipart/form-data" class="card card-body needs-validation" novalidate>
    <h4 class="mb-1">Data Toko</h4>
    <p class="text-muted small">Data ini diperiksa admin sebelum barang Anda tampil di katalog.</p>
    <?php if ($toko && $toko['catatan_admin']): ?><div class="alert alert-warning small"><strong>Catatan admin:</strong> <?= H::e($toko['catatan_admin']) ?></div><?php endif; ?>
    <?= H::csrf() ?>
    <div class="mb-3"><label class="form-label">Nama toko</label><input name="nama_toko" class="form-control" value="<?= H::e($toko['nama_toko'] ?? '') ?>" required></div>
    <div class="mb-3"><label class="form-label">Alamat</label><textarea name="alamat" rows="2" class="form-control" required><?= H::e($toko['alamat'] ?? '') ?></textarea></div>
    <div class="mb-3"><label class="form-label">Kota</label><input name="kota" class="form-control" value="<?= H::e($toko['kota'] ?? '') ?>" required></div>
    <div class="mb-3"><label class="form-label">Bukti identitas (KTP/KTM, JPG/PNG/PDF maks 3 MB)</label>
        <input type="file" name="bukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf" <?= $toko ? '' : 'required' ?>>
        <?php if ($toko && $toko['bukti_identitas']): ?><div class="form-text">File sudah ada. Unggah lagi hanya jika ingin mengganti.</div><?php endif; ?></div>
    <button class="btn btn-primary"><?= $toko ? 'Kirim ulang untuk verifikasi' : 'Ajukan verifikasi' ?></button>
</form></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
