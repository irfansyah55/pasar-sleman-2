import fs from 'node:fs/promises';
import {
  chatAsistenPasar,
  analyzeMarketImage,
  smartSearchAndRecommend,
  extractStructuredData,
} from './pasarSlemanAI.mjs';

/**
 * Bridge CLI untuk dipanggil dari backend PHP (atau skrip otomasi) via STDIN JSON.
 * Input JSON: { "action": "chat|vision|search|extract", "payload": { ... } }
 */
async function main() {
  const inputRaw = await fs.readFile(0, 'utf-8');
  const req = JSON.parse(inputRaw || '{}');
  const action = req.action || '';
  const payload = req.payload || {};

  let result;
  if (action === 'chat') {
    result = await chatAsistenPasar(payload);
  } else if (action === 'vision') {
    result = await analyzeMarketImage(payload);
  } else if (action === 'search') {
    result = await smartSearchAndRecommend(payload);
  } else if (action === 'extract') {
    result = await extractStructuredData(payload);
  } else {
    result = {
      ok: false,
      source: 'fallback',
      error: { code: 'UNKNOWN_ACTION', httpStatus: 400, userMessage: `Aksi AI "${action}" tidak dikenali.` },
      data: null,
    };
  }

  process.stdout.write(JSON.stringify(result));
}

main().catch((err) => {
  process.stdout.write(JSON.stringify({
    ok: false,
    source: 'fallback',
    error: { code: 'CLI_ERROR', httpStatus: 500, userMessage: String(err?.message || err) },
    data: null,
  }));
});
