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
    $storedName = bin2hex(random_bytes(16)) . ($extension === '' ? '' : '.' . $extension);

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
                    // The database operation has already succeeded; a failed cloud cleanup
                    // must not make the user think the record was restored.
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

function public_media_url(string $storedPath): string
{
    if (filter_var($storedPath, FILTER_VALIDATE_URL)) {
        return $storedPath;
    }

    return 'uploads/' . rawurlencode(basename(str_replace('\\', '/', $storedPath)));
}
