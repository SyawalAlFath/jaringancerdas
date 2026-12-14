<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../storage.php';

const UPLOAD_DIRECTORY = __DIR__ . '/uploads';

function max_upload_bytes(): int
{
    return uses_vercel_blob() ? 4 * 1024 * 1024 : 15 * 1024 * 1024;
}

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
        throw new RuntimeException('Berkas gagal diunggah. Periksa ukuran berkas lalu coba lagi.');
    }

    if ($file['size'] > max_upload_bytes()) {
        throw new RuntimeException('Ukuran berkas maksimal ' . (uses_vercel_blob() ? '4 MB' : '15 MB') . '.');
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
        $mime,
        'projek11',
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

    $filePath = (string) ($item['file_path'] ?? '');
    $extension = strtolower(pathinfo((string) (parse_url($filePath, PHP_URL_PATH) ?: $filePath), PATHINFO_EXTENSION));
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

$database = null;
$databaseError = null;
try {
    $database = get_database();
} catch (PDOException $exception) {
    $databaseError = 'Database online belum tersambung. Periksa Environment Variables database di Vercel atau pengaturan MySQL XAMPP.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $database instanceof PDO) {
    $redirect = 'index.php';

    try {
        $submittedToken = (string) ($_POST['csrf_token'] ?? '');
        if (!verify_csrf_token($submittedToken)) {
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

            try {
                $statement = $database->prepare(
                    'INSERT INTO multimedia (title, description, original_name, file_path, file_type) VALUES (:title, :description, :original_name, :file_path, :file_type)'
                );
                $statement->execute([
                    'title' => $title,
                    'description' => $description,
                    'original_name' => $uploaded['original_name'],
                    'file_path' => $uploaded['path'],
                    'file_type' => $uploaded['category'],
                ]);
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

            $find = $database->prepare('SELECT * FROM multimedia WHERE id = :id');
            $find->execute(['id' => $id]);
            $existing = $find->fetch();
            if (!$existing) {
                throw new RuntimeException('Berkas yang ingin diedit tidak ditemukan.');
            }

            $uploaded = store_uploaded_media($_FILES['media'] ?? [], $allowedMedia);
            if ($uploaded !== null) {
                try {
                    $statement = $database->prepare(
                        'UPDATE multimedia SET title = :title, description = :description, original_name = :original_name, file_path = :file_path, file_type = :file_type WHERE id = :id'
                    );
                    $statement->execute([
                        'title' => $title,
                        'description' => $description,
                        'original_name' => $uploaded['original_name'],
                        'file_path' => $uploaded['path'],
                        'file_type' => $uploaded['category'],
                        'id' => $id,
                    ]);
                } catch (Throwable $exception) {
                    remove_stored_file($uploaded['path']);
                    throw $exception;
                }
                remove_stored_file((string) $existing['file_path']);
            } else {
                $statement = $database->prepare('UPDATE multimedia SET title = :title, description = :description WHERE id = :id');
                $statement->execute(['title' => $title, 'description' => $description, 'id' => $id]);
            }

            set_flash('success', 'Informasi berkas berhasil diperbarui.');
            $redirect = 'index.php#media-' . $id;
        } elseif ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                throw new RuntimeException('Berkas yang dipilih tidak valid.');
            }

            $find = $database->prepare('SELECT file_path FROM multimedia WHERE id = :id');
            $find->execute(['id' => $id]);
            $existing = $find->fetch();
            if ($existing) {
                $statement = $database->prepare('DELETE FROM multimedia WHERE id = :id');
                $statement->execute(['id' => $id]);
                remove_stored_file((string) $existing['file_path']);
                set_flash('success', 'Berkas berhasil dihapus.');
            } else {
                throw new RuntimeException('Berkas sudah tidak ada di galeri.');
            }
        } else {
            throw new RuntimeException('Aksi tidak dikenal.');
        }
    } catch (Throwable $exception) {
        set_flash('error', $exception instanceof RuntimeException ? $exception->getMessage() : 'Perubahan gagal disimpan. Pastikan struktur tabel sudah sesuai dengan README.md.');
        if (isset($_POST['id']) && ctype_digit((string) $_POST['id']) && ($_POST['action'] ?? '') === 'update') {
            $redirect = 'index.php?edit=' . (int) $_POST['id'];
        }
    }

    redirect_to($redirect);
}

$flash = consume_flash();
$items = [];
$editing = null;
$queryError = null;

if ($database instanceof PDO) {
    try {
        $items = $database->query('SELECT * FROM multimedia ORDER BY uploaded_at DESC, id DESC')->fetchAll();
        $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
        if ($editId) {
            $statement = $database->prepare('SELECT * FROM multimedia WHERE id = :id');
            $statement->execute(['id' => $editId]);
            $editing = $statement->fetch() ?: null;
        }
    } catch (PDOException $exception) {
        $queryError = 'Tabel multimedia belum siap. Jalankan SQL yang tersedia di README.md melalui phpMyAdmin.';
    }
}

$csrfToken = create_csrf_token();
$uploadSizeLabel = uses_vercel_blob() ? '4 MB' : '15 MB';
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

            <?php if ($databaseError !== null): ?>
                <div class="notice notice-warning"><strong>Database belum tersambung.</strong> <?= e($databaseError) ?> <a href="README.md">Buka panduan setup</a>.</div>
            <?php elseif ($queryError !== null): ?>
                <div class="notice notice-warning"><strong>Tabel belum tersedia.</strong> <?= e($queryError) ?> <a href="README.md">Buka panduan setup</a>.</div>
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
                        <input id="title" name="title" type="text" maxlength="120" placeholder="Contoh: Liburan di pantai" value="<?= e($editing['title'] ?? '') ?>" required <?= $database instanceof PDO ? '' : 'disabled' ?>>

                        <label for="description">Catatan <span class="optional">opsional</span></label>
                        <textarea id="description" name="description" rows="3" placeholder="Tambahkan cerita di balik berkas ini…" <?= $database instanceof PDO ? '' : 'disabled' ?>><?= e($editing['description'] ?? '') ?></textarea>

                        <label for="media">Berkas <?= $editing ? '<span class="optional">opsional saat mengedit</span>' : '<span class="required">*</span>' ?></label>
                        <label class="dropzone" for="media">
                            <span class="upload-symbol" aria-hidden="true">↑</span>
                            <span class="dropzone-main" id="file-label"><?= $editing ? 'Pilih berkas pengganti' : 'Klik untuk pilih berkas' ?></span>
                            <span class="dropzone-hint">Foto, audio, atau video · maksimal <?= e($uploadSizeLabel) ?></span>
                            <input id="media" name="media" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.mp4,.webm,.mp3,.wav,.ogg,.m4a" <?= $editing ? '' : 'required' ?> <?= $database instanceof PDO ? '' : 'disabled' ?>>
                        </label>

                        <button class="button button-primary" type="submit" <?= $database instanceof PDO ? '' : 'disabled' ?>>
                            <?= $editing ? 'Simpan perubahan' : 'Unggah ke galeri' ?><span aria-hidden="true">↗</span>
                        </button>
                        <?php if ($editing): ?><a class="cancel-edit" href="index.php">Batal mengedit</a><?php endif; ?>
                        <p class="form-footnote"><span aria-hidden="true">⌁</span><?= uses_vercel_blob() ? ' Berkas tersimpan online agar tetap tersedia.' : ' Berkas tersimpan di folder lokal XAMPP.' ?></p>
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
                                $mediaUrl = public_media_url((string) $item['file_path']);
                                ?>
                                <article class="media-card" id="media-<?= (int) $item['id'] ?>" data-search="<?= e(mb_strtolower($item['title'] . ' ' . $item['description'] . ' ' . $displayName, 'UTF-8')) ?>">
                                    <div class="media-preview">
                                        <?php if ($category === 'image'): ?>
                                            <img src="<?= e($mediaUrl) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                                        <?php elseif ($category === 'video'): ?>
                                            <video controls preload="metadata"><source src="<?= e($mediaUrl) ?>">Browser tidak mendukung video.</video>
                                        <?php elseif ($category === 'audio'): ?>
                                            <div class="audio-art"><span class="audio-disc">♫</span><span class="audio-wave"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></span><audio controls preload="metadata"><source src="<?= e($mediaUrl) ?>">Browser tidak mendukung audio.</audio></div>
                                        <?php else: ?>
                                            <div class="file-art"><span>BERKAS</span><a href="<?= e($mediaUrl) ?>" download>Unduh berkas</a></div>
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

        <footer class="footer"><span>ruangmedia</span><span>Tempat kecil untuk cerita yang besar.</span><span>PHP · MySQL · Cloud Storage</span></footer>
    </div>
    <script src="assets/app.js" defer></script>
</body>
</html>
