<?php
namespace App;

/** Data barang sewaan, kategori, dan media (gambar/video). */
class Barang
{
    private const SELECT = 'SELECT b.*, k.nama_kategori, t.nama_toko, t.kota, t.id_user AS id_penyedia,
        (SELECT path_file FROM media_barang m WHERE m.id_barang = b.id_barang AND m.jenis = "gambar" ORDER BY m.id_media LIMIT 1) AS foto
        FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori JOIN toko t ON t.id_toko = b.id_toko';

    /** Katalog publik: hanya barang aktif dari toko yang sudah diverifikasi. */
    public static function katalog(string $cari = '', int $kategori = 0, string $kota = ''): array
    {
        $sql = self::SELECT . ' WHERE b.status_aktif = 1 AND t.status_verifikasi = "disetujui" AND b.nama_barang LIKE ?';
        $p = ['%' . $cari . '%'];
        if ($kategori) {
            $sql .= ' AND b.id_kategori = ?';
            $p[] = $kategori;
        }
        if ($kota !== '') {
            $sql .= ' AND t.kota = ?';
            $p[] = $kota;
        }
        return Database::run($sql . ' ORDER BY b.id_barang DESC', $p)->fetchAll();
    }

    public static function cari(int $id): ?array
    {
        return Database::run(self::SELECT . ' WHERE b.id_barang = ?', [$id])->fetch() ?: null;
    }

    public static function milikToko(int $idToko): array
    {
        return Database::run(self::SELECT . ' WHERE b.id_toko = ? ORDER BY b.id_barang DESC', [$idToko])->fetchAll();
    }

    /** Memastikan barang memang milik toko tertentu (untuk aksi penyedia). */
    public static function milik(int $idBarang, int $idToko): ?array
    {
        $b = self::cari($idBarang);
        return $b && (int) $b['id_toko'] === $idToko ? $b : null;
    }

    public static function kategori(): array
    {
        return Database::run('SELECT * FROM kategori ORDER BY nama_kategori')->fetchAll();
    }

    public static function daftarKota(): array
    {
        return Database::run('SELECT DISTINCT kota FROM toko WHERE status_verifikasi = "disetujui" ORDER BY kota')->fetchAll(\PDO::FETCH_COLUMN);
    }

    public static function simpan(int $idToko, array $d, int $id = 0): int
    {
        $data = [$d['id_kategori'], trim($d['nama_barang']), trim($d['deskripsi']), $d['harga_sewa'], $d['total_stok'], isset($d['status_aktif']) ? 1 : 0];
        if ($id) {
            Database::run(
                'UPDATE barang SET id_kategori = ?, nama_barang = ?, deskripsi = ?, harga_sewa = ?, total_stok = ?, status_aktif = ?
                 WHERE id_barang = ? AND id_toko = ?',
                [...$data, $id, $idToko]
            );
            Log::catat('ubah_barang', 'barang', $id, $d['nama_barang']);
            return $id;
        }
        Database::run(
            'INSERT INTO barang (id_kategori, nama_barang, deskripsi, harga_sewa, total_stok, status_aktif, id_toko) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [...$data, $idToko]
        );
        $id = (int) Database::get()->lastInsertId();
        Log::catat('tambah_barang', 'barang', $id, $d['nama_barang']);
        return $id;
    }

    /** Barang yang sudah pernah dipesan dinonaktifkan saja agar riwayat tetap utuh. */
    public static function hapus(int $id, int $idToko): string
    {
        if (!self::milik($id, $idToko)) {
            return 'Barang tidak ditemukan.';
        }
        if (Database::run('SELECT 1 FROM pesanan WHERE id_barang = ? LIMIT 1', [$id])->fetch()) {
            Database::run('UPDATE barang SET status_aktif = 0 WHERE id_barang = ?', [$id]);
            Log::catat('nonaktifkan_barang', 'barang', $id);
            return 'Barang punya riwayat pesanan, jadi dinonaktifkan (tidak tampil di katalog).';
        }
        foreach (self::media($id) as $m) {
            @unlink(__DIR__ . '/../uploads/barang/' . $m['path_file']);
        }
        Database::run('DELETE FROM barang WHERE id_barang = ?', [$id]);
        Log::catat('hapus_barang', 'barang', $id);
        return '';
    }

    public static function media(int $idBarang): array
    {
        return Database::run('SELECT * FROM media_barang WHERE id_barang = ? ORDER BY jenis, id_media', [$idBarang])->fetchAll();
    }

    public static function tambahMedia(int $idBarang, string $path, string $jenis): void
    {
        Database::run('INSERT INTO media_barang (id_barang, jenis, path_file) VALUES (?, ?, ?)', [$idBarang, $jenis, $path]);
    }

    public static function hapusMedia(int $idMedia, int $idToko): void
    {
        $m = Database::run(
            'SELECT m.* FROM media_barang m JOIN barang b ON b.id_barang = m.id_barang WHERE m.id_media = ? AND b.id_toko = ?',
            [$idMedia, $idToko]
        )->fetch();
        if ($m) {
            @unlink(__DIR__ . '/../uploads/barang/' . $m['path_file']);
            Database::run('DELETE FROM media_barang WHERE id_media = ?', [$idMedia]);
        }
    }
}
