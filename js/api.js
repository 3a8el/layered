/* ═══════════════════════════════════════════════════════
   LAYERED — api.js
   Thin fetch wrapper for the Laravel backend: builds the
   base URL, attaches the Sanctum bearer token, and turns
   non-2xx responses into thrown errors carrying the API's
   validation messages.
═══════════════════════════════════════════════════════ */

/* Local dev serves the frontend from 127.0.0.1/localhost, in which case
   the backend is the local artisan server — anywhere else (the real
   deployed domain) talks to the production API. */
const API_BASE = ['127.0.0.1', 'localhost'].includes(window.location.hostname)
  ? 'http://127.0.0.1:8000/api'
  : 'https://api.layered-eg.com/api';
const TOKEN_KEY = 'layered_token';

function getToken() {
  return localStorage.getItem(TOKEN_KEY);
}

function setToken(token) {
  if (token) localStorage.setItem(TOKEN_KEY, token);
  else localStorage.removeItem(TOKEN_KEY);
}

async function apiFetch(path, options = {}) {
  const headers = {
    Accept: 'application/json',
    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
    ...(options.headers || {}),
  };

  const token = getToken();
  if (token) headers.Authorization = `Bearer ${token}`;

  const res = await fetch(`${API_BASE}${path}`, { ...options, headers });

  if (!res.ok) {
    const data = await res.json().catch(() => ({}));
    const error = new Error(data.message || 'Something went wrong.');
    error.status = res.status;
    error.errors = data.errors || null;
    throw error;
  }

  if (res.status === 204) return null;
  return res.json();
}

/* Pulls the first validation message out of a thrown apiFetch error,
   falling back to its top-level message — for showing one line of
   error text in a form without walking the full `errors` object. */
function firstApiError(error) {
  if (error?.errors) {
    const firstField = Object.keys(error.errors)[0];
    if (firstField) return error.errors[firstField][0];
  }
  return error?.message || 'Something went wrong.';
}
