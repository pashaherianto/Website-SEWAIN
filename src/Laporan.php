<?php
namespace App;

/** Ringkasan angka untuk dashboard admin dan penyedia. */
class Laporan
{
    private const LUNAS = "('siap_diserahkan','sedang_dipakai','menunggu_dikembalikan','selesai')";

    public static function admin(): array
    {
        $q = fn(string $sql) => Database::run($sql)->fetchColumn();
        return [
            'pelanggan'   => $q('SELECT COUNT(*) FROM users WHERE role = "pelanggan"'),
            'toko'        => $q('SELECT COUNT(*) FROM toko WHERE status_verifikasi = "disetujui"'),
            'verifikasi'  => $q('SELECT COUNT(*) FROM toko WHERE status_verifikasi = "menunggu"'),
            'barang'      => $q('SELECT COUNT(*) FROM barang WHERE status_aktif = 1'),
            'pesanan'     => $q('SELECT COUNT(*) FROM pesanan'),
            'nilai'       => $q('SELECT COALESCE(SUM(total_harga), 0) FROM pesanan WHERE status_pesanan IN ' . self::LUNAS),
        ];
    }

    public static function perStatus(): array
    {
        return Database::run('SELECT status_pesanan, COUNT(*) AS jml FROM pesanan GROUP BY status_pesanan')->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public static function perToko(): array
    {
        return Database::run(
            'SELECT t.nama_toko, t.kota, COUNT(p.id_pesanan) AS jml_pesanan,
                    COALESCE(SUM(CASE WHEN p.status_pesanan IN ' . self::LUNAS . ' THEN p.total_harga END), 0) AS nilai
             FROM toko t LEFT JOIN barang b ON b.id_toko = t.id_toko LEFT JOIN pesanan p ON p.id_barang = b.id_barang
             WHERE t.status_verifikasi = "disetujui" GROUP BY t.id_toko ORDER BY nilai DESC'
        )->fetchAll();
    }

    public static function penyedia(int $idToko): array
    {
        $r = Database::run(
            'SELECT COUNT(*) AS total,
                    SUM(p.status_pesanan = "menunggu_keputusan") AS baru,
                    SUM(p.status_pesanan IN ("sedang_dipakai","menunggu_dikembalikan")) AS dipakai,
                    COALESCE(SUM(CASE WHEN p.status_pesanan IN ' . self::LUNAS . ' THEN p.total_harga END), 0) AS nilai
             FROM pesanan p JOIN barang b ON b.id_barang = p.id_barang WHERE b.id_toko = ?',
            [$idToko]
        )->fetch();
        $r['barang'] = Database::run('SELECT COUNT(*) FROM barang WHERE id_toko = ? AND status_aktif = 1', [$idToko])->fetchColumn();
        return $r;
    }
}
