import { useState } from 'react';
import { api } from './api';

export default function Checkout({ site, token }) {
  const [message, setMessage] = useState('');

  async function save(e) {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(e.target));
    try {
      await api(`/sites/${site.id}/checkout`, { token, method: 'PUT', body });
      setMessage('Saved. It will be checked at the next scan.');
    } catch (err) {
      setMessage(err.message);
    }
  }

  return (
    <form onSubmit={save} className="card">
      <strong>Checkout check</strong>
      <label>Checkout page
        <input name="checkout_path" defaultValue={site.checkout_path || ''} placeholder="/checkout/" />
      </label>
      <label>Add-to-cart link, if your checkout needs an item
        <input name="cart_path" defaultValue={site.cart_path || ''} placeholder="/?add-to-cart=123" />
      </label>
      <button>Save</button>
      {message && <p>{message}</p>}
    </form>
  );
}
