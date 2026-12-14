<?php
require __DIR__ . '/includes/bootstrap.php';

use App\Auth;
use App\Helper as H;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    H::cekCsrf();
    $err = Auth::register([
        'nama' => trim($_POST['nama']), 'email' => trim($_POST['email']), 'no_hp' => trim($_POST['no_hp']),
        'password' => $_POST['password'], 'role' => $_POST['role'] ?? '',
    ]);
    if ($err === '') {
        H::flash('Pendaftaran berhasil, silakan masuk.');
        H::redirect('login.php');
    }
    H::flash($err, 'danger');
    H::redirect('register.php');
}
$judul = 'Daftar';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
<form method="post" class="card card-body needs-validation" novalidate>
    <h4 class="mb-3">Daftar Akun</h4>
    <?= H::csrf() ?>
    <div class="mb-3"><label class="form-label">Daftar sebagai</label>
        <div class="btn-group w-100" role="group">
            <input type="radio" class="btn-check" name="role" id="r1" value="pelanggan" checked><label class="btn btn-outline-primary" for="r1">Pelanggan (menyewa)</label>
            <input type="radio" class="btn-check" name="role" id="r2" value="penyedia"><label class="btn btn-outline-primary" for="r2">Penyedia (menyewakan)</label>
        </div>
    </div>
    <div class="mb-3"><label class="form-label">Nama lengkap</label><input name="nama" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
    <div class="mb-3"><label class="form-label">No. HP / WhatsApp</label><input name="no_hp" class="form-control" pattern="[0-9]{10,14}" required><div class="invalid-feedback">Isi 10-14 digit angka.</div></div>
    <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" id="password" class="form-control" minlength="8" required><div class="invalid-feedback">Minimal 8 karakter.</div></div>
    <div class="mb-3"><label class="form-label">Ulangi password</label><input type="password" id="password2" class="form-control" required><div class="invalid-feedback">Password tidak sama.</div></div>
    <button class="btn btn-primary w-100">Daftar</button>
    <p class="text-center small mt-3 mb-0">Sudah punya akun? <a href="<?= H::url('login.php') ?>">Masuk</a></p>
</form></div></div>
<?php require __DIR__ . '/includes/footer.php'; ?>
