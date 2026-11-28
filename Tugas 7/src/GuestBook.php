<?php

declare(strict_types=1);

/**
 * Kelas GuestBook
 *
 * Mengelola koneksi basis data PDO, validasi masukan, penyimpanan,
 * dan pengambilan data buku tamu perpustakaan secara aman.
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
     * Memvalidasi masukan formulir buku tamu sesuai ketentuan spesifikasi.
     *
     * @param string $nama  Nama pengunjung.
     * @param string $email Alamat email pengunjung.
     * @param string $pesan Isi pesan pengunjung.
     *
     * @return array<string, string> Daftar pesan galat per kolom (kosong jika valid).
     */
    public function validateInput(string $nama, string $email, string $pesan): array
    {
        $errors = [];

        $cleanNama  = trim($nama);
        $cleanEmail = trim($email);
        $cleanPesan = trim($pesan);

        if ($cleanNama === '') {
            $errors['nama'] = 'Nama pengunjung tidak boleh kosong.';
        } elseif (mb_strlen($cleanNama, 'UTF-8') > 100) {
            $errors['nama'] = 'Nama pengunjung maksimal 100 karakter.';
        }

        if ($cleanEmail === '') {
            $errors['email'] = 'Alamat email wajib diisi.';
        } elseif (filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Format alamat email tidak valid.';
        } elseif (mb_strlen($cleanEmail, 'UTF-8') > 150) {
            $errors['email'] = 'Alamat email maksimal 150 karakter.';
        }

        if ($cleanPesan === '') {
            $errors['pesan'] = 'Pesan buku tamu wajib diisi.';
        } elseif (mb_strlen($cleanPesan, 'UTF-8') < 5) {
            $errors['pesan'] = 'Pesan harus terdiri dari minimal 5 karakter.';
        }

        return $errors;
    }

    /**
     * Menyimpan entri buku tamu baru menggunakan prepared statement INSERT.
     *
     * @param string $nama  Nama pengunjung.
     * @param string $email Alamat email pengunjung.
     * @param string $pesan Isi pesan pengunjung.
     *
     * @return bool True jika data berhasil disimpan.
     *
     * @throws InvalidArgumentException Jika data masukan tidak lolos validasi.
     * @throws PDOException             Jika eksekusi query gagal.
     */
    public function addEntry(string $nama, string $email, string $pesan): bool
    {
        $errors = $this->validateInput($nama, $email, $pesan);
        if (!empty($errors)) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        $sql = 'INSERT INTO buku_tamu (nama, email, pesan, tanggal_kirim)
                VALUES (:nama, :email, :pesan, NOW())';

        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute([
            ':nama'  => trim($nama),
            ':email' => trim($email),
            ':pesan' => trim($pesan),
        ]);
    }

    /**
     * Mengambil seluruh daftar entri buku tamu menggunakan prepared statement SELECT.
     *
     * @return array<int, array<string, mixed>> Daftar entri diurutkan dari terbaru.
     *
     * @throws PDOException Jika eksekusi query gagal.
     */
    public function getAllEntries(): array
    {
        $sql = 'SELECT id, nama, email, pesan, tanggal_kirim
                FROM buku_tamu
                ORDER BY tanggal_kirim DESC, id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Mengembalikan instance PDO aktif.
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }
}