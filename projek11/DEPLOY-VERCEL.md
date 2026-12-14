# Deploy ke Vercel

Situs ini memakai PHP. Vercel menjalankannya melalui FrankenPHP di container yang sudah disiapkan oleh `Dockerfile`, `Caddyfile`, dan `vercel.json`.

## Sebelum deploy

- Deploy harus berasal dari repositori Git yang terhubung ke Vercel, atau dari Vercel CLI.
- Pilih preset **Container** bila Vercel menanyakan framework.
- `covers/` dan folder `projek1` sampai `projek11` ikut dipublikasikan bersama situs.
- Proyek 1 dan proyek 11 memakai Vercel Blob untuk unggah, daftar, ganti, dan hapus file beserta metadata galeri. Keduanya tidak membutuhkan database online.
- Upload online dibatasi 4 MB agar request berada di bawah batas Vercel Function. XAMPP lokal tetap memakai batas 5 MB (proyek 1) dan 15 MB (proyek 11).
- Root `Dockerfile` menjalankan PHP lewat FrankenPHP. Vercel saat ini menjalankan container sebagai Function; penyimpanan file lokal di container tidak permanen.

## Penyimpanan file

Di Vercel, file disimpan langsung di Vercel Blob. Buat Blob Store **Public** pada proyek Vercel dan hubungkan ke proyek ini; Vercel akan menambahkan `BLOB_READ_WRITE_TOKEN` ke Environment Variables. Kode PHP memakai SDK `@vercel/blob` melalui Node.js di container.

Satu Blob Store menangani kedua proyek. File proyek 1 disimpan dengan awalan `projek1/`, dan metadata per aset disimpan sebagai JSON di `projek1-meta/records/`. Proyek 11 memakai awalan `projek11/` dan `projek11-meta/records/`. Karena file dan metadata sama-sama disimpan di Blob, MySQL/TiDB tidak diperlukan untuk CRUD online.

Formulir CRUD publik: setiap pengunjung dapat mengunggah, mengganti, dan menghapus file. Token CSRF dipakai pada proyek 11, tetapi tidak ada login/admin.

`Dockerfile` mengaktifkan penyimpanan Blob untuk Vercel. Di XAMPP, tanpa `BLOB_READ_WRITE_TOKEN`, file disimpan lokal di folder `uploads`. Jangan isi token asli ke `.env.example` atau commit ke Git.
