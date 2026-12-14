<?php
namespace App;

/** Profil toko penyedia dan proses verifikasi oleh admin. */
class Toko
{
    public static function milikUser(int $idUser): ?array
    {
        return Database::run('SELECT * FROM toko WHERE id_user = ?', [$idUser])->fetch() ?: null;
    }

    /** Menyimpan data toko lalu mengajukannya (kembali) untuk diverifikasi. */
    public static function ajukan(int $idUser, array $d, ?string $bukti): void
    {
        $toko = self::milikUser($idUser);
        if ($toko) {
            Database::run(
                'UPDATE toko SET nama_toko = ?, alamat = ?, kota = ?, bukti_identitas = COALESCE(?, bukti_identitas),
                 status_verifikasi = "menunggu", catatan_admin = NULL WHERE id_toko = ?',
                [$d['nama_toko'], $d['alamat'], $d['kota'], $bukti, $toko['id_toko']]
            );
            $id = $toko['id_toko'];
        } else {
            Database::run(
                'INSERT INTO toko (id_user, nama_toko, alamat, kota, bukti_identitas) VALUES (?, ?, ?, ?, ?)',
                [$idUser, $d['nama_toko'], $d['alamat'], $d['kota'], $bukti]
            );
            $id = (int) Database::get()->lastInsertId();
        }
        Log::catat('ajukan_verifikasi', 'toko', $id, $d['nama_toko']);
    }

    public static function semua(string $status = ''): array
    {
        $sql = 'SELECT t.*, u.nama, u.email, u.no_hp, (SELECT COUNT(*) FROM barang b WHERE b.id_toko = t.id_toko) AS jml_barang
                FROM toko t JOIN users u ON u.id_user = t.id_user';
        return $status
            ? Database::run("$sql WHERE t.status_verifikasi = ? ORDER BY t.id_toko DESC", [$status])->fetchAll()
            : Database::run("$sql ORDER BY FIELD(t.status_verifikasi,'menunggu','perlu_perbaikan','disetujui','ditolak'), t.id_toko DESC")->fetchAll();
    }

    /** Keputusan admin: disetujui, perlu_perbaikan, atau ditolak. */
    public static function verifikasi(int $idToko, int $idAdmin, string $status, string $catatan): void
    {
        if (!in_array($status, ['disetujui', 'perlu_perbaikan', 'ditolak'], true)) {
            return;
        }
        Database::run(
            'UPDATE toko SET status_verifikasi = ?, catatan_admin = ?, id_admin = ?, tgl_verifikasi = NOW() WHERE id_toko = ?',
            [$status, $catatan ?: null, $idAdmin, $idToko]
        );
        Log::catat('verifikasi_toko', 'toko', $idToko, $status . ($catatan ? ": $catatan" : ''));
    }
}
