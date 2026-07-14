/* ═══════════════════════════════════════════════════════
   LAYERED — nav-menu.js
   The hamburger nav panel (links + account row) and the
   simple client-side sign-in modal.
═══════════════════════════════════════════════════════ */

function renderNavMenuAccount() {
  const account = document.getElementById('navMenuAccount');
  if (!account) return;

  const user = getUser();

  if (!user) {
    account.innerHTML = `<button type="button" class="nav-menu-panel__signin" id="navMenuSignIn">Sign In</button>`;
    document.getElementById('navMenuSignIn').addEventListener('click', openAuthModal);
    return;
  }

  account.innerHTML = `
    <a href="profile.html" class="nav-menu-panel__profile" title="My Profile">
      <span class="nav-menu-panel__avatar">${AVATAR_SVG}</span>
      <span class="nav-menu-panel__profile-info">
        <strong>${user.name}</strong>
        <span class="nav-menu-panel__badge">${user.badge}</span>
      </span>
    </a>
  `;
}

function initNavMenuPanel() {
  const menuBtn = document.getElementById('menuBtn');
  const panel   = document.getElementById('navMenuPanel');
  if (!menuBtn || !panel) return;

  const position = () => { panel.style.top = `${getFlyoutTop()}px`; };
  position();
  window.addEventListener('resize', position);

  const open  = () => {
    position();
    document.getElementById('cartPanel')?.classList.remove('is-open');
    panel.classList.add('is-open');
  };
  const close = () => panel.classList.remove('is-open');

  menuBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    panel.classList.contains('is-open') ? close() : open();
  });

  // Capture phase — see cart-panel.js for why (avoids a stale e.target
  // after a click-triggered re-render detaches the clicked element).
  document.addEventListener('click', (e) => {
    if (panel.classList.contains('is-open') && !panel.contains(e.target) && !menuBtn.contains(e.target)) {
      close();
    }
  }, true);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') close();
  });
}

/* ─── SIGN-IN / CREATE ACCOUNT MODAL ───────────────────── */
let authMode = 'signin'; // 'signin' | 'register'

function setAuthMode(mode) {
  authMode = mode;
  const isRegister = mode === 'register';

  document.getElementById('authModalTitle').textContent = isRegister ? 'Create Account' : 'Sign In';
  document.getElementById('authModalSubtitle').textContent = isRegister
    ? 'Just a few details and you’re in.'
    : 'Welcome back — sign in to your account.';
  document.getElementById('authNameRow').style.display = isRegister ? '' : 'none';
  document.getElementById('authFirstName').required = isRegister;
  document.getElementById('authLastName').required = isRegister;
  document.getElementById('authSubmitBtn').textContent = isRegister ? 'Create Account' : 'Sign In';
  document.getElementById('authModalToggle').textContent = isRegister
    ? 'Already have an account? Sign in'
    : 'New here? Create an account';
  showAuthError('');
}

function showAuthError(message) {
  const el = document.getElementById('authError');
  if (!el) return;
  el.textContent = message;
  el.classList.toggle('is-visible', Boolean(message));
}

function openAuthModal() {
  document.getElementById('navMenuPanel')?.classList.remove('is-open');
  setAuthMode('signin');
  document.getElementById('authModal')?.classList.add('is-open');
  document.getElementById('authEmail')?.focus();
}

function closeAuthModal() {
  document.getElementById('authModal')?.classList.remove('is-open');
}

function initAuthModal() {
  const modal    = document.getElementById('authModal');
  const backdrop = document.getElementById('authModalBackdrop');
  const form     = document.getElementById('authForm');
  const toggle   = document.getElementById('authModalToggle');
  if (!modal) return;

  backdrop.addEventListener('click', closeAuthModal);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAuthModal();
  });

  toggle.addEventListener('click', () => {
    setAuthMode(authMode === 'signin' ? 'register' : 'signin');
  });

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    showAuthError('');

    const email = document.getElementById('authEmail').value.trim();
    const password = document.getElementById('authPassword').value;
    const submitBtn = document.getElementById('authSubmitBtn');

    submitBtn.disabled = true;
    try {
      if (authMode === 'register') {
        const firstName = document.getElementById('authFirstName').value.trim();
        const lastName = document.getElementById('authLastName').value.trim();
        await register(firstName, lastName, email, password);
      } else {
        await login(email, password);
      }
      form.reset();
      closeAuthModal();
    } catch (error) {
      showAuthError(firstApiError(error));
    } finally {
      submitBtn.disabled = false;
    }
  });
}

document.addEventListener('auth:updated', renderNavMenuAccount);
renderNavMenuAccount();
initNavMenuPanel();
initAuthModal();
