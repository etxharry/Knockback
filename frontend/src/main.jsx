import { useState } from 'react';
import { createRoot } from 'react-dom/client';
import { api } from './api';
import Sites from './Sites';
import { ConfirmBanner, Recover } from './Account';
import Landing from './Landing';
import './style.css';

const ORDER = ['critical', 'high', 'medium', 'low'];
const wait = (ms) => new Promise((r) => setTimeout(r, ms));

const passed = (f) => f.what_to_do === 'Nothing to do now.';
const forDeveloper = (f) => f.what_to_do.startsWith('Ask your developer to ');

function verdict(problems) {
  const urgent = problems.filter((f) => ['critical', 'high'].includes(f.severity)).length;
  const soon = problems.filter((f) => f.severity === 'medium').length;
  const minor = problems.length - urgent - soon;
  const head = urgent ? `${urgent} urgent problem(s). Act today.` : 'No urgent problems found.';
  return `${head} ${soon} to improve soon, ${minor} minor.`;
}

function readable(evidence) {
  if (!evidence.endsWith(' GMT')) return evidence;
  const date = new Date(evidence);
  return Number.isNaN(date.getTime()) ? evidence
    : `Expires ${date.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' })}`;
}

function Finding({ f, domain }) {
  const technical = forDeveloper(f);
  const evidence = f.evidence === `https://${domain}/` ? '' : readable(f.evidence);
  return (
    <article className={`card ${f.severity}`}>
      <strong>{f.severity.toUpperCase()}</strong>
      <h3>{f.what_happened}</h3>
      <p>{technical ? 'Forward this to your developer.' : f.what_to_do}</p>
      {(technical || evidence) && (
        <details>
          <summary>Details</summary>
          {technical && <p>{f.what_to_do}</p>}
          {evidence && <small>{evidence}</small>}
        </details>
      )}
    </article>
  );
}

function Approve({ token, siteId }) {
  const [message, setMessage] = useState('');
  const approve = () => api(`/sites/${siteId}/approve-scripts`, { token, method: 'POST' })
    .then(() => setMessage('Saved. These scripts will not be reported again unless they change.'))
    .catch((e) => setMessage(e.message));

  return (
    <div className="card">
      <p>Did you or your developer make these script changes? Only approve them if you are sure.</p>
      {message ? <p>{message}</p> : <button onClick={approve}>Yes, these changes are ours</button>}
    </div>
  );
}

function Login({ onToken }) {
  const [isNew, setNew] = useState(false);
  const [error, setError] = useState('');

  async function submit(e) {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(e.target));
    if (isNew) body.password_confirmation = body.password;
    try {
      onToken((await api(isNew ? '/register' : '/login', { body })).token);
    } catch (err) {
      setError(err.message);
    }
  }

  return (
    <form onSubmit={submit} className="card">
      <h2>{isNew ? 'Create account' : 'Log in'}</h2>
      {isNew && <input name="name" placeholder="Name" required />}
      <input name="email" type="email" placeholder="Email" required />
      <input name="password" type="password" placeholder="Password (10+ characters)" required />
      <button>{isNew ? 'Create account' : 'Log in'}</button>
      {error && <p className="error">{error}</p>}
      <button type="button" className="link" onClick={() => setNew(!isNew)}>
        {isNew ? 'I already have an account' : 'Create an account'}
      </button>
    </form>
  );
}

function Scanner({ token, onExpired }) {
  const [address, setAddress] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const [result, setResult] = useState(null);

  async function scan(e) {
    e.preventDefault();
    setBusy(true); setError(''); setResult(null);
    try {
      const domain = address.trim().replace(/^https?:\/\//i, '').split('/')[0];
      const { site } = await api('/sites', { token, body: { domain } });
      let scanId;
      try {
        scanId = (await api(`/sites/${site.id}/scans`, { token, method: 'POST' })).scan_id;
      } catch (err) {
        if (err.status !== 409) throw err; // 409: already running, so wait for it
      }
      for (let i = 0; i < 60; i++) {
        await wait(2000);
        const latest = await api(`/sites/${site.id}/scans/latest`, { token });
        if ((!scanId || latest.scan.id === scanId) && ['done', 'failed'].includes(latest.scan.status)) {
          setResult({ domain, ...latest });
          return;
        }
      }
      throw new Error('The scan is taking too long. Is the worker running?');
    } catch (err) {
      if (err.status === 401) onExpired();
      else setError(err.message);
    } finally {
      setBusy(false);
    }
  }

  const findings = result && [...result.findings].sort((a, b) => ORDER.indexOf(a.severity) - ORDER.indexOf(b.severity));
  const problems = findings ? findings.filter((f) => !passed(f)) : [];
  const checksPassed = findings ? findings.filter(passed) : [];

  return (
    <>
      <form onSubmit={scan} className="row">
        <input value={address} onChange={(e) => setAddress(e.target.value)} placeholder="example.com" required />
        <button disabled={busy}>{busy ? 'Scanning…' : 'Scan'}</button>
      </form>
      {error && <p className="error">{error}</p>}
      {result && (
        <section>
          <h2>{result.domain}</h2>
          <p className="card">
            <strong>{result.scan.status === 'done' ? verdict(problems) : 'We could not finish this scan.'}</strong>
          </p>
          {problems.map((f) => <Finding key={f.id} f={f} domain={result.domain} />)}
          {problems.some((f) => /script (appeared|on your page has changed)/.test(f.what_happened)) && (
            <Approve key={result.scan.id} token={token} siteId={result.scan.site_id} />
          )}
          {checksPassed.length > 0 && (
            <>
              <h3>Checks that passed</h3>
              <ul>
                {checksPassed.map((f) => <li key={f.id}>{f.what_happened} {readable(f.evidence)}.</li>)}
              </ul>
            </>
          )}
          <p>A scan cannot prove that a website is secure.</p>
        </section>
      )}
      <Sites token={token} refresh={busy} />
    </>
  );
}

function App() {
  const [link] = useState(() => new URLSearchParams(window.location.search));
  const [recover, setRecover] = useState(link.has('token'));
  const done = () => { window.history.replaceState({}, '', '/'); setRecover(false); };
  const [token, setToken] = useState(localStorage.getItem('token'));
  const [logoutError, setLogoutError] = useState('');
  const [loggingOut, setLoggingOut] = useState(false);
  const save = (t) => { t ? localStorage.setItem('token', t) : localStorage.removeItem('token'); setToken(t); };

  async function logout() {
    setLogoutError('');
    setLoggingOut(true);
    try {
      await api('/logout', { token, method: 'POST' });
      save(null);
    } catch (err) {
      if (err.status === 401) save(null);
      else setLogoutError(`Could not log out: ${err.message}`);
    } finally {
      setLoggingOut(false);
    }
  }

  const [showLogin, setShowLogin] = useState(link.has('verified'));

  if (!token && !recover && !showLogin) return <Landing onStart={() => setShowLogin(true)} />;

  return (
    <main>
      <header>
        <h1>Security Audit</h1>
        {token && <button className="link" disabled={loggingOut} onClick={logout}>{loggingOut ? 'Logging out…' : 'Log out'}</button>}
      </header>
      {logoutError && <p className="error">{logoutError}</p>}
      {link.has('verified') && <p className="card">Email address confirmed.</p>}
      {recover ? (
        <Recover token={link.get('token')} email={link.get('email')} onDone={() => { save(null); done(); }} />
      ) : token ? (
        <>
          <ConfirmBanner token={token} />
          <Scanner token={token} onExpired={() => save(null)} />
        </>
      ) : (
        <>
          <Login onToken={save} />
          <button className="link" onClick={() => setRecover(true)}>Forgot your password?</button>
        </>
      )}
    </main>
  );
}

createRoot(document.getElementById('root')).render(<App />);
