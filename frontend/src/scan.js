import { api } from './api';

const wait = (ms) => new Promise((r) => setTimeout(r, ms));

export async function runScan(siteId, token) {
  let scanId;
  try {
    scanId = (await api(`/sites/${siteId}/scans`, { token, method: 'POST' })).scan_id;
  } catch (err) {
    if (err.status !== 409) throw err; // 409: already running, so wait for it
  }
  for (let i = 0; i < 60; i++) {
    await wait(2000);
    const latest = await api(`/sites/${siteId}/scans/latest`, { token });
    if ((!scanId || latest.scan.id === scanId) && ['done', 'failed'].includes(latest.scan.status)) return latest;
  }
  throw new Error('The scan is taking too long. Is the worker running?');
}
