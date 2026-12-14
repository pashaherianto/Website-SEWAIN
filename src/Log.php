<?php
namespace App;

/** Mencatat jejak aktivitas pengguna ke tabel log_aktivitas. */
class Log
{
    public static function catat(string $aksi, ?string $tabel = null, ?int $idTerkait = null, string $ket = '', ?int $idUser = null): void
    {
        Database::run(
            'INSERT INTO log_aktivitas (id_user, aksi, tabel_terkait, id_terkait, keterangan) VALUES (?, ?, ?, ?, ?)',
            [$idUser ?? Auth::id(), $aksi, $tabel, $idTerkait, $ket]
        );
    }

    public static function terbaru(int $limit = 100): array
    {
        return Database::run(
            'SELECT l.*, u.nama, u.role FROM log_aktivitas l LEFT JOIN users u ON u.id_user = l.id_user
             ORDER BY l.id_log DESC LIMIT ' . (int) $limit
        )->fetchAll();
    }
}
