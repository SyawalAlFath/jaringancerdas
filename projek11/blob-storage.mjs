import { readFile } from 'node:fs/promises';
import { del, list, put } from '@vercel/blob';

let input = '';
for await (const chunk of process.stdin) {
  input += chunk;
}

try {
  const payload = JSON.parse(input);
  let result;

  if (payload.action === 'put') {
    const file = await readFile(payload.filePath);
    result = await put(payload.pathname, file, {
      access: 'public',
      addRandomSuffix: false,
      contentType: payload.contentType,
    });
    process.stdout.write(JSON.stringify({ url: result.url }));
  } else if (payload.action === 'put-json') {
    const result = await put(payload.pathname, JSON.stringify(payload.json), {
      access: 'public',
      addRandomSuffix: false,
      allowOverwrite: true,
      cacheControlMaxAge: 60,
      contentType: 'application/json; charset=utf-8',
    });
    process.stdout.write(JSON.stringify({ url: result.url }));
  } else if (payload.action === 'delete') {
    await del(payload.url);
    process.stdout.write(JSON.stringify({ deleted: true }));
  } else if (payload.action === 'list') {
    const blobs = [];
    let cursor;
    let page;
    do {
      page = await list({ prefix: payload.prefix, limit: 1000, ...(cursor ? { cursor } : {}) });
      blobs.push(...page.blobs);
      cursor = page.cursor;
    } while (page.hasMore && cursor);
    process.stdout.write(JSON.stringify({
      blobs: blobs.map(({ pathname, url, size, uploadedAt }) => ({ pathname, url, size, uploadedAt })),
    }));
  } else if (payload.action === 'list-records') {
    const blobs = [];
    let cursor;
    let page;
    do {
      page = await list({ prefix: payload.prefix, limit: 1000, ...(cursor ? { cursor } : {}) });
      blobs.push(...page.blobs);
      cursor = page.cursor;
    } while (page.hasMore && cursor);

    const records = [];
    for (const blob of blobs) {
      try {
        const response = await fetch(blob.url, { cache: 'no-store' });
        if (!response.ok) continue;
        const record = await response.json();
        if (record && typeof record === 'object' && !Array.isArray(record)) {
          records.push({ metadataUrl: blob.url, record });
        }
      } catch {
        // Ignore incomplete or malformed metadata entries and keep other items available.
      }
    }
    process.stdout.write(JSON.stringify({ records }));
  } else {
    throw new Error('Unknown storage action');
  }
} catch (error) {
  process.stderr.write(error instanceof Error ? error.message : 'Storage request failed');
  process.exitCode = 1;
}
