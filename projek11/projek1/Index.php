<?php
require_once __DIR__ . '/../storage.php';

$message = '';
$uploadDirectory = __DIR__ . '/uploads';
$blobPrefix = 'projek1';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['media_file'])) {
    $storedPath = null;
    try {
        $title = trim((string) ($_POST['title'] ?? ''));
        $file = $_FILES['media_file'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp3', 'wav', 'ogg'];
        $allowedMimeTypes = [
            'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
            'gif' => ['image/gif'], 'webp' => ['image/webp'],
            'mp3' => ['audio/mpeg', 'audio/mp3'],
            'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave', 'audio/vnd.wave'],
            'ogg' => ['audio/ogg', 'application/ogg'],
        ];
        $maxBytes = uses_vercel_blob() ? 4 * 1024 * 1024 : 5 * 1024 * 1024;

        if ($title === '') {
            throw new RuntimeException('Judul aset wajib diisi.');
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Terjadi kesalahan saat upload file.');
        }
        if ((int) $file['size'] > $maxBytes) {
            throw new RuntimeException('Ukuran file terlalu besar! Maksimal ' . (uses_vercel_blob() ? '4MB online' : '5MB') . '.');
        }

        $originalName = basename((string) $file['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedExtensions, true)) {
            throw new RuntimeException('Format file tidak didukung! Gunakan Gambar (JPG/PNG) atau Audio (MP3/WAV/OGG).');
        }
        if (!is_uploaded_file((string) $file['tmp_name'])) {
            throw new RuntimeException('Berkas upload tidak valid. Silakan coba lagi.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $contentType = $finfo->file((string) $file['tmp_name']) ?: 'application/octet-stream';
        if (!in_array($contentType, $allowedMimeTypes[$extension], true)) {
            throw new RuntimeException('Isi file tidak sesuai dengan format yang dipilih.');
        }
        $storedPath = store_media_to_storage((string) $file['tmp_name'], $originalName, $contentType, $blobPrefix, $uploadDirectory);
        $id = new_storage_record_id();
        save_storage_record([
            'id' => $id,
            'revision' => 1,
            'title' => $title,
            'file_name' => $storedPath,
            'file_type' => $extension,
            'file_size' => (int) $file['size'],
            'upload_date' => date(DATE_ATOM),
        ], $blobPrefix, $uploadDirectory);
        $message = "<p style='color:green;'>Aset multimedia berhasil diunggah!</p>";
    } catch (Throwable $exception) {
        if (is_string($storedPath)) {
            delete_stored_media($storedPath, $uploadDirectory);
        }
        $message = "<p style='color:red;'>" . htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</p>";
    }
}

if (isset($_GET['delete']) && ctype_digit((string) $_GET['delete'])) {
    try {
        $id = (string) $_GET['delete'];
        $assetsForDelete = load_storage_records($blobPrefix, $uploadDirectory);
        foreach ($assetsForDelete as $asset) {
            if ((string) ($asset['id'] ?? '') === $id) {
                delete_storage_record($asset, $blobPrefix, $uploadDirectory);
                $message = "<p style='color:green;'>Data berhasil dihapus.</p>";
                break;
            }
        }
    } catch (Throwable $exception) {
        $message = "<p style='color:red;'>" . htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</p>";
    }
}

try {
    $assets = load_storage_records($blobPrefix, $uploadDirectory);
} catch (Throwable $exception) {
    $assets = [];
    $message .= "<p style='color:red;'>Penyimpanan online belum tersambung. Pastikan Vercel Blob sudah terhubung ke proyek ini.</p>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Manajemen Aset Multimedia</title>

<style>
body{
    font-family: Arial, sans-serif;
    margin:30px;
    background:#f4f4f9;
}

.container{
    max-width:800px;
    margin:auto;
    background:white;
    padding:20px;
    border-radius:8px;
    box-shadow:0 0 10px rgba(0,0,0,0.1);
}

.form-group{
    margin-bottom:15px;
}

label{
    display:block;
    margin-bottom:5px;
    font-weight:bold;
}

input[type="text"],
input[type="file"]{
    width:100%;
    padding:8px;
    box-sizing:border-box;
}

button{
    background:#007BFF;
    color:white;
    border:none;
    padding:10px 15px;
    cursor:pointer;
    border-radius:4px;
}

button:hover{
    background:#0056b3;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}

th,
td{
    border:1px solid #ddd;
    padding:10px;
    text-align:left;
}

th{
    background:#007BFF;
    color:white;
}

img.preview{
    width:60px;
    height:60px;
    object-fit:cover;
    border-radius:4px;
}
</style>

</head>
<body>

<div class="container">

<h2>Upload Aset Game & Web Multimedia</h2>

<?= $message; ?>

<form action="" method="POST" enctype="multipart/form-data">

    <div class="form-group">
        <label>Judul / Nama Aset:</label>
        <input
            type="text"
            name="title"
            required
            placeholder="Contoh: Background Musik / Karakter Sprite">
    </div>

    <div class="form-group">
        <label>Pilih File (Gambar/Audio):</label>
        <input
            type="file"
            name="media_file"
            required>
    </div>

    <button type="submit">
        Upload Aset
    </button>

</form>

<hr style="margin:30px 0;">

<h3>Daftar Aset Tersimpan di Server</h3>

<table>

    <thead>
    <tr>
        <th>No</th>
        <th>Preview / Media</th>
        <th>Judul</th>
        <th>Tipe</th>
        <th>Ukuran</th>
        <th>Aksi</th>
    </tr>
    </thead>

    <tbody>

    <?php if (empty($assets)): ?>

        <tr>
            <td colspan="6" style="text-align:center;">
                Belum ada aset yang diunggah.
            </td>
        </tr>

    <?php else: ?>

        <?php $no = 1; foreach ($assets as $asset): ?>

        <tr>

            <td><?= $no++; ?></td>

            <td>

            <?php

            $ext = strtolower((string) $asset['file_type']);
            $filePath = public_media_url((string) $asset['file_name']);
            $safeFilePath = htmlspecialchars($filePath, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                echo "<img src='$safeFilePath' class='preview'>";
            } elseif (in_array($ext, ['mp3','wav','ogg'])) {
                echo "
                <audio controls style='width:150px;'>
                    <source src='$safeFilePath' type='audio/$ext'>
                </audio>";
            }

            ?>

            </td>
            <td><?= htmlspecialchars((string) $asset['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></td>
            <td><?= strtoupper($asset['file_type']); ?></td>
            <td>
                <?= number_format($asset['file_size'] / 1024, 2); ?>
                KB
            </td>
            <td>
                <a href="<?= $safeFilePath; ?>" target="_blank">
                    Buka File
                </a>
                 <br><br>
                <a href="?delete=<?= $asset['id']; ?>"
                onclick="return confirm('Yakin ingin menghapus file ini?')">
                Hapus
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
</div>
</body>
</html>
