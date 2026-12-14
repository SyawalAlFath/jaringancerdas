# Ruang Media

Aplikasi galeri multimedia dengan PHP dan MySQL. Bisa digunakan untuk mengunggah, menampilkan, mencari, mengedit, dan menghapus foto, audio, serta video. Di XAMPP, berkas disimpan lokal; di Vercel, aplikasi memakai MySQL-compatible cloud database dan Vercel Blob.

## Menyiapkan database di XAMPP

1. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Buka `http://localhost/phpmyadmin`.
3. Pilih **New**, buat database bernama `multimedia_db` dengan collation `utf8mb4_unicode_ci`.
4. Pilih database `multimedia_db`, buka tab **Import**, lalu pilih file `database.sql` dari folder proyek ini dan klik **Import/Go**.
5. Bila akun MySQL Anda memakai kata sandi, isi `DB_PASS` sebagai environment variable. Nama database, host, port, dan pengguna juga dapat disesuaikan melalui environment variable.
6. Buka `http://localhost/projek11/projek11/`.

Jika Anda sudah punya database sendiri, gunakan nama tersebut di `config.php`, lalu jalankan isi `database.sql` setelah memilih database itu di phpMyAdmin.

### Jika tabel multimedia sudah dibuat dari materi dosen

Tabel dari materi bisa jadi belum memiliki kolom `original_name`. Mengimpor `database.sql` lagi tidak mengubah tabel yang sudah ada. Pilih database Anda di phpMyAdmin, buka tab **SQL**, lalu jalankan:

```sql
ALTER TABLE multimedia
ADD COLUMN original_name VARCHAR(255) NOT NULL DEFAULT '' AFTER description;

UPDATE multimedia
SET original_name = SUBSTRING_INDEX(file_path, '/', -1)
WHERE original_name = '';
```

Perintah `ALTER TABLE` cukup dijalankan satu kali. Aplikasi juga mengenali data lama yang menyimpan `file_type` sebagai ekstensi seperti `jpg`, `mp4`, atau `mp3`.

## Cara memakai

- Isi judul, tambahkan catatan bila perlu, pilih media, lalu tekan **Unggah ke galeri**.
- Klik ikon panah pada kartu untuk mengedit judul/catatan. Anda juga dapat mengganti berkasnya.
- Klik **Hapus** untuk menghapus catatan dan berkas dari folder `uploads`.
- Gunakan kolom pencarian untuk mencari judul, catatan, atau nama berkas.

Format yang diterima: JPG, JPEG, PNG, GIF, WEBP, MP4, WEBM, MP3, WAV, OGG, dan M4A. Batas per berkas 15 MB di XAMPP dan 4 MB di Vercel.

## Deploy ke Vercel

Lihat [panduan deploy utama](../DEPLOY-VERCEL.md) untuk menghubungkan database TiDB Cloud dan Vercel Blob. Database proyek 11 memakai tabel `multimedia`; file yang diunggah online disimpan di Blob supaya tetap tersedia setelah container berganti.

## Catatan XAMPP

Folder proyek ini berada di `C:\xampp\htdocs\projek11\projek11`. Folder `uploads` lokal akan dibuat otomatis saat unggahan pertama. Untuk Vercel, jangan mengandalkan folder lokal karena berkas online disimpan di Blob.
