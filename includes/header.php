<?php
use App\Auth;
use App\Helper as H;

$user = Auth::user();
$role = Auth::role();
$flash = H::ambilFlash();
$menu = fn(string $file) => str_contains($_SERVER['SCRIPT_NAME'], $file) ? ' active' : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= H::e($judul ?? 'SEWAIN') ?> | SEWAIN</title>
    <link rel="icon" href="<?= H::url('assets/img/icon.png') ?>">
    <link href="<?= H::url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= H::url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= H::url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?= H::url('index.php') ?>"><img src="<?= H::url('assets/img/logo.png') ?>" alt="SEWAIN" height="40"></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link<?= $menu('index.php') ?>" href="<?= H::url('index.php') ?>">Katalog</a></li>
                <?php if ($role === 'pelanggan'): ?>
                    <li class="nav-item"><a class="nav-link<?= $menu('pesanan.php') ?>" href="<?= H::url('pesanan.php') ?>">Pesanan Saya</a></li>
                <?php elseif ($role === 'penyedia'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= H::url('penyedia/index.php') ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= H::url('penyedia/barang.php') ?>">Barang</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= H::url('penyedia/pesanan.php') ?>">Pesanan Masuk</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= H::url('penyedia/blokir.php') ?>">Blokir Unit</a></li>
                <?php elseif ($role === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= H::url('admin/index.php') ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= H::url('admin/toko.php') ?>">Verifikasi Toko</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= H::url('admin/pesanan.php') ?>">Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= H::url('admin/log.php') ?>">Aktivitas</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if ($user): ?>
                    <span class="text-muted small"><i class="bi bi-person-circle"></i> <?= H::e($user['nama']) ?> <span class="badge text-bg-light border"><?= H::e($role) ?></span></span>
                    <a class="btn btn-outline-primary btn-sm" href="<?= H::url('logout.php') ?>">Keluar</a>
                <?php else: ?>
                    <a class="btn btn-outline-primary btn-sm" href="<?= H::url('login.php') ?>">Masuk</a>
                    <a class="btn btn-primary btn-sm" href="<?= H::url('register.php') ?>">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
<main class="container py-4 flex-grow-1">
<?php if ($flash): ?>
    <div class="alert alert-<?= H::e($flash['tipe']) ?> alert-dismissible fade show">
        <?= H::e($flash['pesan']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
