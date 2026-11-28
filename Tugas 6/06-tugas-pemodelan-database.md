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