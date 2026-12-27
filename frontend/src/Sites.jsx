import { useEffect, useState } from 'react';
import { api } from './api';

export function Site({ site, token, onVerified }) {
  const [open, setOpen] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const domain = site.url.replace('https://', '');
  const [history, setHistory] = useState(null);
  const [removing, setRemoving] = useState(false);

  async function toggleHistory() {
    if (history) return setHistory(null);
    try {
      setHistory(await api(`/sites/${site.id}/scans`, { token }));
    } catch (err) {
      setError(err.message);
    }
  }

  async function remove() {
    try {
      await api(`/sites/${site.id}`, { token, method: 'DELETE' });
      onVerified();
    } catch (err) {
      setError(err.message);
    }
  }

  async function verify() {
    setBusy(true); setError('');
    try {
      await api(`/sites/${site.id}/verify`, { token, method: 'POST' });
      onVerified();
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="card">
      <strong>{domain}</strong>{' '}
      {site.verified_at
        ? <span>✓ Verified, scanned daily</span>
        : <button className="link" onClick={() => setOpen(!open)}>Verify ownership</button>}
      <div>
        <button className="link" onClick={toggleHistory}>{history ? 'Hide history' : 'History'}</button>
        {removing ? (
          <>
            <button className="link" onClick={remove}>Yes, delete this site and its history</button>
            <button className="link" onClick={() => setRemoving(false)}>Keep it</button>
          </>
        ) : <button className="link" onClick={() => setRemoving(true)}>Remove</button>}
      </div>
      {history && (history.length === 0 ? <p>No scans yet.</p> : (
        <ul>
          {history.map((h) => (
            <li key={h.id}>
              {new Date(h.created_at.replace(' ', 'T') + 'Z').toLocaleString('en-GB')}:{' '}
              {h.status === 'done' ? `${h.problems} problem(s)` : h.status}
            </li>
          ))}
        </ul>
      ))}
      {error && !open && <p className="error">{error}</p>}
      {open && !site.verified_at && (
        <>
          <p>Ask whoever manages your website to do <b>one</b> of these, then press Check now.</p>
          <p>1. Add a DNS record of type TXT to {domain}:<br />
            <code>security-audit={site.verification_token}</code></p>
          <p>2. Or make this file available:<br />
            <code>{site.url}/.well-known/security-audit.txt</code><br />
            containing only: <code>{site.verification_token}</code></p>
          <button onClick={verify} disabled={busy}>{busy ? 'Checking…' : 'Check now'}</button>
          {error && <p className="error">{error}</p>}
        </>
      )}
    </div>
  );
}

export default function Sites({ token, refresh }) {
  const [sites, setSites] = useState([]);
  const [error, setError] = useState('');
  const load = () => api('/sites', { token })
    .then((list) => { setSites(list); setError(''); })
    .catch((err) => setError(err.message));

  useEffect(() => { load(); }, [token, refresh]);

  if (error) return <p className="error">{error}</p>;
  if (!sites.length) return null;

  return (
    <section>
      <h2>Saved websites</h2>
      {sites.map((s) => (
        <a key={s.id} className="card site" href={`#/site/${s.id}`}>
          <strong>{s.url.replace('https://', '')}</strong>
          <span className={s.verified_at ? 'pill ok' : 'pill'}>{s.verified_at ? 'Verified, scanned daily' : 'Not verified'}</span>
        </a>
      ))}
    </section>
  );
}
