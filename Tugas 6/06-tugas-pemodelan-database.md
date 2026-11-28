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