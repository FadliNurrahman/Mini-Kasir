<?php
declare(strict_types=1);

namespace App\Config;

use PDO;

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $host = '127.0.0.1';
            $db   = 'mini_kasir';
            $user = 'root';
            $pass = ''; // Sesuaikan dengan password MySQL lokalmu

            $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";

            self::$instance = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lempar exception jika query error
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Hasil berupa associative array
                PDO::ATTR_EMULATE_PREPARES   => false,                  // Gunakan native prepared statement
            ]);
        }

        return self::$instance;
    }
}