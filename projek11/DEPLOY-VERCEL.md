# Deploy ke Vercel

Situs ini memakai PHP. Vercel menjalankannya melalui FrankenPHP di container yang sudah disiapkan oleh `Dockerfile`, `Caddyfile`, dan `vercel.json`.

## Sebelum deploy

- Deploy harus berasal dari repositori Git yang terhubung ke Vercel, atau dari Vercel CLI.
- Pilih preset **Container** bila Vercel menanyakan framework.
- `covers/` dan folder `projek1` sampai `projek11` ikut dipublikasikan bersama situs.
- Mode online memakai database MySQL-compatible dan Vercel Blob. Keduanya perlu disambungkan ke proyek Vercel sebelum fitur CRUD dipakai.
- Upload online dibatasi 4 MB agar request berada di bawah batas Vercel Function. XAMPP lokal tetap memakai batas 5 MB (proyek 1) dan 15 MB (proyek 11).
- Root `Dockerfile` menjalankan PHP lewat FrankenPHP. Vercel saat ini menjalankan container sebagai Function; penyimpanan file lokal di container tidak permanen.

## Database

Secara lokal, proyek 1 memakai `multimedia_2` dan proyek 11 memakai `multimedia_db`. Saat hosting, keduanya dapat memakai satu database MySQL-compatible bernama `multimedia_db`: impor kedua file SQL ke database itu. Proyek 1 membuat tabel `assets`, sedangkan proyek 11 membuat tabel `multimedia`.

Cara yang disiapkan adalah membuat integrasi TiDB Cloud MySQL-compatible dari Vercel Marketplace. Integrasi itu menyediakan `TIDB_HOST`, `TIDB_PORT`, `TIDB_USER`, `TIDB_PASSWORD`, dan `TIDB_DATABASE`. Koneksi TLS aktif otomatis untuk host TiDB. Kode juga menerima variabel `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, dan `DB_NAME` jika memakai penyedia MySQL lain.

Buat database bernama `multimedia_db`, lalu impor `projek1/database.sql` dan `projek11/database.sql`. Keduanya membuat tabel kosong; ekspor database lokal secara terpisah jika data yang sudah ada ingin dipindahkan. File dari folder `projek1/uploads/` dan `projek11/uploads/` tidak dimasukkan ke Git maupun image deploy. Jika ingin mempertahankan data/media lokal, pindahkan datanya dan unggah ulang medianya setelah layanan cloud tersambung.

Jangan simpan kredensial database di Git.

## Unggahan file

Di Vercel, aplikasi mengirim berkas ke Vercel Blob dan menyimpan URL-nya di MySQL. Buat Blob Store **Public** pada proyek Vercel dan pilih opsi untuk menambahkan `BLOB_READ_WRITE_TOKEN` ke Environment Variables. Kode PHP memanggil SDK resmi `@vercel/blob` melalui Node.js yang dipasang di container.

Formulir CRUD publik: setiap pengunjung dapat menambah, mengedit, dan menghapus data. Token CSRF dipakai pada formulir, tetapi tidak ada login/admin.

## Pengaturan koneksi

`Dockerfile` mengaktifkan penyimpanan Blob untuk Vercel. Tanpa variabel tersebut di XAMPP, aplikasi tetap menyimpan berkas ke folder `uploads` lokal. Lihat `.env.example` untuk nama variabel layanan dan jangan mengisi nilai rahasia ke berkas yang akan di-commit.
