<?php
namespace App;

/**
 * Alur pesanan:
 * menunggu_keputusan -> menunggu_dibayar -> siap_diserahkan -> sedang_dipakai
 *   -> menunggu_dikembalikan -> selesai   (atau menunggu_keputusan -> ditolak)
 */
class Pesanan
{
    private const SELECT = 'SELECT p.*, b.nama_barang, b.harga_sewa, b.id_toko, t.nama_toko, t.kota, t.id_user AS id_penyedia,
        u.nama AS nama_pelanggan, u.no_hp AS hp_pelanggan, up.no_hp AS hp_penyedia,
        (SELECT path_file FROM media_barang m WHERE m.id_barang = b.id_barang AND m.jenis = "gambar" LIMIT 1) AS foto,
        pb.metode, pb.nominal, pb.tgl_konfirmasi AS tgl_bayar, st.tgl_serah, st.catatan_kondisi,
        pg.tgl_kembali, pg.kondisi_barang, pg.tgl_konfirmasi AS tgl_konfirmasi_kembali
        FROM pesanan p
        JOIN barang b ON b.id_barang = p.id_barang JOIN toko t ON t.id_toko = b.id_toko
        JOIN users u ON u.id_user = p.id_user JOIN users up ON up.id_user = t.id_user
        LEFT JOIN pembayaran pb ON pb.id_pesanan = p.id_pesanan
        LEFT JOIN serah_terima st ON st.id_pesanan = p.id_pesanan
        LEFT JOIN pengembalian pg ON pg.id_pesanan = p.id_pesanan';

    /** Pelanggan mengirim permintaan sewa dari hold yang masih aktif. */
    public static function ajukan(int $idHold, int $idUser): array
    {
        $h = Ketersediaan::hold($idHold, $idUser);
        if (!$h || $h['status'] !== 'aktif' || $h['sisa_detik'] <= 0) {
            return ['error' => 'Waktu penahanan sudah habis. Silakan cek ketersediaan lagi.'];
        }
        $total = Ketersediaan::lamaHari($h['tgl_mulai'], $h['tgl_selesai']) * $h['jumlah'] * $h['harga_sewa'];
        $kode = 'SWN-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

        $db = Database::get();
        $db->beginTransaction();
        Database::run(
            'INSERT INTO pesanan (kode_pesanan, id_user, id_barang, id_hold, tgl_mulai, tgl_selesai, jumlah, total_harga)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$kode, $idUser, $h['id_barang'], $idHold, $h['tgl_mulai'], $h['tgl_selesai'], $h['jumlah'], $total]
        );
        $id = (int) $db->lastInsertId();
        // Hold berlanjut sebagai pesanan menunggu keputusan (stok tetap terkunci lewat tabel pesanan)
        Database::run('UPDATE hold_stok SET status = "diajukan" WHERE id_hold = ?', [$idHold]);
        Database::run('INSERT INTO pembayaran (id_pesanan, metode, nominal) VALUES (?, "transfer", ?)', [$id, $total]);
        $db->commit();
        Log::catat('ajukan_sewa', 'pesanan', $id, $kode);
        return ['id_pesanan' => $id, 'kode' => $kode];
    }

    public static function cari(int $id): ?array
    {
        return Database::run(self::SELECT . ' WHERE p.id_pesanan = ?', [$id])->fetch() ?: null;
    }

    public static function milikPelanggan(int $idUser): array
    {
        return Database::run(self::SELECT . ' WHERE p.id_user = ? ORDER BY p.id_pesanan DESC', [$idUser])->fetchAll();
    }

    public static function milikToko(int $idToko, string $status = ''): array
    {
        $sql = self::SELECT . ' WHERE b.id_toko = ?';
        $p = [$idToko];
        if ($status) {
            $sql .= ' AND p.status_pesanan = ?';
            $p[] = $status;
        }
        return Database::run($sql . ' ORDER BY p.id_pesanan DESC', $p)->fetchAll();
    }

    public static function semua(string $status = ''): array
    {
        return $status
            ? Database::run(self::SELECT . ' WHERE p.status_pesanan = ? ORDER BY p.id_pesanan DESC', [$status])->fetchAll()
            : Database::run(self::SELECT . ' ORDER BY p.id_pesanan DESC')->fetchAll();
    }

    /** Aksi penyedia; status hanya boleh maju sesuai urutan alur. */
    public static function aksiPenyedia(int $id, int $idToko, string $aksi, array $d): string
    {
        $p = self::cari($id);
        if (!$p || (int) $p['id_toko'] !== $idToko) {
            return 'Pesanan tidak ditemukan.';
        }
        $syarat = ['terima' => 'menunggu_keputusan', 'tolak' => 'menunggu_keputusan', 'bayar' => 'menunggu_dibayar',
                   'serah' => 'siap_diserahkan', 'kembali' => 'menunggu_dikembalikan'];
        if (($syarat[$aksi] ?? null) !== $p['status_pesanan']) {
            return 'Aksi tidak sesuai dengan status pesanan saat ini.';
        }
        $db = Database::get();
        $db->beginTransaction();
        switch ($aksi) {
            case 'terima':
                self::ubah($id, 'menunggu_dibayar');
                Database::run('UPDATE hold_stok SET status = "dikonversi" WHERE id_hold = ?', [$p['id_hold']]);
                break;
            case 'tolak':
                if (trim($d['alasan'] ?? '') === '') {
                    $db->rollBack();
                    return 'Alasan penolakan wajib diisi.';
                }
                Database::run('UPDATE pesanan SET status_pesanan = "ditolak", alasan_penolakan = ? WHERE id_pesanan = ?', [trim($d['alasan']), $id]);
                Database::run('UPDATE hold_stok SET status = "dilepas" WHERE id_hold = ?', [$p['id_hold']]);
                break;
            case 'bayar':
                if (!in_array($d['metode'] ?? '', ['tunai', 'transfer', 'e-wallet'], true) || (float) ($d['nominal'] ?? 0) <= 0) {
                    $db->rollBack();
                    return 'Metode dan nominal pembayaran wajib diisi.';
                }
                Database::run(
                    'UPDATE pembayaran SET metode = ?, nominal = ?, status = "terkonfirmasi", tgl_konfirmasi = NOW() WHERE id_pesanan = ?',
                    [$d['metode'], $d['nominal'], $id]
                );
                self::ubah($id, 'siap_diserahkan');
                break;
            case 'serah':
                Database::run('INSERT INTO serah_terima (id_pesanan, tgl_serah, catatan_kondisi) VALUES (?, NOW(), ?)', [$id, trim($d['catatan'] ?? '')]);
                self::ubah($id, 'sedang_dipakai');
                break;
            case 'kembali':
                Database::run(
                    'UPDATE pengembalian SET status = "terkonfirmasi", kondisi_barang = ?, tgl_konfirmasi = NOW() WHERE id_pesanan = ?',
                    [trim($d['kondisi'] ?? 'Baik'), $id]
                );
                self::ubah($id, 'selesai'); // unit otomatis kosong lagi karena status selesai tidak dihitung
                break;
        }
        $db->commit();
        Log::catat('pesanan_' . $aksi, 'pesanan', $id, $p['kode_pesanan']);
        return '';
    }

    /** Pelanggan menyatakan barang sudah dikembalikan. */
    public static function ajukanPengembalian(int $id, int $idUser, string $catatan): string
    {
        $p = self::cari($id);
        if (!$p || (int) $p['id_user'] !== $idUser || $p['status_pesanan'] !== 'sedang_dipakai') {
            return 'Pengembalian tidak dapat diajukan untuk pesanan ini.';
        }
        Database::run('INSERT INTO pengembalian (id_pesanan, tgl_kembali, kondisi_barang) VALUES (?, NOW(), ?)', [$id, trim($catatan)]);
        self::ubah($id, 'menunggu_dikembalikan');
        Log::catat('ajukan_pengembalian', 'pesanan', $id, $p['kode_pesanan']);
        return '';
    }

    private static function ubah(int $id, string $status): void
    {
        Database::run('UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?', [$status, $id]);
    }
}
