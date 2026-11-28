# Perancangan Basis Data Relasional: Sistem E-Library Kampus

- **Nama:** Efraim Imanuel Parasak
- **Mata Kuliah:** Pemrograman Web
- **Topik:** Pemodelan Basis Data Relasional & Normalisasi (Modul 6)
- **Berkas:** `06-tugas-pemodelan-database.md`

---

## 1. Skenario dan Analisis Kebutuhan Sistem

Sistem **E-Library Kampus** dirancang untuk mengelola sirkulasi peminjaman dan pengembalian buku perpustakaan secara terkomputerisasi. Basis data harus mampu mencatat master data mahasiswa, katalog buku, informasi penerbit, serta riwayat transaksi peminjaman dan pengembalian secara akurat tanpa redundansi data.

### Aturan Bisnis (*Business Rules*)

1. **Mahasiswa & Peminjaman:** Satu mahasiswa berstatus aktif dapat melakukan banyak transaksi peminjaman (`1:N`), sedangkan setiap transaksi peminjaman hanya dimiliki oleh satu mahasiswa.
2. **Penerbit & Buku:** Satu penerbit dapat menerbitkan banyak judul buku (`1:N`), sedangkan setiap judul buku terdaftar di bawah satu penerbit utama.
3. **Transaksi Peminjaman & Buku:** Dalam satu kali transaksi peminjaman, mahasiswa dapat meminjam lebih dari satu judul buku sekaligus (`M:N`). Relasi `M:N` ini dipecah menggunakan entitas asosiatif **Detail Peminjaman** untuk mencatat tanggal kembali, status pengembalian, dan denda per item buku.
4. **Integritas Stok:** Jumlah buku yang dipinjam tidak boleh melebihi `stok_tersedia` pada katalog buku.

---

## 2. Identifikasi Entitas, Atribut, Primary Key, dan Foreign Key

Berdasarkan analisis kebutuhan, sistem terdiri atas **4 entitas inti** (dengan entitas **Transaksi Peminjaman** yang didekomposisi secara logis menjadi header `peminjaman` dan detail item `detail_peminjaman` pada bentuk normal ketiga):

| No | Entitas | Peran Entitas | Primary Key (PK) | Foreign Key (FK) | Atribut Non-Kunci |
| :---: | :--- | :--- | :--- | :--- | :--- |
| 1 | `mahasiswa` | Master peminjam | `nim` | — | `nama_mahasiswa`, `email_mahasiswa` (UK), `prodi`, `angkatan`, `status_aktif` |
| 2 | `penerbit` | Master penerbit buku | `id_penerbit` | — | `nama_penerbit`, `kota_penerbit`, `email_penerbit`, `no_telepon` |
| 3 | `buku` | Master katalog buku | `isbn` | `id_penerbit` → `penerbit(id_penerbit)` | `judul_buku`, `penulis`, `tahun_terbit`, `kategori`, `stok_tersedia` |
| 4 | `peminjaman` | Header transaksi peminjaman | `kode_pinjam` | `nim` → `mahasiswa(nim)` | `tgl_pinjam`, `tgl_jatuh_tempo`, `keterangan` |
| 5 | `detail_peminjaman` | Detail item buku & pengembalian | `id_detail` | `kode_pinjam` → `peminjaman(kode_pinjam)`, `isbn` → `buku(isbn)` | `qty_pinjam`, `tgl_kembali`, `status_kembali`, `denda` |

### Ringkasan Kardinalitas Relasi Logis

- **`mahasiswa` (1) —— (0..N) `peminjaman`:** Satu mahasiswa dapat memiliki nol atau banyak catatan transaksi peminjaman.
- **`penerbit` (1) —— (0..N) `buku`:** Satu penerbit dapat menerbitkan nol atau banyak buku.
- **`peminjaman` (1) —— (1..N) `detail_peminjaman`:** Setiap transaksi peminjaman wajib memuat minimal satu item buku.
- **`buku` (1) —— (0..N) `detail_peminjaman`:** Satu judul buku dapat muncul pada banyak catatan riwayat detail peminjaman.

---

## 3. Simulasi Normalisasi (UNF → 1NF → 2NF → 3NF)

### Tahap 0: Unnormalized Form (UNF)

Pada kondisi awal, seluruh catatan peminjaman dicatat dalam satu lembar log tunggal dengan atribut bernilai jamak (*repeating groups*) ketika mahasiswa meminjam lebih dari satu buku dalam satu transaksi.

| kode_pinjam | tgl_pinjam | tgl_jatuh_tempo | nim | nama_mahasiswa | prodi | daftar_buku (isbn, judul_buku, id_penerbit, nama_penerbit, kota_penerbit, qty, status_kembali, denda) |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `PJM-001` | `2026-09-28` | `2026-10-05` | `D121241001` | Andi Pratama | Teknik Informatika | • `9786020321110`, *Basis Data Lanjut*, `10`, Informatika, Bandung, `1`, `Kembali`, `0`<br>• `9786020322226`, *Algoritma C++*, `10`, Informatika, Bandung, `1`, `Dipinjam`, `0` |
| `PJM-002` | `2026-09-29` | `2026-10-06` | `D121241001` | Andi Pratama | Teknik Informatika | • `9789792953121`, *Pemrograman Web*, `20`, Andi Publisher, Yogyakarta, `1`, `Dipinjam`, `0` |

**Permasalahan UNF:** Terdapat *repeating groups* pada kolom `daftar_buku`, duplikasi identitas mahasiswa dan penerbit, serta rentan terhadap anomali penyisipan (*insert*), pembaruan (*update*), dan penghapusan (*delete*).

---

### Tahap 1: First Normal Form (1NF)

**Syarat 1NF:** Menghilangkan seluruh *repeating groups* sehingga setiap sel menyimpan nilai atomik dan menentukan *composite Primary Key* sementara `(kode_pinjam, isbn)`.

| kode_pinjam (PK) | isbn (PK) | tgl_pinjam | tgl_jatuh_tempo | nim | nama_mahasiswa | prodi | judul_buku | id_penerbit | nama_penerbit | kota_penerbit | qty_pinjam | status_kembali | denda |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `PJM-001` | `9786020321110` | `2026-09-28` | `2026-10-05` | `D121241001` | Andi Pratama | Teknik Informatika | Basis Data Lanjut | `10` | Informatika | Bandung | `1` | `Kembali` | `0` |
| `PJM-001` | `9786020322226` | `2026-09-28` | `2026-10-05` | `D121241001` | Andi Pratama | Teknik Informatika | Algoritma C++ | `10` | Informatika | Bandung | `1` | `Dipinjam` | `0` |
| `PJM-002` | `9789792953121` | `2026-09-29` | `2026-10-06` | `D121241001` | Andi Pratama | Teknik Informatika | Pemrograman Web | `20` | Andi Publisher | Yogyakarta | `1` | `Dipinjam` | `0` |

**Permasalahan 1NF (Partial Dependency):**
- Atribut `tgl_pinjam`, `tgl_jatuh_tempo`, `nim`, `nama_mahasiswa`, dan `prodi` hanya bergantung pada sebagian kunci (`kode_pinjam`).
- Atribut `judul_buku`, `id_penerbit`, `nama_penerbit`, dan `kota_penerbit` hanya bergantung pada sebagian kunci (`isbn`).

---

### Tahap 2: Second Normal Form (2NF)

**Syarat 2NF:** Sudah memenuhi 1NF dan menghilangkan seluruh ketergantungan parsial (*partial dependency*) dengan memisahkan entitas berdasarkan determinan utamanya:

1. **Relasi `peminjaman_2nf`:** `(kode_pinjam [PK], tgl_pinjam, tgl_jatuh_tempo, nim, nama_mahasiswa, email_mahasiswa, prodi)`
2. **Relasi `buku_2nf`:** `(isbn [PK], judul_buku, penulis, tahun_terbit, kategori, stok_tersedia, id_penerbit, nama_penerbit, kota_penerbit)`
3. **Relasi `detail_peminjaman`:** `(id_detail [PK], kode_pinjam [FK], isbn [FK], qty_pinjam, tgl_kembali, status_kembali, denda)`

**Permasalahan 2NF (Transitive Dependency):**
- Pada `peminjaman_2nf`: `kode_pinjam → nim → {nama_mahasiswa, email_mahasiswa, prodi}` (data mahasiswa bergantung secara transitif melalui `nim`).
- Pada `buku_2nf`: `isbn → id_penerbit → {nama_penerbit, kota_penerbit}` (data penerbit bergantung secara transitif melalui `id_penerbit`).

---

### Tahap 3: Third Normal Form (3NF)

**Syarat 3NF:** Sudah memenuhi 2NF dan seluruh atribut non-kunci tidak memiliki ketergantungan transitif (*transitive dependency*) terhadap Primary Key. Atribut mahasiswa dan penerbit dipisahkan menjadi tabel master mandiri:

1. **`mahasiswa`** (`nim` PK, `nama_mahasiswa`, `email_mahasiswa`, `prodi`, `angkatan`, `status_aktif`)
2. **`penerbit`** (`id_penerbit` PK, `nama_penerbit`, `kota_penerbit`, `email_penerbit`, `no_telepon`)
3. **`buku`** (`isbn` PK, `id_penerbit` FK, `judul_buku`, `penulis`, `tahun_terbit`, `kategori`, `stok_tersedia`)
4. **`peminjaman`** (`kode_pinjam` PK, `nim` FK, `tgl_pinjam`, `tgl_jatuh_tempo`, `keterangan`)
5. **`detail_peminjaman`** (`id_detail` PK, `kode_pinjam` FK, `isbn` FK, `qty_pinjam`, `tgl_kembali`, `status_kembali`, `denda`)

---

## 4. Rancangan Skema Tabel Akhir (3NF)

### 4.1 Tabel `mahasiswa`

Menyimpan data identitas mahasiswa terdaftar yang berhak melakukan peminjaman koleksi perpustakaan.

| Nama Kolom | Tipe Data | Panjang / Nilai | Key | Null | Default | Keterangan |
| :--- | :--- | :--- | :---: | :---: | :--- | :--- |
| `nim` | `VARCHAR` | `15` | `PK` | `NOT NULL` | — | Nomor Induk Mahasiswa (unik) |
| `nama_mahasiswa` | `VARCHAR` | `100` | — | `NOT NULL` | — | Nama lengkap mahasiswa |
| `email_mahasiswa` | `VARCHAR` | `100` | `UK` | `NOT NULL` | — | Email institusi mahasiswa |
| `prodi` | `VARCHAR` | `80` | — | `NOT NULL` | — | Program studi mahasiswa |
| `angkatan` | `YEAR` | `4` | — | `NOT NULL` | — | Tahun masuk angkatan |
| `status_aktif` | `ENUM` | `'Aktif', 'Cuti', 'Nonaktif'` | — | `NOT NULL` | `'Aktif'` | Status keaktifan akademik |

### 4.2 Tabel `penerbit`

Menyimpan master data penerbit buku untuk mencegah duplikasi informasi penerbit pada tabel katalog buku.

| Nama Kolom | Tipe Data | Panjang / Nilai | Key | Null | Default | Keterangan |
| :--- | :--- | :--- | :---: | :---: | :--- | :--- |
| `id_penerbit` | `INT UNSIGNED` | — | `PK` | `NOT NULL` | `AUTO_INCREMENT` | ID unik penerbit |
| `nama_penerbit` | `VARCHAR` | `100` | — | `NOT NULL` | — | Nama resmi penerbit |
| `kota_penerbit` | `VARCHAR` | `60` | — | `NOT NULL` | — | Kota domisili penerbit |
| `email_penerbit` | `VARCHAR` | `100` | — | `NULL` | `NULL` | Alamat email kontak penerbit |
| `no_telepon` | `VARCHAR` | `20` | — | `NULL` | `NULL` | Nomor telepon kantor penerbit |

### 4.3 Tabel `buku`

Menyimpan katalog koleksi buku perpustakaan beserta referensi penerbit dan jumlah eksemplar yang tersedia.

| Nama Kolom | Tipe Data | Panjang / Nilai | Key | Null | Default | Keterangan |
| :--- | :--- | :--- | :---: | :---: | :--- | :--- |
| `isbn` | `CHAR` | `13` | `PK` | `NOT NULL` | — | Kode standar ISBN-13 buku |
| `id_penerbit` | `INT UNSIGNED` | — | `FK` | `NOT NULL` | — | Referensi ke `penerbit(id_penerbit)` |
| `judul_buku` | `VARCHAR` | `150` | — | `NOT NULL` | — | Judul lengkap buku |
| `penulis` | `VARCHAR` | `120` | — | `NOT NULL` | — | Nama penulis atau tim penulis |
| `tahun_terbit` | `YEAR` | `4` | — | `NOT NULL` | — | Tahun publikasi buku |
| `kategori` | `VARCHAR` | `50` | — | `NOT NULL` | — | Kategori keilmuan (mis. Informatika) |
| `stok_tersedia` | `INT UNSIGNED` | — | — | `NOT NULL` | `0` | Jumlah eksemplar siap pinjam |

### 4.4 Tabel `peminjaman`

Menyimpan data utama (*header*) transaksi peminjaman oleh mahasiswa.

| Nama Kolom | Tipe Data | Panjang / Nilai | Key | Null | Default | Keterangan |
| :--- | :--- | :--- | :---: | :---: | :--- | :--- |
| `kode_pinjam` | `VARCHAR` | `20` | `PK` | `NOT NULL` | — | Kode unik transaksi (mis. `PJM-20260928-001`) |
| `nim` | `VARCHAR` | `15` | `FK` | `NOT NULL` | — | Referensi ke `mahasiswa(nim)` |
| `tgl_pinjam` | `DATE` | — | — | `NOT NULL` | — | Tanggal transaksi peminjaman dilakukan |
| `tgl_jatuh_tempo` | `DATE` | — | — | `NOT NULL` | — | Batas akhir pengembalian buku |
| `keterangan` | `VARCHAR` | `255` | — | `NULL` | `NULL` | Catatan tambahan petugas perpustakaan |

### 4.5 Tabel `detail_peminjaman`

Menyimpan rincian setiap judul buku yang dipinjam dalam suatu transaksi sekaligus riwayat pengembalian dan denda keterlambatan.

| Nama Kolom | Tipe Data | Panjang / Nilai | Key | Null | Default | Keterangan |
| :--- | :--- | :--- | :---: | :---: | :--- | :--- |
| `id_detail` | `INT UNSIGNED` | — | `PK` | `NOT NULL` | `AUTO_INCREMENT` | ID unik baris detail transaksi |
| `kode_pinjam` | `VARCHAR` | `20` | `FK` | `NOT NULL` | — | Referensi ke `peminjaman(kode_pinjam)` |
| `isbn` | `CHAR` | `13` | `FK` | `NOT NULL` | — | Referensi ke `buku(isbn)` |
| `qty_pinjam` | `TINYINT UNSIGNED` | — | — | `NOT NULL` | `1` | Jumlah eksemplar buku yang dipinjam |
| `tgl_kembali` | `DATE` | — | — | `NULL` | `NULL` | Tanggal aktual buku dikembalikan |
| `status_kembali` | `ENUM` | `'Dipinjam', 'Kembali', 'Terlambat', 'Hilang'` | — | `NOT NULL` | `'Dipinjam'` | Status sirkulasi item buku |
| `denda` | `DECIMAL` | `10,2` | — | `NOT NULL` | `0.00` | Nominal denda keterlambatan/kerusakan (Rp) |

---

## 5. Visualisasi Relasi Kunci (ERD)

### 5.1 Diagram Mermaid ERD

```mermaid
erDiagram
    MAHASISWA ||--o{ PEMINJAMAN : "melakukan"
    PENERBIT ||--o{ BUKU : "menerbitkan"
    PEMINJAMAN ||--|{ DETAIL_PEMINJAMAN : "memiliki"
    BUKU ||--o{ DETAIL_PEMINJAMAN : "tercatat_dalam"

    MAHASISWA {
        varchar nim PK
        varchar nama_mahasiswa
        varchar email_mahasiswa UK
        varchar prodi
        year angkatan
        enum status_aktif
    }

    PENERBIT {
        int id_penerbit PK
        varchar nama_penerbit
        varchar kota_penerbit
        varchar email_penerbit
        varchar no_telepon
    }

    BUKU {
        char isbn PK
        int id_penerbit FK
        varchar judul_buku
        varchar penulis
        year tahun_terbit
        varchar kategori
        int stok_tersedia
    }

    PEMINJAMAN {
        varchar kode_pinjam PK
        varchar nim FK
        date tgl_pinjam
        date tgl_jatuh_tempo
        varchar keterangan
    }

    DETAIL_PEMINJAMAN {
        int id_detail PK
        varchar kode_pinjam FK
        char isbn FK
        tinyint qty_pinjam
        date tgl_kembali
        enum status_kembali
        decimal denda
    }
```

### 5.2 Diagram Alur Relasi Kunci (Teks)

```text
[MAHASISWA] (PK: nim)
      │ 1
      │ melakukan transaksi
      ▼ 0..*
[PEMINJAMAN] (PK: kode_pinjam, FK: nim)
      │ 1
      │ memuat rincian item
      ▼ 1..*
[DETAIL_PEMINJAMAN] (PK: id_detail, FK: kode_pinjam, FK: isbn)
      ▲ 0..*
      │ direferensikan oleh
      │ 1
[BUKU] (PK: isbn, FK: id_penerbit)
      ▲ 0..*
      │ diterbitkan oleh
      │ 1
[PENERBIT] (PK: id_penerbit)
```

---

## 6. Referensi Implementasi DDL SQL (MySQL / MariaDB)

Berikut adalah skrip DDL (*Data Definition Language*) standar yang sesuai dengan rancangan 3NF di atas dan siap dijalankan pada sistem manajemen basis data relasional:

```sql
CREATE DATABASE IF NOT EXISTS db_elibrary_kampus
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_elibrary_kampus;

CREATE TABLE mahasiswa (
  nim VARCHAR(15) NOT NULL,
  nama_mahasiswa VARCHAR(100) NOT NULL,
  email_mahasiswa VARCHAR(100) NOT NULL,
  prodi VARCHAR(80) NOT NULL,
  angkatan YEAR NOT NULL,
  status_aktif ENUM('Aktif', 'Cuti', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
  PRIMARY KEY (nim),
  UNIQUE KEY uq_mahasiswa_email (email_mahasiswa)
) ENGINE=InnoDB;

CREATE TABLE penerbit (
  id_penerbit INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_penerbit VARCHAR(100) NOT NULL,
  kota_penerbit VARCHAR(60) NOT NULL,
  email_penerbit VARCHAR(100) NULL,
  no_telepon VARCHAR(20) NULL,
  PRIMARY KEY (id_penerbit)
) ENGINE=InnoDB;

CREATE TABLE buku (
  isbn CHAR(13) NOT NULL,
  id_penerbit INT UNSIGNED NOT NULL,
  judul_buku VARCHAR(150) NOT NULL,
  penulis VARCHAR(120) NOT NULL,
  tahun_terbit YEAR NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  stok_tersedia INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (isbn),
  KEY idx_buku_penerbit (id_penerbit),
  CONSTRAINT fk_buku_penerbit
    FOREIGN KEY (id_penerbit) REFERENCES penerbit (id_penerbit)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
  kode_pinjam VARCHAR(20) NOT NULL,
  nim VARCHAR(15) NOT NULL,
  tgl_pinjam DATE NOT NULL,
  tgl_jatuh_tempo DATE NOT NULL,
  keterangan VARCHAR(255) NULL,
  PRIMARY KEY (kode_pinjam),
  KEY idx_peminjaman_nim (nim),
  CONSTRAINT fk_peminjaman_mahasiswa
    FOREIGN KEY (nim) REFERENCES mahasiswa (nim)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT chk_tanggal_pinjam
    CHECK (tgl_jatuh_tempo >= tgl_pinjam)
) ENGINE=InnoDB;

CREATE TABLE detail_peminjaman (
  id_detail INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode_pinjam VARCHAR(20) NOT NULL,
  isbn CHAR(13) NOT NULL,
  qty_pinjam TINYINT UNSIGNED NOT NULL DEFAULT 1,
  tgl_kembali DATE NULL,
  status_kembali ENUM('Dipinjam', 'Kembali', 'Terlambat', 'Hilang') NOT NULL DEFAULT 'Dipinjam',
  denda DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id_detail),
  UNIQUE KEY uq_pinjam_buku (kode_pinjam, isbn),
  KEY idx_detail_isbn (isbn),
  CONSTRAINT fk_detail_peminjaman
    FOREIGN KEY (kode_pinjam) REFERENCES peminjaman (kode_pinjam)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT fk_detail_buku
    FOREIGN KEY (isbn) REFERENCES buku (isbn)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT chk_qty_pinjam CHECK (qty_pinjam >= 1),
  CONSTRAINT chk_denda_non_negatif CHECK (denda >= 0.00)
) ENGINE=InnoDB;
```