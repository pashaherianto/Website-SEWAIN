<?php
namespace App;

/** Fungsi bantu umum: escape HTML, format, redirect, pesan flash, dan CSRF. */
class Helper
{
    public const BULAN = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function e($teks): string
    {
        return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
    }

    public static function rupiah($angka): string
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }

    public static function tgl(?string $tanggal, bool $jam = false): string
    {
        if (!$tanggal) {
            return '-';
        }
        $t = strtotime($tanggal);
        return date('j', $t) . ' ' . self::BULAN[(int) date('n', $t)] . ' ' . date('Y', $t) . ($jam ? ', ' . date('H:i', $t) : '');
    }

    public static function url(string $path = ''): string
    {
        return BASE_URL . ltrim($path, '/');
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . (str_starts_with($path, 'http') ? $path : self::url($path)));
        exit;
    }

    public static function flash(string $pesan, string $tipe = 'success'): void
    {
        $_SESSION['flash'] = ['pesan' => $pesan, 'tipe' => $tipe];
    }

    public static function ambilFlash(): ?array
    {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }

    public static function csrf(): string
    {
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
        return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
    }

    /** Menolak POST yang tidak membawa token CSRF yang benar. */
    public static function cekCsrf(): void
    {
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
            http_response_code(419);
            die('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
        }
    }

    public static function gambar(?string $path): string
    {
        return $path ? self::url('uploads/barang/' . $path) : self::url('assets/img/no-image.svg');
    }

    /** Label dan warna Bootstrap untuk setiap status pesanan. */
    public static function status(string $s): string
    {
        $map = [
            'menunggu_keputusan'    => ['Menunggu keputusan', 'warning'],
            'menunggu_dibayar'      => ['Disetujui, menunggu dibayar', 'info'],
            'siap_diserahkan'       => ['Pembayaran terkonfirmasi, siap diserahkan', 'primary'],
            'sedang_dipakai'        => ['Sedang dipakai', 'primary'],
            'menunggu_dikembalikan' => ['Menunggu konfirmasi pengembalian', 'warning'],
            'selesai'               => ['Selesai', 'success'],
            'ditolak'               => ['Ditolak', 'danger'],
            'menunggu'              => ['Menunggu verifikasi', 'warning'],
            'perlu_perbaikan'       => ['Perlu perbaikan', 'warning'],
            'disetujui'             => ['Terverifikasi', 'success'],
        ];
        [$label, $warna] = $map[$s] ?? [ucfirst(str_replace('_', ' ', $s)), 'secondary'];
        return '<span class="badge text-bg-' . $warna . '">' . $label . '</span>';
    }
}
