<?php
require __DIR__ . '/includes/bootstrap.php';

use App\Auth;
use App\Barang;
use App\Ketersediaan;
use App\Helper as H;

$b = Barang::cari((int) ($_GET['id'] ?? 0));
if (!$b || !$b['status_aktif']) {
    H::redirect('index.php');
}

// Pelanggan menahan unit (hold) sebelum mengirim permintaan sewa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    H::cekCsrf();
    Auth::wajib('pelanggan');
    $hasil = Ketersediaan::tahan(Auth::id(), $b['id_barang'], $_POST['mulai'] ?? '', $_POST['selesai'] ?? '', (int) ($_POST['jumlah'] ?? 0));
    if (isset($hasil['error'])) {
        H::flash($hasil['error'], 'danger');
        H::redirect('barang.php?id=' . $b['id_barang']);
    }
    H::redirect('ajukan.php?hold=' . $hasil['id_hold']);
}

$media = Barang::media($b['id_barang']);
$judul = $b['nama_barang'];
require __DIR__ . '/includes/header.php';
?>
<a href="<?= H::url('index.php') ?>" class="text-decoration-none">&larr; Kembali ke katalog</a>
<div class="row g-4 mt-1">
    <div class="col-lg-6">
        <div class="card p-2">
            <?php if ($media): $m0 = $media[0]; ?>
                <div id="mediaUtama" class="ratio ratio-4x3 bg-light rounded overflow-hidden">
                    <?php if ($m0['jenis'] === 'video'): ?><video src="<?= H::url('uploads/barang/' . $m0['path_file']) ?>" controls></video>
                    <?php else: ?><img src="<?= H::gambar($m0['path_file']) ?>" class="object-fit-cover" alt=""><?php endif; ?>
                </div>
                <?php if (count($media) > 1): ?>
                <div class="d-flex gap-2 mt-2 flex-wrap">
                    <?php foreach ($media as $m): ?>
                        <button type="button" class="btn p-0 border thumb-media" data-jenis="<?= $m['jenis'] ?>" data-src="<?= H::url('uploads/barang/' . $m['path_file']) ?>">
                            <?php if ($m['jenis'] === 'video'): ?><span class="d-flex align-items-center justify-content-center bg-dark text-white" style="width:64px;height:48px"><i class="bi bi-play-fill"></i></span>
                            <?php else: ?><img src="<?= H::gambar($m['path_file']) ?>" width="64" height="48" class="object-fit-cover" alt=""><?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            <?php else: ?><img src="<?= H::gambar(null) ?>" class="rounded" alt=""><?php endif; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <span class="badge text-bg-primary-subtle text-primary"><?= H::e($b['nama_kategori']) ?></span>
        <h2 class="mt-2"><?= H::e($b['nama_barang']) ?></h2>
        <div class="fs-4 fw-bold text-sewain"><?= H::rupiah($b['harga_sewa']) ?> <small class="text-muted fs-6 fw-normal">/ hari</small></div>
        <p class="text-muted mb-1"><i class="bi bi-shop"></i> <?= H::e($b['nama_toko']) ?> &middot; <?= H::e($b['kota']) ?></p>
        <p class="mt-3"><?= nl2br(H::e($b['deskripsi'])) ?></p>

        <?php if (Auth::role() === 'pelanggan' || !Auth::user()): ?>
        <div class="card bg-light border-0 mt-3">
            <form method="post" class="card-body" id="formCek" data-barang="<?= $b['id_barang'] ?>" data-harga="<?= (int) $b['harga_sewa'] ?>" data-login="<?= Auth::user() ? 1 : 0 ?>">
                <?= H::csrf() ?>
                <h6 class="mb-3">Cek ketersediaan &amp; tahan unit</h6>
                <div class="row g-2">
                    <div class="col-sm-4"><label class="form-label small">Mulai</label><input type="date" class="form-control" name="mulai" id="mulai" min="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-sm-4"><label class="form-label small">Selesai</label><input type="date" class="form-control" name="selesai" id="selesai" min="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-sm-4"><label class="form-label small">Jumlah</label><input type="number" class="form-control" name="jumlah" id="jumlah" value="1" min="1" required></div>
                </div>
                <div id="hasilCek" class="alert alert-secondary py-2 mt-3 mb-2 small">Pilih tanggal untuk melihat unit yang tersedia.</div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="small text-muted" id="durasi"></span>
                    <span>Estimasi total: <strong class="text-sewain" id="total">Rp 0</strong></span>
                </div>
                <button class="btn btn-primary w-100" id="btnTahan" disabled><i class="bi bi-hourglass-split"></i> Tahan unit &amp; lanjut ajukan sewa</button>
                <div class="form-text">Unit ditahan <?= Ketersediaan::MENIT_HOLD ?> menit selama Anda melengkapi permintaan sewa.</div>
            </form>
        </div>
        <?php else: ?>
            <div class="alert alert-info mt-3">Hanya akun <strong>pelanggan</strong> yang dapat menyewa barang.</div>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
