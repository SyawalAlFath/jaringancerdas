<?php
declare(strict_types=1);

require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../storage.php';
require __DIR__ . '/koneksi.php';

const PROJECT1_UPLOAD_DIRECTORY = __DIR__ . '/uploads';

$allowedTypes = [
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
    'gif' => ['image/gif'],
    'webp' => ['image/webp'],
    'mp3' => ['audio/mpeg', 'audio/mp3'],
    'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave'],
    'ogg' => ['audio/ogg', 'application/ogg'],
];
$maxFileSize = uses_vercel_blob() ? 4 * 1024 * 1024 : 5 * 1024 * 1024;
$maxFileSizeLabel = uses_vercel_blob() ? '4 MB' : '5 MB';
$message = '';
$messageType = 'success';

function project1_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function project1_uploaded_file(array $file, array $allowedTypes, int $maxFileSize): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Pilih berkas yang valid untuk diunggah.');
    }
    if ((int) ($file['size'] ?? 0) > $maxFileSize) {
        throw new RuntimeException('Ukuran berkas maksimal ' . (uses_vercel_blob() ? '4 MB' : '5 MB') . '.');
    }

    $originalName = basename((string) ($file['name'] ?? ''));
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!isset($allowedTypes[$extension])) {
        throw new RuntimeException('Gunakan gambar JPG, PNG, GIF, WEBP atau audio MP3, WAV, OGG.');
    }
    if (!is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        throw new RuntimeException('Berkas unggahan tidak valid. Silakan coba lagi.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file((string) $file['tmp_name']);
    if (!is_string($mimeType) || !in_array($mimeType, $allowedTypes[$extension], true)) {
        throw new RuntimeException('Isi berkas tidak cocok dengan format yang dipilih.');
    }

    $storedPath = store_media_to_storage(
        (string) $file['tmp_name'],
        $originalName,
        $mimeType,
        'projek1',
        PROJECT1_UPLOAD_DIRECTORY
    );

    return [
        'path' => $storedPath,
        'extension' => $extension,
        'size' => (int) $file['size'],
    ];
}

if (isset($_GET['notice'])) {
    $notices = [
        'created' => 'Aset berhasil diunggah.',
        'updated' => 'Aset berhasil diperbarui.',
        'deleted' => 'Aset berhasil dihapus.',
    ];
    $message = $notices[(string) $_GET['notice']] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }

        $action = (string) ($_POST['action'] ?? 'create');
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 255) {
            throw new RuntimeException('Judul wajib diisi, maksimal 255 karakter.');
        }

        if ($action === 'create') {
            $uploaded = project1_uploaded_file($_FILES['media_file'] ?? [], $allowedTypes, $maxFileSize);
            try {
                $statement = $pdo->prepare('INSERT INTO assets (title, file_name, file_type, file_size) VALUES (?, ?, ?, ?)');
                $statement->execute([$title, $uploaded['path'], $uploaded['extension'], $uploaded['size']]);
            } catch (Throwable $exception) {
                delete_stored_media($uploaded['path'], PROJECT1_UPLOAD_DIRECTORY);
                throw $exception;
            }
            header('Location: Index.php?notice=created');
            exit;
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id) {
            throw new RuntimeException('Aset yang dipilih tidak valid.');
        }
        $find = $pdo->prepare('SELECT * FROM assets WHERE id = ?');
        $find->execute([$id]);
        $existing = $find->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            throw new RuntimeException('Aset yang dipilih tidak ditemukan.');
        }

        if ($action === 'update') {
            $file = $_FILES['media_file'] ?? [];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                $statement = $pdo->prepare('UPDATE assets SET title = ? WHERE id = ?');
                $statement->execute([$title, $id]);
            } else {
                $uploaded = project1_uploaded_file($file, $allowedTypes, $maxFileSize);
                try {
                    $statement = $pdo->prepare('UPDATE assets SET title = ?, file_name = ?, file_type = ?, file_size = ? WHERE id = ?');
                    $statement->execute([$title, $uploaded['path'], $uploaded['extension'], $uploaded['size'], $id]);
                } catch (Throwable $exception) {
                    delete_stored_media($uploaded['path'], PROJECT1_UPLOAD_DIRECTORY);
                    throw $exception;
                }
                delete_stored_media((string) $existing['file_name'], PROJECT1_UPLOAD_DIRECTORY);
            }
            header('Location: Index.php?notice=updated');
            exit;
        }

        if ($action === 'delete') {
            $statement = $pdo->prepare('DELETE FROM assets WHERE id = ?');
            $statement->execute([$id]);
            delete_stored_media((string) $existing['file_name'], PROJECT1_UPLOAD_DIRECTORY);
            header('Location: Index.php?notice=deleted');
            exit;
        }

        throw new RuntimeException('Aksi tidak dikenal.');
    } catch (RuntimeException $exception) {
        $message = $exception->getMessage();
        $messageType = 'error';
    } catch (Throwable $exception) {
        error_log('Project 1 update failed: ' . $exception->getMessage());
        $message = 'Perubahan gagal disimpan. Pastikan database online sudah menyiapkan tabel assets.';
        $messageType = 'error';
    }
}

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editing = null;
if ($editId) {
    $find = $pdo->prepare('SELECT * FROM assets WHERE id = ?');
    $find->execute([$editId]);
    $editing = $find->fetch(PDO::FETCH_ASSOC) ?: null;
}
$assets = $pdo->query('SELECT * FROM assets ORDER BY upload_date DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
$csrfToken = create_csrf_token();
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

<h2><?= $editing ? 'Edit Aset Multimedia' : 'Upload Aset Game & Web Multimedia' ?></h2>

<?php if ($message !== ''): ?>
    <p role="status" style="color:<?= $messageType === 'error' ? '#b42318' : '#16803c' ?>;"><?= project1_escape($message) ?></p>
<?php endif; ?>

<form action="" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= project1_escape($csrfToken) ?>">
    <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
    <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

    <div class="form-group">
        <label>Judul / Nama Aset:</label>
        <input
            type="text"
            name="title"
            required
            maxlength="255"
            value="<?= project1_escape((string) ($editing['title'] ?? '')) ?>"
            placeholder="Contoh: Background Musik / Karakter Sprite">
    </div>

    <div class="form-group">
        <label>Pilih File (Gambar/Audio)<?= $editing ? ' — opsional jika hanya mengubah judul' : '' ?>:</label>
        <input
            type="file"
            name="media_file"
            accept=".jpg,.jpeg,.png,.gif,.webp,.mp3,.wav,.ogg"
            <?= $editing ? '' : 'required' ?>>
        <small>Ukuran maksimal <?= project1_escape($maxFileSizeLabel) ?>.</small>
    </div>

    <button type="submit">
        <?= $editing ? 'Simpan Perubahan' : 'Upload Aset' ?>
    </button>
    <?php if ($editing): ?> <a href="Index.php">Batal</a><?php endif; ?>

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
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)):
            ?>
                <img src="<?= project1_escape($filePath) ?>" class="preview" alt="<?= project1_escape((string) $asset['title']) ?>" loading="lazy">
            <?php elseif (in_array($ext, ['mp3', 'wav', 'ogg'], true)): ?>
                <audio controls style="width:150px;"><source src="<?= project1_escape($filePath) ?>" type="audio/<?= project1_escape($ext) ?>"></audio>
            <?php endif; ?>

            </td>
            <td><?= project1_escape((string) $asset['title']) ?></td>
            <td><?= project1_escape(strtoupper((string) $asset['file_type'])) ?></td>
            <td>
                <?= number_format((float) $asset['file_size'] / 1024, 2); ?>
                KB
            </td>
            <td>
                <a href="<?= project1_escape($filePath) ?>" target="_blank" rel="noopener noreferrer">
                    Buka File
                </a>
                 <br><br>
                <a href="Index.php?edit=<?= (int) $asset['id'] ?>">Edit</a>
                <form action="Index.php" method="post" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus file ini?')">
                    <input type="hidden" name="csrf_token" value="<?= project1_escape($csrfToken) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $asset['id'] ?>">
                    <button type="submit" style="background:#b42318;">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>
</div>
</body>
</html>
