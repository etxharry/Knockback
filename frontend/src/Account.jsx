import { useEffect, useState } from 'react';
import { api } from './api';

export function Recover({ token, email, onDone }) {
  const [message, setMessage] = useState('');

  async function submit(e) {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(e.target));
    try {
      const res = token
        ? await api('/reset-password', { body: { ...body, token, email, password_confirmation: body.password } })
        : await api('/forgot-password', { body });
      setMessage(res.message);
    } catch (err) {
      setMessage(err.message);
    }
  }

  return (
    <form onSubmit={submit} className="card">
      <h2>{token ? 'Choose a new password' : 'Reset your password'}</h2>
      {token
        ? <input name="password" type="password" minLength="10" placeholder="New password" required />
        : <input name="email" type="email" placeholder="Email" required />}
      <button>{token ? 'Change password' : 'Send reset link'}</button>
      {message && <p>{message}</p>}
      <button type="button" className="link" onClick={onDone}>Back to log in</button>
    </form>
  );
}

export function ConfirmBanner({ token }) {
  const [me, setMe] = useState(null);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');

  useEffect(() => {
    api('/me', { token }).then(setMe).catch((err) => setError(err.message));
  }, [token]);

  if (!me) return error ? <p className="error">{error}</p> : null;
  if (me.verified) return null;

  const resend = () => api('/email/resend', { token, method: 'POST' })
    .then((r) => setMessage(r.message))
    .catch((e) => setMessage(e.message));

  return (
    <div className="card">
      Confirm {me.email} to receive email alerts.{' '}
      <button className="link" onClick={resend}>Send the email again</button>
      {message && <p>{message}</p>}
    </div>
  );
}
