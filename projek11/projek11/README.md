# Ruang Media

Aplikasi galeri multimedia untuk mengunggah, mencari, mengedit, dan menghapus foto, audio, serta video. Tampilan tetap sama; penyimpanan online memakai Vercel Blob untuk file dan catatan JSON setiap item, sehingga MySQL tidak diperlukan saat deploy.

## Menjalankan di XAMPP

1. Pastikan **Apache** aktif di XAMPP Control Panel.
2. Buka `http://localhost/projek11/projek11/`.
3. File dan data galeri lokal disimpan di folder `uploads` (data catatan berada pada `.records.json`).

MySQL tidak digunakan oleh halaman ini. File `config.php` dan `database.sql` adalah sisa konfigurasi lama dan tidak diperlukan untuk versi ini.

## Menjalankan online di Vercel

1. Hubungkan **Vercel Blob Store** ke proyek Vercel sebagai penyimpanan **Public**.
2. Pastikan Vercel menambahkan environment variable `BLOB_READ_WRITE_TOKEN` pada Production dan Preview.
3. Deploy ulang proyek setelah menghubungkan Blob.
4. Buka `/projek11/`. Upload, edit, dan hapus akan menyimpan file serta metadata ke Blob.

File media menggunakan awalan `projek11/`, sedangkan metadata tiap item menggunakan `projek11-meta/records/`. Batas unggahan online adalah 4 MB per file; XAMPP lokal mendukung hingga 15 MB.

## Cara memakai

- Isi judul, tambahkan catatan bila perlu, pilih media, lalu tekan **Unggah ke galeri**.
- Klik ikon panah pada kartu untuk mengedit judul/catatan atau mengganti berkas.
- Klik **Hapus** untuk menghapus catatan dan berkas.
- Gunakan kolom pencarian untuk mencari judul, catatan, atau nama berkas.

Format yang diterima: JPG, JPEG, PNG, GIF, WEBP, MP4, WEBM, MP3, WAV, OGG, dan M4A.
