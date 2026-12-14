<?php
require __DIR__ . '/includes/bootstrap.php';

use App\Auth;
use App\Helper as H;

if (Auth::user()) {
    H::redirect('index.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    H::cekCsrf();
    if (Auth::login(trim($_POST['email']), $_POST['password'])) {
        $tujuan = ['admin' => 'admin/index.php', 'penyedia' => 'penyedia/index.php', 'pelanggan' => 'index.php'][Auth::role()];
        $kembali = $_GET['kembali'] ?? '';
        H::redirect(str_starts_with($kembali, BASE_URL) ? $kembali : $tujuan);
    }
    H::flash('Email atau password salah.', 'danger');
    H::redirect('login.php');
}
$judul = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-5 col-lg-4">
<form method="post" class="card card-body needs-validation" novalidate>
    <h4 class="mb-3">Masuk</h4>
    <?= H::csrf() ?>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
    <button class="btn btn-primary w-100">Masuk</button>
    <p class="text-center small mt-3 mb-0">Belum punya akun? <a href="<?= H::url('register.php') ?>">Daftar</a></p>
</form></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
