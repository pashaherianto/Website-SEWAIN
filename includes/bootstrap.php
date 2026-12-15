<?php
// Dimuat di awal setiap halaman: session, autoload Composer, dan konstanta.
session_start();
date_default_timezone_set('Asia/Jakarta');
define('BASE_URL', '/Website-SEWAIN/'); // ubah jika nama folder proyek berbeda

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoload)) {
    die('Folder vendor belum ada. Jalankan "composer install" di folder proyek terlebih dahulu.');
}
require $autoload; // autoload PSR-4: namespace App => folder src/

App\Ketersediaan::lepasKedaluwarsa(); // hold yang habis waktunya dilepas otomatis
