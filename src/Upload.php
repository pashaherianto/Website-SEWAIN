<?php
namespace App;

use RuntimeException;

/** Validasi dan penyimpanan file unggahan (gambar, video, bukti identitas). */
class Upload
{
    private const TIPE = [
        'image/jpeg' => ['jpg', 'gambar'], 'image/png' => ['png', 'gambar'], 'image/webp' => ['webp', 'gambar'],
        'video/mp4' => ['mp4', 'video'], 'video/webm' => ['webm', 'video'], 'application/pdf' => ['pdf', 'dokumen'],
    ];

    /**
     * @param array $file  satu elemen dari $_FILES
     * @param string $folder subfolder di dalam uploads/
     * @param array $jenis  jenis yang diizinkan: gambar, video, dokumen
     * @return array{0:string,1:string} [nama file, jenis]
     */
    public static function simpan(array $file, string $folder, array $jenis, int $maksMb = 10): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('File gagal diunggah.');
        }
        $mime = mime_content_type($file['tmp_name']);
        if (!isset(self::TIPE[$mime]) || !in_array(self::TIPE[$mime][1], $jenis, true)) {
            throw new RuntimeException('Tipe file tidak diizinkan.');
        }
        if ($file['size'] > $maksMb * 1024 * 1024) {
            throw new RuntimeException("Ukuran file maksimal {$maksMb} MB.");
        }
        $nama = bin2hex(random_bytes(8)) . '.' . self::TIPE[$mime][0];
        if (!move_uploaded_file($file['tmp_name'], __DIR__ . "/../uploads/$folder/$nama")) {
            throw new RuntimeException('File tidak dapat disimpan.');
        }
        return [$nama, self::TIPE[$mime][1]];
    }

    /** Mengubah input multiple $_FILES menjadi daftar file. */
    public static function daftar(array $files): array
    {
        $hasil = [];
        foreach ((array) ($files['name'] ?? []) as $i => $nama) {
            if ($nama !== '') {
                $hasil[] = ['name' => $nama, 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
            }
        }
        return $hasil;
    }
}
