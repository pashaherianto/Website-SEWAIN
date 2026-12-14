<?php
// Guard halaman penyedia: harus login sebagai penyedia dan tokonya sudah disetujui admin.
use App\Auth;
use App\Toko;
use App\Helper as H;

Auth::wajib('penyedia');
$toko = Toko::milikUser(Auth::id());
if (!$toko || $toko['status_verifikasi'] !== 'disetujui') {
    H::flash('Toko Anda harus diverifikasi admin sebelum bisa memakai fitur ini.', 'warning');
    H::redirect($toko ? 'penyedia/index.php' : 'penyedia/toko.php');
}
