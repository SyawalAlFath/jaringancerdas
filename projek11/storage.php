<?php
declare(strict_types=1);

function uses_vercel_blob(): bool
{
    return strtolower((string) (getenv('APP_STORAGE') ?: 'local')) === 'vercel_blob';
}

function new_storage_record_id(): string
{
    return (string) (((int) floor(microtime(true) * 1000000) * 1000) + random_int(0, 999));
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

/**
 * Read gallery records from Blob sidecars online, or a local JSON file in XAMPP.
 * Each record is kept separately online so updating one item does not rewrite a
 * shared index and risk losing another simultaneous upload.
 *
 * @return list<array<string, mixed>>
 */
function load_storage_records(string $blobPrefix, string $localDirectory): array
{
    if (uses_vercel_blob()) {
        $result = call_blob_helper([
            'action' => 'list-records',
            'prefix' => trim($blobPrefix, '/') . '-meta/records/',
        ]);
        $records = [];
        foreach (($result['records'] ?? []) as $entry) {
            if (!is_array($entry) || !is_array($entry['record'] ?? null)) {
                continue;
            }
            $record = $entry['record'];
            $record['_metadata_url'] = is_string($entry['metadataUrl'] ?? null) ? $entry['metadataUrl'] : '';
            $records[] = $record;
        }
    } else {
        $manifest = $localDirectory . DIRECTORY_SEPARATOR . '.records.json';
        if (!is_file($manifest)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($manifest), true);
        $records = is_array($decoded) ? array_values(array_filter($decoded, 'is_array')) : [];
    }

    $latestById = [];
    foreach ($records as $record) {
        $id = (string) ($record['id'] ?? '');
        if ($id === '') {
            continue;
        }
        $current = $latestById[$id] ?? null;
        $recordRevision = (int) ($record['revision'] ?? 0);
        $currentRevision = (int) ($current['revision'] ?? -1);
        $recordTimestamp = (string) ($record['updated_at'] ?? $record['uploaded_at'] ?? $record['upload_date'] ?? '');
        $currentTimestamp = is_array($current)
            ? (string) ($current['updated_at'] ?? $current['uploaded_at'] ?? $current['upload_date'] ?? '')
            : '';
        if (!is_array($current) || $recordRevision > $currentRevision || ($recordRevision === $currentRevision && strcmp($recordTimestamp, $currentTimestamp) > 0)) {
            $latestById[$id] = $record;
        }
    }
    $records = array_values(array_filter($latestById, static fn (array $record): bool => empty($record['deleted'])));

    usort($records, static fn (array $a, array $b): int => strcmp(
        (string) ($b['uploaded_at'] ?? $b['upload_date'] ?? ''),
        (string) ($a['uploaded_at'] ?? $a['upload_date'] ?? '')
    ));
    return $records;
}

/** @param array<string, mixed> $record */
function save_storage_record(array $record, string $blobPrefix, string $localDirectory): void
{
    $id = (string) ($record['id'] ?? '');
    if (!preg_match('/^[0-9]{1,20}$/', $id)) {
        throw new RuntimeException('ID berkas tidak valid.');
    }

    if (uses_vercel_blob()) {
        $previousMetadataUrl = (string) ($record['_metadata_url'] ?? '');
        $revision = max(1, (int) ($record['revision'] ?? 1));
        unset($record['_metadata_url']);
        $result = call_blob_helper([
            'action' => 'put-json',
            'pathname' => trim($blobPrefix, '/') . '-meta/records/' . $id . '-v' . $revision . '.json',
            'json' => $record,
        ]);
        $newMetadataUrl = (string) ($result['url'] ?? '');
        if ($previousMetadataUrl !== '' && $previousMetadataUrl !== $newMetadataUrl) {
            try {
                call_blob_helper(['action' => 'delete', 'url' => $previousMetadataUrl]);
            } catch (Throwable $exception) {
                error_log('Old Blob metadata cleanup failed: ' . $exception->getMessage());
            }
        }
        return;
    }

    if (!is_dir($localDirectory) && !mkdir($localDirectory, 0775, true) && !is_dir($localDirectory)) {
        throw new RuntimeException('Folder uploads tidak dapat dibuat.');
    }
    $records = load_storage_records($blobPrefix, $localDirectory);
    $records = array_values(array_filter($records, static fn (array $item): bool => (string) ($item['id'] ?? '') !== $id));
    unset($record['_metadata_url']);
    $records[] = $record;
    $encoded = json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    if (file_put_contents($localDirectory . DIRECTORY_SEPARATOR . '.records.json', $encoded, LOCK_EX) === false) {
        throw new RuntimeException('Informasi berkas tidak dapat disimpan.');
    }
}

/** @param array<string, mixed> $record */
function delete_storage_record(array $record, string $blobPrefix, string $localDirectory): void
{
    if (uses_vercel_blob()) {
        $mediaUrl = (string) ($record['file_path'] ?? $record['file_name'] ?? '');
        $tombstone = [
            'id' => (string) ($record['id'] ?? ''),
            'revision' => (int) ($record['revision'] ?? 1) + 1,
            'deleted' => true,
            '_metadata_url' => (string) ($record['_metadata_url'] ?? ''),
        ];
        save_storage_record($tombstone, $blobPrefix, $localDirectory);
        delete_stored_media($mediaUrl, $localDirectory);
        return;
    }

    delete_stored_media((string) ($record['file_path'] ?? $record['file_name'] ?? ''), $localDirectory);
    $id = (string) ($record['id'] ?? '');
    $records = load_storage_records($blobPrefix, $localDirectory);
    $records = array_values(array_filter($records, static fn (array $item): bool => (string) ($item['id'] ?? '') !== $id));
    $encoded = json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    if (file_put_contents($localDirectory . DIRECTORY_SEPARATOR . '.records.json', $encoded, LOCK_EX) === false) {
        throw new RuntimeException('Informasi berkas tidak dapat diperbarui.');
    }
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
