<?php
namespace App;

use DateInterval;
use DatePeriod;
use DateTime;

/**
 * Inti sistem: menghitung unit kosong dan menahan (hold) unit.
 * Unit kosong TIDAK disimpan, tetapi dihitung:
 *   total_stok - (unit dipesan + unit di-hold aktif + unit diblokir)
 * untuk setiap hari dalam rentang tanggal, lalu diambil nilai terkecil.
 */
class Ketersediaan
{
    public const MENIT_HOLD = 30;
    public const MAKS_HARI = 30;
    public const STATUS_AKTIF = ['menunggu_keputusan', 'menunggu_dibayar', 'siap_diserahkan', 'sedang_dipakai', 'menunggu_dikembalikan'];

    /** Melepas hold yang sudah lewat batas waktu (dipanggil setiap request). */
    public static function lepasKedaluwarsa(): void
    {
        Database::run('UPDATE hold_stok SET status = "kedaluwarsa" WHERE status = "aktif" AND waktu_kadaluarsa <= NOW()');
    }

    public static function validasi(string $mulai, string $selesai, int $jumlah): string
    {
        $d1 = DateTime::createFromFormat('Y-m-d', $mulai);
        $d2 = DateTime::createFromFormat('Y-m-d', $selesai);
        if (!$d1 || !$d2) {
            return 'Tanggal tidak valid.';
        }
        if ($mulai < date('Y-m-d')) {
            return 'Tanggal mulai tidak boleh sebelum hari ini.';
        }
        if ($selesai < $mulai) {
            return 'Tanggal selesai harus sama atau setelah tanggal mulai.';
        }
        if (self::lamaHari($mulai, $selesai) > self::MAKS_HARI) {
            return 'Lama sewa maksimal ' . self::MAKS_HARI . ' hari.';
        }
        return $jumlah < 1 ? 'Jumlah minimal 1 unit.' : '';
    }

    /**
     * Lama sewa dalam hari (per 24 jam): selisih tanggal mulai dan selesai.
     * Contoh: 14 -> 15 = 1 hari, 14 -> 16 = 2 hari. Minimal 1 hari,
     * sehingga sewa di tanggal yang sama (14 -> 14) tetap dihitung 1 hari.
     */
    public static function lamaHari(string $mulai, string $selesai): int
    {
        $selisih = (int) (new DateTime($mulai))->diff(new DateTime($selesai))->days;
        return max(1, $selisih);
    }

    /** Jumlah unit yang masih kosong di SETIAP hari pada rentang tanggal. */
    public static function hitung(int $idBarang, string $mulai, string $selesai, int $kecualiHold = 0): int
    {
        $total = (int) Database::run('SELECT total_stok FROM barang WHERE id_barang = ?', [$idBarang])->fetchColumn();
        $irisan = 'id_barang = ? AND tgl_mulai <= ? AND tgl_selesai >= ?';
        $p = [$idBarang, $selesai, $mulai];
        $status = "'" . implode("','", self::STATUS_AKTIF) . "'";

        $terpakai = array_merge(
            Database::run("SELECT tgl_mulai, tgl_selesai, jumlah FROM pesanan WHERE $irisan AND status_pesanan IN ($status)", $p)->fetchAll(),
            Database::run("SELECT tgl_mulai, tgl_selesai, jumlah FROM hold_stok WHERE $irisan AND status = 'aktif' AND waktu_kadaluarsa > NOW() AND id_hold <> ?", [...$p, $kecualiHold])->fetchAll(),
            Database::run("SELECT tgl_mulai, tgl_selesai, jumlah FROM blokir_ketersediaan WHERE $irisan", $p)->fetchAll()
        );

        $maks = 0;
        $hari = new DatePeriod(new DateTime($mulai), new DateInterval('P1D'), (new DateTime($selesai))->modify('+1 day'));
        foreach ($hari as $h) {
            $tgl = $h->format('Y-m-d');
            $pakai = 0;
            foreach ($terpakai as $r) {
                if ($r['tgl_mulai'] <= $tgl && $r['tgl_selesai'] >= $tgl) {
                    $pakai += (int) $r['jumlah'];
                }
            }
            $maks = max($maks, $pakai);
        }
        return max(0, $total - $maks);
    }

    /**
     * Menahan unit selama MENIT_HOLD menit. Baris barang dikunci (FOR UPDATE)
     * agar dua pelanggan tidak bisa menahan unit terakhir secara bersamaan.
     */
    public static function tahan(int $idUser, int $idBarang, string $mulai, string $selesai, int $jumlah): array
    {
        if ($err = self::validasi($mulai, $selesai, $jumlah)) {
            return ['error' => $err];
        }
        $db = Database::get();
        $db->beginTransaction();
        Database::run('SELECT id_barang FROM barang WHERE id_barang = ? FOR UPDATE', [$idBarang]);
        $kosong = self::hitung($idBarang, $mulai, $selesai);
        if ($kosong < $jumlah) {
            $db->rollBack();
            return ['error' => "Unit tidak cukup. Tersedia $kosong unit pada tanggal itu, silakan ubah tanggal atau jumlah."];
        }
        Database::run(
            'INSERT INTO hold_stok (id_barang, id_user, tgl_mulai, tgl_selesai, jumlah, waktu_kadaluarsa)
             VALUES (?, ?, ?, ?, ?, NOW() + INTERVAL ' . self::MENIT_HOLD . ' MINUTE)',
            [$idBarang, $idUser, $mulai, $selesai, $jumlah]
        );
        $id = (int) $db->lastInsertId();
        $db->commit();
        Log::catat('hold_stok', 'hold_stok', $id, "$jumlah unit, $mulai s.d. $selesai");
        return ['id_hold' => $id];
    }

    public static function hold(int $idHold, int $idUser): ?array
    {
        return Database::run(
            'SELECT h.*, b.nama_barang, b.harga_sewa, t.nama_toko,
                    TIMESTAMPDIFF(SECOND, NOW(), h.waktu_kadaluarsa) AS sisa_detik
             FROM hold_stok h JOIN barang b ON b.id_barang = h.id_barang JOIN toko t ON t.id_toko = b.id_toko
             WHERE h.id_hold = ? AND h.id_user = ?',
            [$idHold, $idUser]
        )->fetch() ?: null;
    }

    public static function batalHold(int $idHold, int $idUser): void
    {
        Database::run('UPDATE hold_stok SET status = "dilepas" WHERE id_hold = ? AND id_user = ? AND status = "aktif"', [$idHold, $idUser]);
        Log::catat('lepas_hold', 'hold_stok', $idHold, 'Dibatalkan pelanggan');
    }

    /* ---------- Blokir ketersediaan (unit dipakai di luar website) ---------- */

    public static function blokirToko(int $idToko): array
    {
        return Database::run(
            'SELECT k.*, b.nama_barang FROM blokir_ketersediaan k JOIN barang b ON b.id_barang = k.id_barang
             WHERE b.id_toko = ? ORDER BY k.tgl_mulai DESC',
            [$idToko]
        )->fetchAll();
    }

    public static function blokir(int $idToko, array $d): string
    {
        $jumlah = (int) $d['jumlah'];
        if (!Barang::milik((int) $d['id_barang'], $idToko)) {
            return 'Barang tidak ditemukan.';
        }
        if ($d['tgl_selesai'] < $d['tgl_mulai'] || $jumlah < 1) {
            return 'Tanggal atau jumlah tidak valid.';
        }
        $kosong = self::hitung((int) $d['id_barang'], $d['tgl_mulai'], $d['tgl_selesai']);
        if ($jumlah > $kosong) {
            return "Hanya $kosong unit yang kosong pada rentang itu.";
        }
        Database::run(
            'INSERT INTO blokir_ketersediaan (id_barang, tgl_mulai, tgl_selesai, jumlah, alasan) VALUES (?, ?, ?, ?, ?)',
            [$d['id_barang'], $d['tgl_mulai'], $d['tgl_selesai'], $jumlah, trim($d['alasan'])]
        );
        Log::catat('blokir_unit', 'blokir_ketersediaan', (int) Database::get()->lastInsertId(), trim($d['alasan']));
        return '';
    }

    public static function hapusBlokir(int $id, int $idToko): void
    {
        Database::run(
            'DELETE k FROM blokir_ketersediaan k JOIN barang b ON b.id_barang = k.id_barang WHERE k.id_blokir = ? AND b.id_toko = ?',
            [$id, $idToko]
        );
        Log::catat('hapus_blokir', 'blokir_ketersediaan', $id);
    }
}
