<?php
require __DIR__ . '/includes/bootstrap.php';

use App\Barang;
use App\Ketersediaan;
use App\Helper as H;

$cari = trim($_GET['cari'] ?? '');
$kat = (int) ($_GET['kategori'] ?? 0);
$kota = $_GET['kota'] ?? '';
$daftar = Barang::katalog($cari, $kat, $kota);
$judul = 'Katalog Barang';
require __DIR__ . '/includes/header.php';
?>
<section class="hero rounded-4 p-4 p-md-5 mb-4 text-white">
    <h1 class="fw-bold">Butuh barang sebentar?<br><span class="opacity-75">Sewa aja di SEWAIN.</span></h1>
    <p class="mb-4">Pilih barang, tentukan tanggal, dan lihat langsung unit yang masih kosong.</p>
    <form class="row g-2" method="get">
        <div class="col-md-5"><input type="search" name="cari" id="cariBarang" class="form-control" placeholder="Cari barang..." value="<?= H::e($cari) ?>"></div>
        <div class="col-md-3">
            <select name="kategori" class="form-select">
                <option value="0">Semua kategori</option>
                <?php foreach (Barang::kategori() as $k): ?>
                    <option value="<?= $k['id_kategori'] ?>" <?= $kat == $k['id_kategori'] ? 'selected' : '' ?>><?= H::e($k['nama_kategori']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="kota" class="form-select">
                <option value="">Semua kota</option>
                <?php foreach (Barang::daftarKota() as $k): ?>
                    <option <?= $kota === $k ? 'selected' : '' ?>><?= H::e($k) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-light fw-semibold">Cari</button></div>
    </form>
</section>

<div class="row g-3" id="gridBarang">
<?php foreach ($daftar as $b):
    $kosong = Ketersediaan::hitung($b['id_barang'], date('Y-m-d'), date('Y-m-d')); ?>
    <div class="col-6 col-md-4 col-lg-3 item-barang" data-nama="<?= H::e(strtolower($b['nama_barang'])) ?>">
        <a href="<?= H::url('barang.php?id=' . $b['id_barang']) ?>" class="card h-100 card-barang text-decoration-none">
            <img src="<?= H::gambar($b['foto']) ?>" class="card-img-top" alt="<?= H::e($b['nama_barang']) ?>">
            <div class="card-body">
                <span class="badge text-bg-primary-subtle text-primary"><?= H::e($b['nama_kategori']) ?></span>
                <h6 class="card-title mt-2 mb-1 text-dark"><?= H::e($b['nama_barang']) ?></h6>
                <div class="fw-bold text-sewain"><?= H::rupiah($b['harga_sewa']) ?> <small class="text-muted fw-normal">/ hari</small></div>
                <div class="small text-muted mt-1"><i class="bi bi-shop"></i> <?= H::e($b['nama_toko']) ?>, <?= H::e($b['kota']) ?></div>
                <div class="small mt-1 <?= $kosong > 0 ? 'text-success' : 'text-danger' ?>">
                    <i class="bi bi-box-seam"></i> <?= $kosong > 0 ? "Tersedia hari ini: $kosong unit" : 'Hari ini sedang penuh' ?>
                </div>
            </div>
        </a>
    </div>
<?php endforeach; ?>
</div>
<p class="text-center text-muted py-5" id="kosong" <?= $daftar ? 'hidden' : '' ?>>Barang tidak ditemukan.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
