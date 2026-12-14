<?php
declare(strict_types=1);

require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../storage.php';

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

function project1_store_upload(array $file, array $allowedTypes, int $maxFileSize): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Pilih file yang valid untuk diunggah.');
    }
    if ((int) ($file['size'] ?? 0) > $maxFileSize) {
        throw new RuntimeException('Ukuran file maksimal ' . (uses_vercel_blob() ? '4 MB' : '5 MB') . '.');
    }

    $originalName = basename((string) ($file['name'] ?? ''));
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!isset($allowedTypes[$extension])) {
        throw new RuntimeException('Format yang didukung: JPG, PNG, GIF, WEBP, MP3, WAV, atau OGG.');
    }
    if (!is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        throw new RuntimeException('File unggahan tidak valid. Silakan coba lagi.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file((string) $file['tmp_name']);
    if (!is_string($mimeType) || !in_array($mimeType, $allowedTypes[$extension], true)) {
        throw new RuntimeException('Isi file tidak cocok dengan format yang dipilih.');
    }

    return store_media_to_storage(
        (string) $file['tmp_name'],
        $originalName,
        $mimeType,
        'projek1',
        PROJECT1_UPLOAD_DIRECTORY
    );
}

if (isset($_GET['notice'])) {
    $messages = [
        'created' => 'File berhasil diunggah.',
        'updated' => 'File berhasil diganti.',
        'deleted' => 'File berhasil dihapus.',
    ];
    $message = $messages[(string) $_GET['notice']] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }

        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'create') {
            project1_store_upload($_FILES['media_file'] ?? [], $allowedTypes, $maxFileSize);
            header('Location: Index.php?notice=created');
            exit;
        }

        $oldPath = (string) ($_POST['file_path'] ?? '');
        if (!is_managed_media_path($oldPath, 'projek1', PROJECT1_UPLOAD_DIRECTORY)) {
            throw new RuntimeException('File yang dipilih tidak ditemukan di galeri ini.');
        }

        if ($action === 'update') {
            project1_store_upload($_FILES['media_file'] ?? [], $allowedTypes, $maxFileSize);
            delete_stored_media($oldPath, PROJECT1_UPLOAD_DIRECTORY);
            header('Location: Index.php?notice=updated');
            exit;
        }

        if ($action === 'delete') {
            delete_stored_media($oldPath, PROJECT1_UPLOAD_DIRECTORY);
            header('Location: Index.php?notice=deleted');
            exit;
        }

        throw new RuntimeException('Aksi tidak dikenal.');
    } catch (Throwable $exception) {
        $message = $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'File gagal diproses. Periksa koneksi penyimpanan lalu coba lagi.';
        $messageType = 'error';
        error_log('Project 1 file operation failed: ' . $exception->getMessage());
    }
}

$items = [];
$storageError = '';
try {
    $items = list_stored_media('projek1', PROJECT1_UPLOAD_DIRECTORY);
} catch (Throwable $exception) {
    $storageError = $exception->getMessage();
    error_log('Project 1 file listing failed: ' . $exception->getMessage());
}
$csrfToken = create_csrf_token();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aset Multimedia — Proyek 1</title>
    <style>
        :root{color-scheme:light;--ink:#20334b;--muted:#718096;--blue:#315a7d;--cream:#f7f3ea;--paper:#fffdf8;--line:#e7e1d5;--orange:#c7814a}
        *{box-sizing:border-box}body{margin:0;background:var(--cream);color:var(--ink);font:16px/1.55 "Segoe UI",Arial,sans-serif}
        main{width:min(1060px,calc(100% - 36px));margin:42px auto 72px}.topline{display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--line);padding-bottom:18px;margin-bottom:40px;color:var(--muted);font-size:14px}
        a{color:var(--blue)}.eyebrow{color:var(--orange);font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase}h1{margin:8px 0;font:700 clamp(32px,5vw,48px)/1.1 Georgia,serif;color:var(--ink)}.intro{max-width:650px;color:var(--muted);margin:0 0 28px}
        .layout{display:grid;grid-template-columns:300px 1fr;gap:22px;align-items:start}.panel{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:22px;box-shadow:0 16px 40px #27384c0b}.panel h2{font:700 20px Georgia,serif;margin:0 0 18px}.upload-form{display:grid;gap:12px}.upload-form input[type=file]{width:100%;padding:13px;background:#fff;border:1px dashed #cfc7b9;border-radius:10px}.hint{font-size:12px;color:var(--muted);margin:0}
        button{font:600 14px "Segoe UI",Arial,sans-serif;cursor:pointer;border:0;border-radius:9px;padding:11px 15px}.primary{background:var(--blue);color:white}.danger{background:#f8e7e3;color:#994c42}.replace{background:#edf2f5;color:var(--blue)}.notice{padding:13px 16px;border-radius:10px;margin:0 0 18px;background:#eef5ef;color:#326244;border:1px solid #d6e7d8}.notice.error,.notice.warning{background:#fff1e9;color:#8a4f35;border-color:#efd4c1}
        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:15px}.file-card{min-width:0;overflow:hidden;border:1px solid var(--line);border-radius:13px;background:white}.preview{height:170px;background:#e8edf0;display:grid;place-items:center;overflow:hidden}.preview img{width:100%;height:100%;object-fit:cover}.preview audio{width:90%}.file-icon{font-size:48px;color:#718096}.file-body{padding:13px}.file-name{font-weight:700;overflow-wrap:anywhere;margin:0 0 5px}.meta{color:var(--muted);font-size:12px;margin:0 0 12px}.actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.actions form{margin:0}.replace-form{display:flex;gap:5px;align-items:center;flex-wrap:wrap}.replace-form input{max-width:145px;font-size:12px}.empty{padding:38px;text-align:center;color:var(--muted);border:1px dashed #d9d2c6;border-radius:12px;background:#fffdf8}
        @media(max-width:760px){main{margin-top:24px}.layout{grid-template-columns:1fr}.topline{margin-bottom:26px}.panel{padding:18px}}
    </style>
</head>
<body>
<main>
    <div class="topline"><a href="../index.php">← Kembali ke galeri proyek</a><span>PROYEK 1</span></div>
    <p class="eyebrow">Manajemen file multimedia</p>
    <h1>Aset Multimedia</h1>
    <p class="intro">Unggah, lihat, ganti, atau hapus file gambar dan audio. File online disimpan di Vercel Blob; tidak memakai database.</p>

    <?php if ($message !== ''): ?><div class="notice <?= $messageType === 'error' ? 'error' : '' ?>" role="status"><?= project1_escape($message) ?></div><?php endif; ?>
    <?php if ($storageError !== ''): ?><div class="notice warning" role="alert"><strong>Penyimpanan belum tersambung.</strong> Hubungkan Blob Store ke proyek Vercel lalu deploy ulang. Detail: <?= project1_escape($storageError) ?></div><?php endif; ?>

    <div class="layout">
        <section class="panel">
            <h2>Tambah file</h2>
            <form class="upload-form" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= project1_escape($csrfToken) ?>">
                <input type="hidden" name="action" value="create">
                <label for="media_file">Pilih gambar atau audio</label>
                <input id="media_file" type="file" name="media_file" accept=".jpg,.jpeg,.png,.gif,.webp,.mp3,.wav,.ogg" required>
                <p class="hint">Maksimal <?= project1_escape($maxFileSizeLabel) ?> per file.</p>
                <button class="primary" type="submit">Unggah file</button>
            </form>
        </section>

        <section class="panel">
            <h2>Daftar file <span style="color:var(--muted);font:400 14px 'Segoe UI',Arial,sans-serif">(<?= count($items) ?>)</span></h2>
            <?php if (!$items): ?>
                <div class="empty">Belum ada file. Pilih file di panel sebelah untuk mulai.</div>
            <?php else: ?>
                <div class="grid">
                    <?php foreach ($items as $item):
                        $extension = $item['extension'];
                        $category = in_array($extension, ['jpg','jpeg','png','gif','webp'], true) ? 'image' : 'audio';
                        $mediaUrl = public_media_url($item['path']);
                    ?>
                        <article class="file-card">
                            <div class="preview">
                                <?php if ($category === 'image'): ?>
                                    <img src="<?= project1_escape($mediaUrl) ?>" alt="<?= project1_escape($item['name']) ?>" loading="lazy">
                                <?php else: ?>
                                    <audio controls preload="metadata"><source src="<?= project1_escape($mediaUrl) ?>"></audio>
                                <?php endif; ?>
                            </div>
                            <div class="file-body">
                                <p class="file-name"><?= project1_escape($item['name']) ?></p>
                                <p class="meta"><?= number_format($item['size'] / 1024, 1) ?> KB · <?= project1_escape(strtoupper($extension)) ?></p>
                                <div class="actions">
                                    <a href="<?= project1_escape($mediaUrl) ?>" target="_blank" rel="noopener">Buka</a>
                                    <form method="post" onsubmit="return confirm('Hapus file ini?')">
                                        <input type="hidden" name="csrf_token" value="<?= project1_escape($csrfToken) ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="file_path" value="<?= project1_escape($item['path']) ?>">
                                        <button class="danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                                <form class="replace-form" method="post" enctype="multipart/form-data">
                                    <input type="hidden" name="csrf_token" value="<?= project1_escape($csrfToken) ?>">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="file_path" value="<?= project1_escape($item['path']) ?>">
                                    <input type="file" name="media_file" accept=".jpg,.jpeg,.png,.gif,.webp,.mp3,.wav,.ogg" required aria-label="Pilih file pengganti">
                                    <button class="replace" type="submit">Ganti</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
</body>
</html>
