<?php
declare(strict_types=1);

require_once __DIR__ . '/../storage.php';

const MAX_UPLOAD_BYTES = 15 * 1024 * 1024;
const UPLOAD_DIRECTORY = __DIR__ . '/uploads';
const BLOB_PREFIX = 'projek11';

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
    $payload = base64_encode(json_encode(['type' => $type, 'message' => $message], JSON_THROW_ON_ERROR));
    setcookie('ruangmedia_flash', $payload, [
        'expires' => time() + 60,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function make_csrf_token(): string
{
    $payload = time() . '.' . bin2hex(random_bytes(16));
    $encodedPayload = rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    $secret = getenv('APP_SECRET') ?: (getenv('BLOB_READ_WRITE_TOKEN') ?: hash('sha256', __FILE__ . php_uname()));
    return $encodedPayload . '.' . hash_hmac('sha256', $payload, $secret);
}

function valid_csrf_token(string $token): bool
{
    $parts = explode('.', $token, 2);
    if (count($parts) !== 2) {
        return false;
    }
    $encodedPayload = strtr($parts[0], '-_', '+/');
    $padding = strlen($encodedPayload) % 4;
    if ($padding !== 0) {
        $encodedPayload .= str_repeat('=', 4 - $padding);
    }
    $payload = base64_decode($encodedPayload, true);
    if (!is_string($payload) || !preg_match('/^(\d{10})\.([a-f0-9]{32})$/', $payload, $matches)) {
        return false;
    }
    $issuedAt = (int) $matches[1];
    if ($issuedAt > time() + 60 || time() - $issuedAt > 7200) {
        return false;
    }
    $secret = getenv('APP_SECRET') ?: (getenv('BLOB_READ_WRITE_TOKEN') ?: hash('sha256', __FILE__ . php_uname()));
    return hash_equals(hash_hmac('sha256', $payload, $secret), $parts[1]);
}

function valid_text(string $value, int $maxLength): bool
{
    return trim($value) !== '' && mb_strlen(trim($value), 'UTF-8') <= $maxLength;
}

/** @return array{path:string, category:string, original_name:string}|null */
function store_uploaded_media(array $file, array $allowedMedia): ?array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Berkas gagal diunggah. Periksa batas unggahan PHP di XAMPP.');
    }

    $maxUploadBytes = uses_vercel_blob() ? 4 * 1024 * 1024 : MAX_UPLOAD_BYTES;
    if ($file['size'] > $maxUploadBytes) {
        throw new RuntimeException('Ukuran berkas maksimal ' . (uses_vercel_blob() ? '4 MB saat online' : '15 MB') . '.');
    }

    $originalName = basename((string) $file['name']);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!isset($allowedMedia[$extension])) {
        throw new RuntimeException('Format belum didukung. Gunakan JPG, PNG, GIF, WEBP, MP4, WEBM, MP3, WAV, OGG, atau M4A.');
    }

    if (!is_uploaded_file((string) $file['tmp_name'])) {
        throw new RuntimeException('Berkas unggahan tidak valid. Silakan coba lagi.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']);
    if (!in_array($mime, $allowedMedia[$extension]['mime'], true)) {
        throw new RuntimeException('Isi berkas tidak cocok dengan ekstensi yang dipilih.');
    }

    $storedPath = store_media_to_storage(
        (string) $file['tmp_name'],
        $originalName,
        (string) $mime,
        BLOB_PREFIX,
        UPLOAD_DIRECTORY
    );

    return [
        'path' => $storedPath,
        'category' => $allowedMedia[$extension]['category'],
        'original_name' => $originalName,
    ];
}

function remove_stored_file(?string $relativePath): void
{
    delete_stored_media($relativePath, UPLOAD_DIRECTORY);
}

function media_category(array $item): string
{
    $storedType = strtolower((string) ($item['file_type'] ?? ''));
    if (in_array($storedType, ['image', 'video', 'audio'], true)) {
        return $storedType;
    }

    $extension = strtolower(pathinfo((string) ($item['file_path'] ?? ''), PATHINFO_EXTENSION));
    if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
        return 'image';
    }
    if (in_array($extension, ['mp4', 'webm'], true)) {
        return 'video';
    }
    if (in_array($extension, ['mp3', 'wav', 'ogg', 'm4a'], true)) {
        return 'audio';
    }

    return 'file';
}

$storageError = null;
try {
    $items = load_storage_records(BLOB_PREFIX, UPLOAD_DIRECTORY);
} catch (Throwable $exception) {
    $items = [];
    $storageError = uses_vercel_blob()
        ? 'Vercel Blob belum tersambung. Hubungkan Blob Store ke proyek ini dan pastikan BLOB_READ_WRITE_TOKEN tersedia.'
        : 'Penyimpanan lokal tidak dapat dibaca. Periksa izin folder uploads.';
}
$storageReady = $storageError === null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $redirect = 'index.php';

    try {
        $submittedToken = (string) ($_POST['csrf_token'] ?? '');
        if (!valid_csrf_token($submittedToken)) {
            throw new RuntimeException('Sesi formulir sudah kedaluwarsa. Muat ulang halaman dan coba lagi.');
        }

        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'create') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            if (!valid_text($title, 120)) {
                throw new RuntimeException('Judul wajib diisi dan maksimal 120 karakter.');
            }

            $uploaded = store_uploaded_media($_FILES['media'] ?? [], $allowedMedia);
            if ($uploaded === null) {
                throw new RuntimeException('Pilih foto, audio, atau video yang ingin diunggah.');
            }

            $id = new_storage_record_id();
            try {
                save_storage_record([
                    'id' => $id,
                    'revision' => 1,
                    'title' => $title,
                    'description' => $description,
                    'original_name' => $uploaded['original_name'],
                    'file_path' => $uploaded['path'],
                    'file_type' => $uploaded['category'],
                    'uploaded_at' => date(DATE_ATOM),
                ], BLOB_PREFIX, UPLOAD_DIRECTORY);
            } catch (Throwable $exception) {
                remove_stored_file($uploaded['path']);
                throw $exception;
            }

            set_flash('success', 'Berkas berhasil ditambahkan ke galeri.');
        } elseif ($action === 'update') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $title = trim((string) ($_POST['title'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            if (!$id || !valid_text($title, 120)) {
                throw new RuntimeException('Data edit tidak valid. Periksa judul lalu coba lagi.');
            }

            $existing = null;
            foreach (load_storage_records(BLOB_PREFIX, UPLOAD_DIRECTORY) as $item) {
                if ((int) ($item['id'] ?? 0) === (int) $id) {
                    $existing = $item;
                    break;
                }
            }
            if (!$existing) {
                throw new RuntimeException('Berkas yang ingin diedit tidak ditemukan.');
            }

            $uploaded = store_uploaded_media($_FILES['media'] ?? [], $allowedMedia);
            $nextRevision = (int) ($existing['revision'] ?? 1) + 1;
            if ($uploaded !== null) {
                $updated = array_merge($existing, [
                    'revision' => $nextRevision,
                    'title' => $title,
                    'description' => $description,
                    'original_name' => $uploaded['original_name'],
                    'file_path' => $uploaded['path'],
                    'file_type' => $uploaded['category'],
                ]);
                try {
                    save_storage_record($updated, BLOB_PREFIX, UPLOAD_DIRECTORY);
                } catch (Throwable $exception) {
                    remove_stored_file($uploaded['path']);
                    throw $exception;
                }
                remove_stored_file((string) $existing['file_path']);
            } else {
                $existing['revision'] = $nextRevision;
                $existing['title'] = $title;
                $existing['description'] = $description;
                save_storage_record($existing, BLOB_PREFIX, UPLOAD_DIRECTORY);
            }

            set_flash('success', 'Informasi berkas berhasil diperbarui.');
            $redirect = 'index.php#media-' . $id;
        } elseif ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                throw new RuntimeException('Berkas yang dipilih tidak valid.');
            }

            $existing = null;
            foreach (load_storage_records(BLOB_PREFIX, UPLOAD_DIRECTORY) as $item) {
                if ((int) ($item['id'] ?? 0) === (int) $id) {
                    $existing = $item;
                    break;
                }
            }
            if ($existing) {
                delete_storage_record($existing, BLOB_PREFIX, UPLOAD_DIRECTORY);
                set_flash('success', 'Berkas berhasil dihapus.');
            } else {
                throw new RuntimeException('Berkas sudah tidak ada di galeri.');
            }
        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }
    } catch (Throwable $exception) {
        set_flash('error', $exception instanceof RuntimeException ? $exception->getMessage() : 'Perubahan gagal disimpan. Pastikan Vercel Blob sudah terhubung.');
        if (isset($_POST['id']) && ctype_digit((string) $_POST['id']) && ($_POST['action'] ?? '') === 'update') {
            $redirect = 'index.php?edit=' . (int) $_POST['id'];
        }
    }

    redirect_to($redirect);
}

$flash = null;
if (isset($_COOKIE['ruangmedia_flash'])) {
    $flashJson = base64_decode((string) $_COOKIE['ruangmedia_flash'], true);
    $flashData = is_string($flashJson) ? json_decode($flashJson, true) : null;
    if (is_array($flashData) && in_array($flashData['type'] ?? '', ['success', 'error'], true) && is_string($flashData['message'] ?? null)) {
        $flash = $flashData;
    }
    setcookie('ruangmedia_flash', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}
$editing = null;
$galleryError = null;
try {
    $items = load_storage_records(BLOB_PREFIX, UPLOAD_DIRECTORY);
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($editId) {
        foreach ($items as $item) {
            if ((int) ($item['id'] ?? 0) === $editId) {
                $editing = $item;
                break;
            }
        }
    }
} catch (Throwable $exception) {
    $items = [];
    $galleryError = uses_vercel_blob()
        ? 'Vercel Blob belum tersambung. Hubungkan Blob Store ke proyek ini dan pastikan BLOB_READ_WRITE_TOKEN tersedia.'
        : 'Penyimpanan lokal tidak dapat dibaca. Periksa izin folder uploads.';
}

$csrfToken = make_csrf_token();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f8fc">
    <title>Ruang Media — Galeri Multimedia</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="page-shell">
        <header class="topbar">
            <a class="brand" href="index.php" aria-label="Ruang Media, beranda">
                <span class="brand-mark" aria-hidden="true">r.</span>
                <span>ruang<span class="brand-light">media</span></span>
            </a>
            <div class="topbar-note"><span class="status-dot"></span> Galeri pribadi</div>
        </header>

        <main>
            <section class="hero">
                <div class="hero-copy">
                    <div class="eyebrow"><span class="eyebrow-line"></span> ARSIP MULTIMEDIA</div>
                    <h1>Semua momen,<br><span>dalam satu ruang.</span></h1>
                    <p>Simpan foto, audio, dan video dengan rapi. Unggah, temukan, dan kelola koleksimu di sini.</p>
                </div>
                <div class="hero-art" aria-hidden="true">
                    <div class="art-ring ring-one"></div><div class="art-ring ring-two"></div>
                    <div class="art-card art-card-back"><span>♫</span></div>
                    <div class="art-card art-card-front"><span class="art-photo"><i></i></span><b>memories</b></div>
                    <span class="art-spark spark-one">✳</span><span class="art-spark spark-two">✦</span>
                </div>
            </section>

            <?php if ($storageError !== null): ?>
                <div class="notice notice-warning"><strong>Penyimpanan online belum tersambung.</strong> <?= e($storageError) ?> <a href="README.md">Buka panduan setup</a>.</div>
            <?php elseif ($galleryError !== null): ?>
                <div class="notice notice-warning"><strong>Galeri belum dapat dimuat.</strong> <?= e($galleryError) ?> <a href="README.md">Buka panduan setup</a>.</div>
            <?php endif; ?>

            <?php if (is_array($flash)): ?>
                <div class="notice notice-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <section class="workspace" aria-label="Kelola koleksi multimedia">
                <aside class="upload-panel">
                    <div class="panel-heading">
                        <div class="panel-icon" aria-hidden="true">＋</div>
                        <div>
                            <p class="panel-kicker"><?= $editing ? 'UBAH DETAIL' : 'KOLEKSI BARU' ?></p>
                            <h2><?= $editing ? 'Edit media' : 'Tambah media' ?></h2>
                        </div>
                    </div>

                    <form action="index.php<?= $editing ? '?edit=' . (int) $editing['id'] : '' ?>" method="post" enctype="multipart/form-data" class="media-form">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
                        <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

                        <label for="title">Judul <span class="required">*</span></label>
                        <input id="title" name="title" type="text" maxlength="120" placeholder="Contoh: Liburan di pantai" value="<?= e($editing['title'] ?? '') ?>" required <?= $storageReady ? '' : 'disabled' ?>>

                        <label for="description">Catatan <span class="optional">opsional</span></label>
                        <textarea id="description" name="description" rows="3" placeholder="Tambahkan cerita di balik berkas ini…" <?= $storageReady ? '' : 'disabled' ?>><?= e($editing['description'] ?? '') ?></textarea>

                        <label for="media">Berkas <?= $editing ? '<span class="optional">opsional saat mengedit</span>' : '<span class="required">*</span>' ?></label>
                        <label class="dropzone" for="media">
                            <span class="upload-symbol" aria-hidden="true">↑</span>
                            <span class="dropzone-main" id="file-label"><?= $editing ? 'Pilih berkas pengganti' : 'Klik untuk pilih berkas' ?></span>
                            <span class="dropzone-hint">Foto, audio, atau video · maksimal <?= uses_vercel_blob() ? '4 MB online' : '15 MB' ?></span>
                            <input id="media" name="media" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mp3,.wav,.ogg,.m4a" <?= $editing ? '' : 'required' ?> <?= $storageReady ? '' : 'disabled' ?>>
                        </label>

                        <button class="button button-primary" type="submit" <?= $storageReady ? '' : 'disabled' ?>>
                            <?= $editing ? 'Simpan perubahan' : 'Unggah ke galeri' ?><span aria-hidden="true">↗</span>
                        </button>
                        <?php if ($editing): ?><a class="cancel-edit" href="index.php">Batal mengedit</a><?php endif; ?>
                        <p class="form-footnote"><span aria-hidden="true">⌁</span> <?= uses_vercel_blob() ? 'Berkas tersimpan di Vercel Blob.' : 'Berkas tersimpan di komputer lokalmu.' ?></p>
                    </form>
                </aside>

                <section class="gallery-panel">
                    <div class="gallery-heading">
                        <div>
                            <p class="panel-kicker">PUNYA CERITA</p>
                            <h2>Galeri media <span class="count-pill"><?= count($items) ?></span></h2>
                        </div>
                        <label class="search-box" for="media-search"><span aria-hidden="true">⌕</span><input id="media-search" type="search" placeholder="Cari koleksi…" <?= $items ? '' : 'disabled' ?>></label>
                    </div>

                    <?php if ($items): ?>
                        <div class="media-grid" id="media-grid">
                            <?php foreach ($items as $item): ?>
                                <?php
                                $category = media_category($item);
                                $displayName = trim((string) ($item['original_name'] ?? ''));
                                if ($displayName === '') {
                                    $displayName = basename((string) $item['file_path']);
                                }
                                ?>
                                <article class="media-card" id="media-<?= (int) $item['id'] ?>" data-search="<?= e(mb_strtolower($item['title'] . ' ' . $item['description'] . ' ' . $displayName, 'UTF-8')) ?>">
                                    <div class="media-preview">
                                        <?php if ($category === 'image'): ?>
                                            <img src="<?= e($item['file_path']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                                        <?php elseif ($category === 'video'): ?>
                                            <video controls preload="metadata"><source src="<?= e($item['file_path']) ?>">Browser tidak mendukung video.</video>
                                        <?php elseif ($category === 'audio'): ?>
                                            <div class="audio-art"><span class="audio-disc">♫</span><span class="audio-wave"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span><audio controls preload="metadata"><source src="<?= e($item['file_path']) ?>">Browser tidak mendukung audio.</audio></div>
                                        <?php else: ?>
                                            <div class="file-art"><span>BERKAS</span><a href="<?= e($item['file_path']) ?>" download>Unduh berkas</a></div>
                                        <?php endif; ?>
                                        <span class="type-badge type-<?= e($category) ?>"><?= $category === 'image' ? 'FOTO' : ($category === 'video' ? 'VIDEO' : ($category === 'audio' ? 'AUDIO' : 'BERKAS')) ?></span>
                                    </div>
                                    <div class="media-info">
                                        <div class="media-title-row"><h3><?= e($item['title']) ?></h3><a class="icon-action edit-action" href="index.php?edit=<?= (int) $item['id'] ?>" aria-label="Edit <?= e($item['title']) ?>" title="Edit">↗</a></div>
                                        <?php if (trim((string) $item['description']) !== ''): ?><p class="media-description"><?= e($item['description']) ?></p><?php endif; ?>
                                        <div class="media-meta"><span><?= e($displayName) ?></span><form action="index.php" method="post" onsubmit="return confirm('Hapus berkas ini dari galeri?');"><input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><button class="delete-action" type="submit" aria-label="Hapus <?= e($item['title']) ?>" title="Hapus">Hapus</button></form></div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        <p class="empty-search" id="empty-search" hidden>Tidak ada media yang cocok dengan pencarianmu.</p>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-illustration" aria-hidden="true"><span class="empty-sun"></span><span class="empty-mountain mountain-a"></span><span class="empty-mountain mountain-b"></span><span class="empty-frame">✦</span></div>
                            <h3>Galeri masih kosong</h3>
                            <p>Mulai isi ruang ini dengan foto, audio, atau video favoritmu.</p>
                            <span class="empty-hint">Berkas pertamamu tinggal satu unggahan lagi <span aria-hidden="true">↑</span></span>
                        </div>
                    <?php endif; ?>
                </section>
            </section>
        </main>

        <footer class="footer"><span>ruangmedia</span><span>Tempat kecil untuk cerita yang besar.</span><span><?= uses_vercel_blob() ? 'PHP · Vercel Blob · XAMPP' : 'PHP · XAMPP' ?></span></footer>
    </div>
    <script src="assets/app.js" defer></script>
</body>
</html>
