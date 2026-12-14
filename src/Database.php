<?php
namespace App;

use PDO;
use PDOException;

/** Koneksi tunggal (singleton) ke MySQL menggunakan PDO. */
class Database
{
    private const HOST = 'localhost';
    private const NAME = 'sewain';
    private const USER = 'root';
    private const PASS = '';

    private static ?PDO $pdo = null;

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=' . self::HOST . ';dbname=' . self::NAME . ';charset=utf8mb4',
                    self::USER,
                    self::PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]
                );
            } catch (PDOException $e) {
                http_response_code(500);
                die('Koneksi database gagal. Pastikan MySQL menyala dan database "sewain" sudah di-import.');
            }
        }
        return self::$pdo;
    }

    /** Menjalankan query dengan prepared statement. */
    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::get()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
