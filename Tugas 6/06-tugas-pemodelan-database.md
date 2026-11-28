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