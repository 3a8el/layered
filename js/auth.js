/* ═══════════════════════════════════════════════════════
   LAYERED — auth.js
   Real accounts, backed by the Laravel API (Sanctum bearer
   tokens). The signed-in user is cached in localStorage for
   instant sync rendering on page load, then refreshed from
   the server. Fires 'auth:updated' on every change.
═══════════════════════════════════════════════════════ */

const USER_KEY = 'layered_user';

/* Customer sign-in / accounts are switched off for now: the nav menu shows
   no Sign In / profile row, the profile page redirects home, and checkout
   is guest-only (the backend creates the customer record from the order).
   The account code below and the API's auth routes are kept so this can be
   turned back on, but checkout.js would also need its sign-in and
   saved-address handling restored (see git history). */
const CUSTOMER_ACCOUNTS_ENABLED = false;

const AVATAR_SVG = `
  <svg viewBox="0 0 24 24" fill="currentColor">
    <circle cx="12" cy="9" r="4" />
    <path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8" />
  </svg>
`;

function getUser() {
  try {
    return JSON.parse(localStorage.getItem(USER_KEY));
  } catch {
    return null;
  }
}

function setUser(user) {
  if (user) localStorage.setItem(USER_KEY, JSON.stringify(user));
  else localStorage.removeItem(USER_KEY);
}

async function register(firstName, lastName, email, password) {
  const data = await apiFetch('/register', {
    method: 'POST',
    body: JSON.stringify({ first_name: firstName, last_name: lastName, email, password }),
  });
  setToken(data.token);
  setUser(data.user);
  document.dispatchEvent(new CustomEvent('auth:updated'));
  return data.user;
}

async function login(email, password) {
  const data = await apiFetch('/login', {
    method: 'POST',
    body: JSON.stringify({ email, password }),
  });
  setToken(data.token);
  setUser(data.user);
  document.dispatchEvent(new CustomEvent('auth:updated'));
  return data.user;
}

async function signOut() {
  try {
    await apiFetch('/logout', { method: 'POST' });
  } catch {
    // Token was already invalid/expired — nothing to clean up server-side.
  }
  setToken(null);
  setUser(null);
  document.dispatchEvent(new CustomEvent('auth:updated'));
}

async function updateUser(fields) {
  const user = await apiFetch('/user', {
    method: 'PUT',
    body: JSON.stringify(fields),
  });
  setUser(user);
  document.dispatchEvent(new CustomEvent('auth:updated'));
  return user;
}

/* Re-validates the cached user against the server on every page load —
   picks up a revoked/expired token and clears the stale local copy. */
async function refreshUser() {
  if (!getToken()) {
    if (getUser()) {
      setUser(null);
      document.dispatchEvent(new CustomEvent('auth:updated'));
    }
    return null;
  }

  try {
    const user = await apiFetch('/user');
    setUser(user);
    document.dispatchEvent(new CustomEvent('auth:updated'));
    return user;
  } catch (error) {
    if (error.status === 401) {
      setToken(null);
      setUser(null);
      document.dispatchEvent(new CustomEvent('auth:updated'));
    }
    return null;
  }
}

refreshUser();
