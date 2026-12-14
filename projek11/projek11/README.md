# Proyek 11 — Galeri File

Galeri untuk mengunggah, melihat, mengganti, dan menghapus foto, audio, serta video. Halaman ini tidak memakai database.

## Penyimpanan

- Di Vercel, file disimpan di Vercel Blob.
- Di XAMPP, file disimpan di folder `uploads/` lokal.
- Folder Blob proyek ini memakai awalan `projek11/` agar terpisah dari proyek 1.

## Deploy ke Vercel

1. Hubungkan satu Blob Store **Public** ke proyek Vercel.
2. Pastikan Vercel menambahkan `BLOB_READ_WRITE_TOKEN` pada Environment Variables **Production**.
3. Deploy ulang setelah token tersedia.

Batas unggah 4 MB di Vercel dan 15 MB di XAMPP. Tanpa Blob Store, halaman tetap tampil dan memberi pesan penyimpanan belum tersambung.

## Format

JPG, JPEG, PNG, GIF, WEBP, MP4, WEBM, MP3, WAV, OGG, dan M4A.

Catatan: halaman ini belum menggunakan login. Pengunjung situs dapat mengunggah, mengganti, dan menghapus file.
