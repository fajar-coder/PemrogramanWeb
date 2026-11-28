<?php

declare(strict_types=1);

/**
 * Kelas GuestBook
 *
 * Mengelola koneksi basis data PDO dan skema tabel `buku_tamu`
 * untuk modul buku tamu digital perpustakaan.
 *
 * Skema SQL Tabel `buku_tamu`:
 * CREATE TABLE IF NOT EXISTS buku_tamu (
 *     id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 *     nama VARCHAR(100) NOT NULL,
 *     email VARCHAR(150) NOT NULL,
 *     pesan TEXT NOT NULL,
 *     tanggal_kirim DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
 * ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
 */
class GuestBook
{
    private PDO $pdo;

    /**
     * Inisialisasi koneksi PDO dan memastikan tabel `buku_tamu` tersedia.
     *
     * @param PDO|null             $pdo    Instance PDO opsional (dependency injection).
     * @param array<string, mixed> $config Konfigurasi koneksi default untuk MySQL lokal.
     *
     * @throws PDOException Jika koneksi ke basis data gagal.
     */
    public function __construct(?PDO $pdo = null, array $config = [])
    {
        if ($pdo instanceof PDO) {
            $this->pdo = $pdo;
            $this->configurePdoAttributes();
            $this->initializeSchema();
            return;
        }

        $defaultConfig = [
            'host'     => '127.0.0.1',
            'port'     => '3306',
            'dbname'   => 'perpustakaan_db',
            'username' => 'root',
            'password' => '',
            'charset'  => 'utf8mb4',
        ];

        $cfg = array_merge($defaultConfig, $config);

        $dsn = sprintf(
            'mysql:host=%s;port=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['charset']
        );

        $this->pdo = new PDO($dsn, (string) $cfg['username'], (string) $cfg['password']);
        $this->configurePdoAttributes();

        $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $cfg['dbname']);
        $this->pdo->exec(
            "CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $this->pdo->exec("USE `{$dbName}`");

        $this->initializeSchema();
    }

    /**
     * Mengatur atribut keamanan dan mode pengambilan data pada objek PDO.
     */
    private function configurePdoAttributes(): void
    {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }

    /**
     * Membuat tabel `buku_tamu` apabila belum tersedia di basis data.
     */
    private function initializeSchema(): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS buku_tamu (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nama VARCHAR(100) NOT NULL,
                email VARCHAR(150) NOT NULL,
                pesan TEXT NOT NULL,
                tanggal_kirim DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
            SQL;
        } else {
            $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS buku_tamu (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nama VARCHAR(100) NOT NULL,
                email VARCHAR(150) NOT NULL,
                pesan TEXT NOT NULL,
                tanggal_kirim DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL;
        }

        $this->pdo->exec($sql);
    }

    /**
     * Mengembalikan instance PDO aktif.
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }
}