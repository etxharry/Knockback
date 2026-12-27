import { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { api } from './api';
import Sites from './Sites';
import SitePage from './SitePage';
import { runScan } from './scan';
import { ConfirmBanner, Recover } from './Account';
import Landing from './Landing';
import './style.css';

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
    <form onSubmit={submit} className="card auth">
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

  async function scan(e) {
    e.preventDefault();
    setBusy(true); setError('');
    try {
      const domain = address.trim().replace(/^https?:\/\//i, '').split('/')[0];
      const { site } = await api('/sites', { token, body: { domain } });
      await runScan(site.id, token);
      window.location.hash = `#/site/${site.id}`;
    } catch (err) {
      if (err.status === 401) onExpired();
      else setError(err.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <>
      <h1>Check a website</h1>
      <form onSubmit={scan} className="row">
        <input value={address} onChange={(e) => setAddress(e.target.value)} placeholder="example.com" aria-label="Website address" required />
        <button disabled={busy}>{busy ? 'Scanning…' : 'Scan'}</button>
      </form>
      {error && <p className="error">{error}</p>}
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

  const [hash, setHash] = useState(window.location.hash);
  useEffect(() => {
    const change = () => setHash(window.location.hash);
    window.addEventListener('hashchange', change);
    return () => window.removeEventListener('hashchange', change);
  }, []);
  const siteId = hash.match(/^#\/site\/(\d+)$/)?.[1];

  const [showLogin, setShowLogin] = useState(link.has('verified'));

  if (!token && !recover && !showLogin) return <Landing onStart={() => setShowLogin(true)} />;

  return (
    <main>
      <header>
        <a className="brand" href="#">KnockBack</a>
        {token && <button className="link" disabled={loggingOut} onClick={logout}>{loggingOut ? 'Logging out…' : 'Log out'}</button>}
      </header>
      {logoutError && <p className="error">{logoutError}</p>}
      {link.has('verified') && <p className="card">Email address confirmed.</p>}
      {recover ? (
        <Recover token={link.get('token')} email={link.get('email')} onDone={() => { save(null); done(); }} />
      ) : token ? (
        <>
          <ConfirmBanner token={token} />
          {siteId
            ? <SitePage key={siteId} id={siteId} token={token} onExpired={() => save(null)} />
            : <Scanner token={token} onExpired={() => save(null)} />}
        </>
      ) : (
        <>
          <Login onToken={save} />
          <button className="link center" onClick={() => setRecover(true)}>Forgot your password?</button>
        </>
      )}
    </main>
  );
}

createRoot(document.getElementById('root')).render(<App />);
