/* ═══════════════════════════════════════════════════════
   LAYERED — nav-menu.js
   The hamburger nav panel (links + account row) and the
   simple client-side sign-in modal.
═══════════════════════════════════════════════════════ */

function renderNavMenuAccount() {
  const account = document.getElementById('navMenuAccount');
  if (!account) return;

  if (!CUSTOMER_ACCOUNTS_ENABLED) {
    account.innerHTML = '';
    account.style.display = 'none';
    return;
  }

  const user = getUser();

  if (!user) {
    account.innerHTML = `
      <button type="button" class="nav-menu-panel__signin" id="navMenuSignIn">
        <span class="product-tabs__btn-face">Sign In</span>
        <span class="product-tabs__btn-base"></span>
      </button>
    `;
    const signInBtn = document.getElementById('navMenuSignIn');
    const signInFace = signInBtn.querySelector('.product-tabs__btn-face');
    gsap.set(signInFace, { y: -5 });
    attachPress(signInBtn, signInFace, -5);
    signInBtn.addEventListener('click', openAuthModal);
    return;
  }

  account.innerHTML = `
    <a href="profile" class="nav-menu-panel__profile" title="My Profile">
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

  const position = () => {
    panel.style.top = `${getFlyoutTop()}px`;
    if (IS_AR) panel.style.right = `${getFlyoutRight()}px`; // the menu is on the right in Arabic
    else panel.style.left = `${getFlyoutLeft()}px`;
  };
  position();
  window.addEventListener('resize', position);

  gsap.set(panel, { scale: 0.3, opacity: 0, transformOrigin: IS_AR ? 'top right' : 'top left' });

  // Links stretch to the panel's full width (default flex-column
  // align-items:stretch) but their icon+text content is left-aligned --
  // scaling from transform-origin:center grows from a point out in the
  // empty space on the right, reading as content sweeping in from the
  // right. Anchoring to the left edge keeps the growth contained around
  // where the content actually is. The account row (sign-in/profile) and
  // social icons are re-queried fresh on every open(), since the account
  // row's markup is rebuilt on auth state changes.
  const getSpringboardItems = () => panel.querySelectorAll(
    '.nav-menu-panel__link, .nav-menu-panel__signin, .nav-menu-panel__profile, .nav-menu-panel__socials .footer__social'
  );

  const open  = () => {
    position();
    document.getElementById('cartPanel')?.classList.remove('is-open');
    panel.classList.add('is-open');

    const items = getSpringboardItems();
    const links = panel.querySelectorAll('.nav-menu-panel__link');
    gsap.set(links, { transformOrigin: IS_AR ? 'right center' : 'left center' });
    gsap.set(items, { scale: 0.5, opacity: 0 });

    gsap.timeline()
      .to(panel, { scale: 1, opacity: 1, duration: 0.45, ease: 'back.out(1.5)', overwrite: true })
      .to(items, {
        scale: 1, opacity: 1, duration: 0.4, ease: 'back.out(1.8)',
        stagger: 0.06, overwrite: true,
      }, '-=0.25');
  };
  const close = () => panel.classList.remove('is-open');

  // Dims the page while the menu is open. It sits under the navbar but over
  // everything else, so a click outside the menu lands on it (closing the
  // menu via the capture listener below) instead of on a product card.
  const overlay = document.createElement('div');
  overlay.className = 'nav-menu-overlay';
  document.body.appendChild(overlay);

  // Other scripts close the menu by just removing .is-open (cart-panel.js,
  // the auth modal, nav.js's back/forward-cache reset), so the overlay and
  // the close animation follow the class itself rather than close().
  new MutationObserver(() => {
    const isOpen = panel.classList.contains('is-open');
    overlay.classList.toggle('is-visible', isOpen);
    if (isOpen) return;
    gsap.to(panel, { scale: 0.3, opacity: 0, duration: 0.2, ease: 'power2.in', overwrite: true });
    gsap.to(getSpringboardItems(), { scale: 0.5, opacity: 0, duration: 0.15, ease: 'power2.in', overwrite: true });
  }).observe(panel, { attributes: true, attributeFilter: ['class'] });

  menuBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    panel.classList.contains('is-open') ? close() : open();
  });

  // Following a link closes the menu -- "Our Menu" (/#menu) only scrolls
  // when already on the home page, so there's no page load to do it.
  panel.addEventListener('click', (e) => {
    if (e.target.closest('a')) close();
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

/* ─── SIGN-IN / CREATE ACCOUNT / FORGOT PASSWORD MODAL ─── */
let authMode = 'signin'; // 'signin' | 'register' | 'forgot'

function setAuthMode(mode) {
  authMode = mode;
  const isRegister = mode === 'register';
  const isForgot = mode === 'forgot';

  document.getElementById('authModalTitle').textContent = isForgot ? 'Reset Password' : isRegister ? 'Create Account' : 'Sign In';
  document.getElementById('authModalSubtitle').textContent = isForgot
    ? 'Enter your email and we’ll send you a link to reset your password.'
    : isRegister
      ? 'Just a few details and you’re in.'
      : 'Welcome back — sign in to your account.';

  document.getElementById('authNameRow').style.display = isRegister ? '' : 'none';
  document.getElementById('authFirstName').required = isRegister;
  document.getElementById('authLastName').required = isRegister;

  const passwordInput = document.getElementById('authPassword');
  passwordInput.style.display = isForgot ? 'none' : '';
  passwordInput.required = !isForgot;

  document.getElementById('authForgotLink').style.display = mode === 'signin' ? '' : 'none';

  // Reset any "link sent" state left over from a previous forgot-password submit.
  document.getElementById('authEmail').disabled = false;
  const submitBtn = document.getElementById('authSubmitBtn');
  submitBtn.disabled = false;
  submitBtn.classList.remove('is-sent');
  submitBtn.querySelector('.product-tabs__btn-face').textContent = isForgot ? 'Send Reset Link' : isRegister ? 'Create Account' : 'Sign In';

  document.getElementById('authModalToggle').textContent = isForgot
    ? 'Back to Sign In'
    : isRegister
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
  const modal      = document.getElementById('authModal');
  const backdrop   = document.getElementById('authModalBackdrop');
  const form       = document.getElementById('authForm');
  const toggle     = document.getElementById('authModalToggle');
  const forgotLink = document.getElementById('authForgotLink');
  if (!modal) return;

  const submitFace = document.getElementById('authSubmitBtn').querySelector('.product-tabs__btn-face');
  gsap.set(submitFace, { y: -5 });
  attachPress(document.getElementById('authSubmitBtn'), submitFace, -5);

  backdrop.addEventListener('click', closeAuthModal);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAuthModal();
  });

  toggle.addEventListener('click', () => {
    setAuthMode(authMode === 'forgot' ? 'signin' : authMode === 'signin' ? 'register' : 'signin');
  });

  forgotLink.addEventListener('click', () => setAuthMode('forgot'));

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    showAuthError('');

    const email = document.getElementById('authEmail').value.trim();
    const submitBtn = document.getElementById('authSubmitBtn');

    submitBtn.disabled = true;
    try {
      if (authMode === 'forgot') {
        await apiFetch('/forgot-password', { method: 'POST', body: JSON.stringify({ email }) });
        document.getElementById('authModalSubtitle').textContent = 'If that email exists, a reset link is on its way — check your inbox.';
        document.getElementById('authEmail').disabled = true;
        submitBtn.classList.add('is-sent');
        submitBtn.querySelector('.product-tabs__btn-face').textContent = 'Link Sent';
        return;
      }

      const password = document.getElementById('authPassword').value;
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
      submitBtn.disabled = false;
    }
  });
}

document.addEventListener('auth:updated', renderNavMenuAccount);
renderNavMenuAccount();
initNavMenuPanel();
initAuthModal();
