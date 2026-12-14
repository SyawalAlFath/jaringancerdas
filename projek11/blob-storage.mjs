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
  } else {
    throw new Error('Unknown storage action');
  }
} catch (error) {
  process.stderr.write(error instanceof Error ? error.message : 'Storage request failed');
  process.exitCode = 1;
}
