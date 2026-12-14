<?php
// Endpoint JSON: dipanggil JavaScript (fetch) untuk menghitung unit kosong tanpa reload halaman.
require __DIR__ . '/../includes/bootstrap.php';

use App\Barang;
use App\Ketersediaan;

header('Content-Type: application/json; charset=utf-8');
$id = (int) ($_GET['id'] ?? 0);
$mulai = $_GET['mulai'] ?? '';
$selesai = $_GET['selesai'] ?? '';
$jumlah = max(1, (int) ($_GET['jumlah'] ?? 1));

$b = Barang::cari($id);
if (!$b || !$b['status_aktif']) {
    echo json_encode(['ok' => false, 'pesan' => 'Barang tidak ditemukan.']);
    exit;
}
if ($err = Ketersediaan::validasi($mulai, $selesai, $jumlah)) {
    echo json_encode(['ok' => false, 'pesan' => $err]);
    exit;
}
$kosong = Ketersediaan::hitung($id, $mulai, $selesai);
echo json_encode([
    'ok' => true,
    'kosong' => $kosong,
    'cukup' => $kosong >= $jumlah,
    'hari' => Ketersediaan::lamaHari($mulai, $selesai),
]);
