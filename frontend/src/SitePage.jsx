import { useEffect, useState } from 'react';
import { api } from './api';
import { runScan } from './scan';
import { Site } from './Sites';
import Report from './Report';
import Checkout from './Checkout';

export default function SitePage({ id, token, onExpired }) {
  const [site, setSite] = useState(null);
  const [result, setResult] = useState(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  const fail = (err) => (err.status === 401 ? onExpired() : setError(err.message));

  async function load() {
    try {
      const found = (await api('/sites', { token })).find((s) => String(s.id) === id);
      if (!found) { window.location.hash = ''; return; }
      setSite(found);
      setResult(await api(`/sites/${id}/scans/latest`, { token }).catch((err) => {
        if (err.status === 404) return null; // not scanned yet
        throw err;
      }));
    } catch (err) {
      fail(err);
    }
  }

  useEffect(() => { load(); }, []);

  async function scan() {
    setBusy(true); setError('');
    try {
      setResult(await runScan(id, token));
    } catch (err) {
      fail(err);
    } finally {
      setBusy(false);
    }
  }

  const finished = result && ['done', 'failed'].includes(result.scan.status);

  return (
    <>
      <a href="#">Back to all websites</a>
      {error && <p className="error">{error}</p>}
      {site && (
        <>
          <Site site={site} token={token} onVerified={load} />
          {site.verified_at && <Checkout site={site} token={token} />}
          <button onClick={scan} disabled={busy}>{busy ? 'Scanning…' : 'Scan now'}</button>
          {finished && <Report result={result} domain={site.url.replace('https://', '')} token={token} />}
          {result && !finished && !busy && <p>A scan is in progress. Press Scan now to follow it.</p>}
        </>
      )}
    </>
  );
}
