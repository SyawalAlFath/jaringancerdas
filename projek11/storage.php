<?php
declare(strict_types=1);

function uses_vercel_blob(): bool
{
    return strtolower((string) (getenv('APP_STORAGE') ?: 'local')) === 'vercel_blob';
}

/** @return array<string, mixed> */
function call_blob_helper(array $payload): array
{
    if (!function_exists('proc_open')) {
        throw new RuntimeException('Penyimpanan online tidak dapat dijalankan pada server ini.');
    }

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $process = proc_open(['node', __DIR__ . '/blob-storage.mjs'], $descriptors, $pipes, __DIR__);
    if (!is_resource($process)) {
        throw new RuntimeException('Penyimpanan online tidak dapat dijalankan pada server ini.');
    }

    fwrite($pipes[0], json_encode($payload, JSON_THROW_ON_ERROR));
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $errorOutput = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
        error_log('Vercel Blob helper failed: ' . substr((string) $errorOutput, 0, 500));
        throw new RuntimeException('Penyimpanan online belum terhubung. Hubungkan Vercel Blob ke proyek ini.');
    }

    $result = json_decode((string) $output, true);
    if (!is_array($result)) {
        throw new RuntimeException('Respons penyimpanan online tidak valid. Silakan coba lagi.');
    }

    return $result;
}

function store_media_to_storage(
    string $temporaryPath,
    string $originalName,
    string $contentType,
    string $blobPrefix,
    string $localDirectory
): string {
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $safeName = preg_replace('/[^a-zA-Z0-9._-]+/', '-', pathinfo(basename(str_replace('\\', '/', $originalName)), PATHINFO_FILENAME));
    $safeName = trim((string) $safeName, '.-_');
    if ($safeName === '') {
        $safeName = 'file';
    }
    $storedName = bin2hex(random_bytes(8)) . '-' . $safeName . ($extension === '' ? '' : '.' . $extension);

    if (uses_vercel_blob()) {
        $result = call_blob_helper([
            'action' => 'put',
            'filePath' => $temporaryPath,
            'pathname' => $blobPrefix . '/' . $storedName,
            'contentType' => $contentType,
        ]);
        $url = $result['url'] ?? null;
        if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Berkas tidak mendapat alamat penyimpanan online yang valid.');
        }
        return $url;
    }

    if (!is_dir($localDirectory) && !mkdir($localDirectory, 0775, true) && !is_dir($localDirectory)) {
        throw new RuntimeException('Folder uploads tidak dapat dibuat.');
    }
    if (!move_uploaded_file($temporaryPath, $localDirectory . DIRECTORY_SEPARATOR . $storedName)) {
        throw new RuntimeException('Berkas tidak bisa disimpan ke folder uploads.');
    }

    return 'uploads/' . $storedName;
}

function delete_stored_media(?string $storedPath, string $localDirectory): void
{
    if ($storedPath === null || $storedPath === '') {
        return;
    }

    if (filter_var($storedPath, FILTER_VALIDATE_URL)) {
        $parts = parse_url($storedPath);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (($parts['scheme'] ?? '') === 'https' && preg_match('/^[a-z0-9-]+\.public\.blob\.vercel-storage\.com$/', $host)) {
            if (uses_vercel_blob()) {
                try {
                    call_blob_helper(['action' => 'delete', 'url' => $storedPath]);
                } catch (Throwable $exception) {
                    // The file operation has already succeeded; cleanup failures are logged
                    // without reporting that the completed action failed.
                    error_log('Stored media cleanup failed: ' . $exception->getMessage());
                }
            }
        }
        return;
    }

    $relativePath = str_replace('\\', '/', $storedPath);
    if (str_starts_with($relativePath, 'uploads/') || $relativePath === basename($relativePath)) {
        $fileName = basename($relativePath);
        $filePath = $localDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (is_file($filePath)) {
            if (!unlink($filePath)) {
                error_log('Local media cleanup failed for ' . $filePath);
            }
        }
    }
}

/** @return list<array{path:string,url:string,name:string,size:int,uploaded_at:string,extension:string}> */
function list_stored_media(string $blobPrefix, string $localDirectory): array
{
    $items = [];

    if (uses_vercel_blob()) {
        $result = call_blob_helper(['action' => 'list', 'prefix' => trim($blobPrefix, '/') . '/']);
        foreach (($result['blobs'] ?? []) as $blob) {
            if (!is_array($blob) || !is_string($blob['pathname'] ?? null) || !is_string($blob['url'] ?? null)) {
                continue;
            }

            $storedName = basename($blob['pathname']);
            $name = preg_replace('/^[a-f0-9]{16}-/', '', $storedName) ?: $storedName;
            $items[] = [
                'path' => $blob['url'],
                'url' => $blob['url'],
                'name' => $name,
                'size' => (int) ($blob['size'] ?? 0),
                'uploaded_at' => (string) ($blob['uploadedAt'] ?? ''),
                'extension' => strtolower(pathinfo($name, PATHINFO_EXTENSION)),
            ];
        }
    } elseif (is_dir($localDirectory)) {
        foreach (new DirectoryIterator($localDirectory) as $file) {
            if (!$file->isFile() || str_starts_with($file->getFilename(), '.')) {
                continue;
            }

            $name = $file->getFilename();
            $name = preg_replace('/^[a-f0-9]{16}-/', '', $name) ?: $name;
            $storedPath = 'uploads/' . $file->getFilename();
            $items[] = [
                'path' => $storedPath,
                'url' => public_media_url($storedPath),
                'name' => $name,
                'size' => $file->getSize(),
                'uploaded_at' => date(DATE_ATOM, $file->getMTime()),
                'extension' => strtolower(pathinfo($name, PATHINFO_EXTENSION)),
            ];
        }
    }

    usort($items, static fn (array $a, array $b): int => strcmp($b['uploaded_at'], $a['uploaded_at']));
    return $items;
}

function is_managed_media_path(?string $storedPath, string $blobPrefix, string $localDirectory): bool
{
    if (!is_string($storedPath) || $storedPath === '') {
        return false;
    }

    if (filter_var($storedPath, FILTER_VALIDATE_URL)) {
        $parts = parse_url($storedPath);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = rawurldecode((string) ($parts['path'] ?? ''));
        return uses_vercel_blob()
            && ($parts['scheme'] ?? '') === 'https'
            && preg_match('/^[a-z0-9-]+\.public\.blob\.vercel-storage\.com$/', $host) === 1
            && str_starts_with($path, '/' . trim($blobPrefix, '/') . '/');
    }

    $normalized = str_replace('\\', '/', $storedPath);
    if (!str_starts_with($normalized, 'uploads/')) {
        return false;
    }

    $filePath = $localDirectory . DIRECTORY_SEPARATOR . basename($normalized);
    return is_file($filePath);
}

function public_media_url(string $storedPath): string
{
    if (filter_var($storedPath, FILTER_VALIDATE_URL)) {
        return $storedPath;
    }

    return 'uploads/' . rawurlencode(basename(str_replace('\\', '/', $storedPath)));
}
