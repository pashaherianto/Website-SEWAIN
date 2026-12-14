<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/penyedia.php';

use App\Barang;
use App\Upload;
use App\Helper as H;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    H::cekCsrf();
    $aksi = $_POST['aksi'] ?? 'simpan';
    if ($aksi === 'hapus') {
        $pesan = Barang::hapus((int) $_POST['id'], $toko['id_toko']);
        $pesan ? H::flash($pesan, 'info') : H::flash('Barang dihapus.');
    } elseif ($aksi === 'hapus_media') {
        Barang::hapusMedia((int) $_POST['id_media'], $toko['id_toko']);
        H::flash('Media dihapus.');
        H::redirect('penyedia/barang.php?edit=' . (int) $_POST['id']);
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id && !Barang::milik($id, $toko['id_toko'])) {
            H::redirect('penyedia/barang.php');
        }
        $id = Barang::simpan($toko['id_toko'], $_POST, $id);
        try {
            foreach (Upload::daftar($_FILES['media'] ?? []) as $f) {
                [$nama, $jenis] = Upload::simpan($f, 'barang', ['gambar', 'video'], 20);
                Barang::tambahMedia($id, $nama, $jenis);
            }
            H::flash('Barang disimpan.');
        } catch (RuntimeException $e) {
            H::flash('Barang disimpan, tetapi ada file ditolak: ' . $e->getMessage(), 'warning');
        }
    }
    H::redirect('penyedia/barang.php');
}
$edit = isset($_GET['edit']) ? Barang::milik((int) $_GET['edit'], $toko['id_toko']) : null;
$tambah = isset($_GET['tambah']) || $edit;
$daftar = Barang::milikToko($toko['id_toko']);
$judul = 'Kelola Barang';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Barang Saya</h3>
    <?php if (!$tambah): ?><a href="?tambah=1" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah barang</a><?php endif; ?>
</div>
<?php if ($tambah): ?>
<form method="post" enctype="multipart/form-data" class="card card-body mb-4 needs-validation" novalidate>
    <h5><?= $edit ? 'Ubah barang' : 'Tambah barang' ?></h5>
    <?= H::csrf() ?><input type="hidden" name="id" value="<?= $edit['id_barang'] ?? 0 ?>">
    <div class="row g-3">
        <div class="col-md-8"><label class="form-label">Nama barang</label><input name="nama_barang" class="form-control" value="<?= H::e($edit['nama_barang'] ?? '') ?>" required></div>
        <div class="col-md-4"><label class="form-label">Kategori</label>
            <select name="id_kategori" class="form-select" required>
                <?php foreach (Barang::kategori() as $k): ?><option value="<?= $k['id_kategori'] ?>" <?= ($edit['id_kategori'] ?? 0) == $k['id_kategori'] ? 'selected' : '' ?>><?= H::e($k['nama_kategori']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-md-4"><label class="form-label">Harga sewa / hari (Rp)</label><input type="number" name="harga_sewa" min="1000" step="500" class="form-control" value="<?= (int) ($edit['harga_sewa'] ?? 0) ?: '' ?>" required></div>
        <div class="col-md-4"><label class="form-label">Jumlah seluruh unit</label><input type="number" name="total_stok" min="1" class="form-control" value="<?= $edit['total_stok'] ?? 1 ?>" required><div class="form-text">Unit kosong dihitung otomatis oleh sistem.</div></div>
        <div class="col-md-4 d-flex align-items-center"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="status_aktif" id="aktif" <?= ($edit['status_aktif'] ?? 1) ? 'checked' : '' ?>><label class="form-check-label" for="aktif">Tampil di katalog</label></div></div>
        <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="deskripsi" rows="3" class="form-control"><?= H::e($edit['deskripsi'] ?? '') ?></textarea></div>
        <div class="col-12"><label class="form-label">Foto / video (JPG, PNG, WEBP, MP4; bisa pilih banyak)</label><input type="file" name="media[]" class="form-control" accept="image/*,video/mp4,video/webm" multiple id="inputMedia"><div id="previewMedia" class="d-flex gap-2 flex-wrap mt-2"></div></div>
    </div>
    <div class="mt-3 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a href="barang.php" class="btn btn-outline-secondary">Batal</a></div>
</form>
<?php if ($edit): ?>
    <div class="d-flex gap-2 flex-wrap mb-4">
        <?php foreach (Barang::media($edit['id_barang']) as $m): ?>
            <form method="post" class="position-relative"><?= H::csrf() ?>
                <input type="hidden" name="aksi" value="hapus_media"><input type="hidden" name="id_media" value="<?= $m['id_media'] ?>"><input type="hidden" name="id" value="<?= $edit['id_barang'] ?>">
                <?php if ($m['jenis'] === 'video'): ?><div class="bg-dark text-white d-flex align-items-center justify-content-center rounded" style="width:96px;height:72px"><i class="bi bi-play-circle fs-3"></i></div>
                <?php else: ?><img src="<?= H::gambar($m['path_file']) ?>" width="96" height="72" class="rounded object-fit-cover" alt=""><?php endif; ?>
                <button class="btn btn-danger btn-sm position-absolute top-0 end-0 py-0 px-1" data-konfirmasi="Hapus media ini?">&times;</button>
            </form>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php endif; ?>
<div class="table-responsive card"><table class="table align-middle mb-0">
    <thead class="table-light"><tr><th></th><th>Barang</th><th>Kategori</th><th>Harga/hari</th><th>Total unit</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($daftar as $b): ?>
        <tr><td><img src="<?= H::gambar($b['foto']) ?>" width="56" height="42" class="rounded object-fit-cover" alt=""></td>
            <td><?= H::e($b['nama_barang']) ?></td><td><?= H::e($b['nama_kategori']) ?></td><td><?= H::rupiah($b['harga_sewa']) ?></td><td><?= $b['total_stok'] ?></td>
            <td><?= $b['status_aktif'] ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' ?></td>
            <td class="text-end text-nowrap"><a href="?edit=<?= $b['id_barang'] ?>" class="btn btn-sm btn-outline-primary">Ubah</a>
                <form method="post" class="d-inline"><?= H::csrf() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $b['id_barang'] ?>"><button class="btn btn-sm btn-outline-danger" data-konfirmasi="Hapus barang ini?">Hapus</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada barang.</td></tr><?php endif; ?>
    </tbody></table></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
