<?php
declare(strict_types=1);

require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../storage.php';

const UPLOAD_DIRECTORY = __DIR__ . '/uploads';

$allowedMedia = [
    'jpg'  => ['category' => 'image', 'mime' => ['image/jpeg']],
    'jpeg' => ['category' => 'image', 'mime' => ['image/jpeg']],
    'png'  => ['category' => 'image', 'mime' => ['image/png']],
    'gif'  => ['category' => 'image', 'mime' => ['image/gif']],
    'webp' => ['category' => 'image', 'mime' => ['image/webp']],
    'mp4'  => ['category' => 'video', 'mime' => ['video/mp4']],
    'webm' => ['category' => 'video', 'mime' => ['video/webm']],
    'mp3'  => ['category' => 'audio', 'mime' => ['audio/mpeg', 'audio/mp3']],
    'wav'  => ['category' => 'audio', 'mime' => ['audio/wav', 'audio/x-wav', 'audio/wave']],
    'ogg'  => ['category' => 'audio', 'mime' => ['audio/ogg', 'application/ogg']],
    'm4a'  => ['category' => 'audio', 'mime' => ['audio/mp4', 'audio/x-m4a']],
];
$maxUploadBytes = uses_vercel_blob() ? 4 * 1024 * 1024 : 15 * 1024 * 1024;
$uploadSizeLabel = uses_vercel_blob() ? '4 MB' : '15 MB';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect_to(string $url = 'index.php'): never
{
    header('Location: ' . $url);
    exit;
}

function set_flash(string $type, string $message): void
{
    $cookiePath = rtrim(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    setcookie('projek11_flash', base64_encode(json_encode([
        'type' => $type,
        'message' => $message,
    ], JSON_THROW_ON_ERROR)), [
        'expires' => time() + 120,
        'path' => $cookiePath === '//' ? '/' : $cookiePath,
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function consume_flash(): ?array
{
    $cookiePath = rtrim(dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
    $cookieValue = (string) ($_COOKIE['projek11_flash'] ?? '');
    if ($cookieValue === '') {
        return null;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    setcookie('projek11_flash', '', [
        'expires' => time() - 3600,
        'path' => $cookiePath === '//' ? '/' : $cookiePath,
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    $decoded = base64_decode($cookieValue, true);
    $flash = is_string($decoded) ? json_decode($decoded, true) : null;
    return is_array($flash) && isset($flash['type'], $flash['message']) ? $flash : null;
}

function store_uploaded_media(array $file, array $allowedMedia, int $maxBytes): string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Pilih file yang valid untuk diunggah.');
    }
    if ((int) $file['size'] > $maxBytes) {
        throw new RuntimeException('Ukuran file maksimal ' . (uses_vercel_blob() ? '4 MB' : '15 MB') . '.');
    }

    $originalName = basename((string) $file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!isset($allowedMedia[$extension])) {
        throw new RuntimeException('Format belum didukung. Gunakan JPG, PNG, GIF, WEBP, MP4, WEBM, MP3, WAV, OGG, atau M4A.');
    }
    if (!is_uploaded_file((string) $file['tmp_name'])) {
        throw new RuntimeException('File unggahan tidak valid. Silakan coba lagi.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']);
    if (!is_string($mime) || !in_array($mime, $allowedMedia[$extension]['mime'], true)) {
        throw new RuntimeException('Isi file tidak cocok dengan format yang dipilih.');
    }

    return store_media_to_storage(
        (string) $file['tmp_name'],
        $originalName,
        $mime,
        'projek11',
        UPLOAD_DIRECTORY
    );
}

function media_category_from_name(string $name): string
{
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
        return 'image';
    }
    if (in_array($extension, ['mp4', 'webm'], true)) {
        return 'video';
    }
    return 'audio';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
            throw new RuntimeException('Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        }

        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'create') {
            store_uploaded_media($_FILES['media'] ?? [], $allowedMedia, $maxUploadBytes);
            set_flash('success', 'File berhasil diunggah ke galeri.');
            redirect_to();
        }

        $oldPath = (string) ($_POST['file_path'] ?? '');
        if (!is_managed_media_path($oldPath, 'projek11', UPLOAD_DIRECTORY)) {
            throw new RuntimeException('File yang dipilih tidak ditemukan di galeri ini.');
        }

        if ($action === 'update') {
            store_uploaded_media($_FILES['media'] ?? [], $allowedMedia, $maxUploadBytes);
            delete_stored_media($oldPath, UPLOAD_DIRECTORY);
            set_flash('success', 'File berhasil diganti.');
            redirect_to();
        }

        if ($action === 'delete') {
            delete_stored_media($oldPath, UPLOAD_DIRECTORY);
            set_flash('success', 'File berhasil dihapus.');
            redirect_to();
        }

        throw new RuntimeException('Aksi tidak dikenal.');
    } catch (Throwable $exception) {
        set_flash('error', $exception instanceof RuntimeException
            ? $exception->getMessage()
            : 'File gagal diproses. Periksa penyimpanan lalu coba lagi.');
        error_log('Project 11 file operation failed: ' . $exception->getMessage());
        redirect_to();
    }
}

$flash = consume_flash();
$items = [];
$storageError = '';
try {
    $items = list_stored_media('projek11', UPLOAD_DIRECTORY);
} catch (Throwable $exception) {
    $storageError = $exception->getMessage();
    error_log('Project 11 file listing failed: ' . $exception->getMessage());
}
$csrfToken = create_csrf_token();
$statusLabel = $storageError !== '' ? 'Penyimpanan belum tersambung' : (uses_vercel_blob() ? 'Tersimpan online' : 'Tersimpan lokal');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f8fc">
    <title>Galeri File — Proyek 11</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .topbar-note .status-dot.offline{background:#d78c5b;box-shadow:0 0 0 4px #fff0df}
        .replace-form{display:flex;align-items:center;gap:7px;margin-top:9px}
        .replace-form input[type=file]{min-width:0;max-width:155px;color:#777f93;font-size:10px}
        .replace-form button{padding:5px 8px;border:0;border-radius:6px;color:#5367b5;background:#f1f3ff;cursor:pointer;font-size:10px}
        .file-date{color:#8b92a1;font-size:10px}
    </style>
</head>
<body>
    <div class="page-shell">
        <header class="topbar">
            <a class="brand" href="../index.php" aria-label="Kembali ke galeri proyek">
                <span class="brand-mark" aria-hidden="true">r.</span>
                <span>ruang<span class="brand-light">media</span></span>
            </a>
            <div class="topbar-note"><span class="status-dot <?= $storageError !== '' ? 'offline' : '' ?>"></span><?= e($statusLabel) ?></div>
        </header>

        <main>
            <section class="hero">
                <div class="hero-copy">
                    <div class="eyebrow"><span class="eyebrow-line"></span> PROYEK 11 · MANAJEMEN FILE</div>
                    <h1>File rapi,<br><span>mudah dikelola.</span></h1>
                    <p>Unggah, lihat, ganti, atau hapus foto, audio, dan video. Tidak perlu database—file online disimpan langsung di Vercel Blob.</p>
                </div>
                <div class="hero-art" aria-hidden="true">
                    <div class="art-ring ring-one"></div><div class="art-ring ring-two"></div>
                    <div class="art-card art-card-back"><span>♫</span></div>
                    <div class="art-card art-card-front"><span class="art-photo"><i></i></span><b>my files</b></div>
                    <span class="art-spark spark-one">✳</span><span class="art-spark spark-two">✦</span>
                </div>
            </section>

            <?php if ($storageError !== ''): ?>
                <div class="notice notice-warning" role="alert"><strong>Vercel Blob belum tersambung.</strong> Hubungkan Blob Store ke proyek Vercel dan deploy ulang. Detail: <?= e($storageError) ?></div>
            <?php endif; ?>
            <?php if (is_array($flash)): ?>
                <div class="notice notice-<?= e((string) $flash['type']) ?>" role="status"><?= e((string) $flash['message']) ?></div>
            <?php endif; ?>

            <section class="workspace" aria-label="Kelola file">
                <aside class="upload-panel">
                    <div class="panel-heading">
                        <div class="panel-icon" aria-hidden="true">＋</div>
                        <div><p class="panel-kicker">FILE BARU</p><h2>Tambah file</h2></div>
                    </div>
                    <form action="index.php" method="post" enctype="multipart/form-data" class="media-form">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="create">
                        <label for="media">Pilih foto, audio, atau video <span class="required">*</span></label>
                        <label class="dropzone" for="media">
                            <span class="upload-symbol" aria-hidden="true">↑</span>
                            <span class="dropzone-main" id="file-label">Klik untuk pilih file</span>
                            <span class="dropzone-hint">Maksimal <?= e($uploadSizeLabel) ?></span>
                            <input id="media" name="media" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mp3,.wav,.ogg,.m4a" required>
                        </label>
                        <button class="button button-primary" type="submit">Unggah file <span aria-hidden="true">↗</span></button>
                        <p class="form-footnote"><span aria-hidden="true">⌁</span><?= uses_vercel_blob() ? 'File disimpan permanen di Vercel Blob.' : 'File disimpan di folder lokal XAMPP.' ?></p>
                    </form>
                </aside>

                <section class="gallery-panel">
                    <div class="gallery-heading">
                        <div><p class="panel-kicker">KOLEKSI FILE</p><h2>Galeri file <span class="count-pill"><?= count($items) ?></span></h2></div>
                        <label class="search-box" for="media-search"><span aria-hidden="true">⌕</span><input id="media-search" type="search" placeholder="Cari nama file…" <?= $items ? '' : 'disabled' ?>></label>
                    </div>

                    <?php if ($items): ?>
                        <div class="media-grid" id="media-grid">
                            <?php foreach ($items as $item):
                                $category = media_category_from_name($item['name']);
                                $mediaUrl = public_media_url($item['path']);
                                $uploadedAt = strtotime($item['uploaded_at']);
                                $dateLabel = $uploadedAt ? date('d M Y', $uploadedAt) : '';
                            ?>
                                <article class="media-card" data-search="<?= e(mb_strtolower($item['name'], 'UTF-8')) ?>">
                                    <div class="media-preview">
                                        <?php if ($category === 'image'): ?>
                                            <img src="<?= e($mediaUrl) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                                        <?php elseif ($category === 'video'): ?>
                                            <video controls preload="metadata"><source src="<?= e($mediaUrl) ?>">Browser tidak mendukung video.</video>
                                        <?php else: ?>
                                            <div class="audio-art"><span class="audio-disc">♫</span><audio controls preload="metadata"><source src="<?= e($mediaUrl) ?>">Browser tidak mendukung audio.</audio></div>
                                        <?php endif; ?>
                                        <span class="type-badge type-<?= e($category) ?>"><?= strtoupper($category) ?></span>
                                    </div>
                                    <div class="media-info">
                                        <div class="media-title-row"><h3 title="<?= e($item['name']) ?>"><?= e($item['name']) ?></h3><a class="icon-action" href="<?= e($mediaUrl) ?>" target="_blank" rel="noopener" aria-label="Buka <?= e($item['name']) ?>" title="Buka">↗</a></div>
                                        <div class="media-meta"><span><?= number_format($item['size'] / 1024, 1) ?> KB<?php if ($dateLabel !== ''): ?> · <span class="file-date"><?= e($dateLabel) ?></span><?php endif; ?></span>
                                            <form action="index.php" method="post" onsubmit="return confirm('Hapus file ini dari galeri?');">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="file_path" value="<?= e($item['path']) ?>">
                                                <button class="delete-action" type="submit" aria-label="Hapus <?= e($item['name']) ?>" title="Hapus">Hapus</button>
                                            </form>
                                        </div>
                                        <form class="replace-form" action="index.php" method="post" enctype="multipart/form-data">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="file_path" value="<?= e($item['path']) ?>">
                                            <input type="file" name="media" accept=".jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mp3,.wav,.ogg,.m4a" required aria-label="Pilih file pengganti">
                                            <button type="submit">Ganti file</button>
                                        </form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <p class="empty-search" id="empty-search" hidden>Nama file tidak ditemukan.</p>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-illustration" aria-hidden="true"><span class="empty-sun"></span><span class="empty-mountain mountain-a"></span><span class="empty-mountain mountain-b"></span><span class="empty-frame">✦</span></div>
                            <h3>Belum ada file</h3><p>Pilih file di panel sebelah untuk mulai mengisi galeri.</p>
                            <span class="empty-hint">File pertamamu tinggal satu unggahan lagi <span aria-hidden="true">↑</span></span>
                        </div>
                    <?php endif; ?>
                </section>
            </section>
        </main>
        <footer class="footer"><span>Proyek 11</span><span>File disimpan di <?= uses_vercel_blob() ? 'Vercel Blob' : 'folder XAMPP' ?>.</span><span>Galeri file multimedia</span></footer>
    </div>
    <script src="assets/app.js" defer></script>
</body>
</html>
