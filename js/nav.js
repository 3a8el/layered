/* ═══════════════════════════════════════════════════════
   LAYERED — nav.js
   Shared navbar + press-button behavior, used by every page
   (index.html, product.html, …).
═══════════════════════════════════════════════════════ */

gsap.registerPlugin(ScrollTrigger);

/* ─── CONSTANTS ───────────────────────────────────────── */
const REST     = -4;
const QTY_REST = -2;
const SMOOTH   = 'power3.out';
const BOUNCE   = 'back.out(1.4)';

/* ─── 3D PRESS BUTTON ─────────────────────────────────── */
function attachPress(btn, face, rest = REST) {
  btn.addEventListener('mouseenter', () => gsap.to(face, { y: rest / 2, duration: 0.2, ease: SMOOTH }));
  btn.addEventListener('mouseleave', () => gsap.to(face, { y: rest,     duration: 0.35, ease: BOUNCE }));
  btn.addEventListener('mousedown',  () => gsap.to(face, { y: 0,        duration: 0.12, ease: 'power2.in' }));
  btn.addEventListener('mouseup',    () => gsap.to(face, { y: rest,     duration: 0.4,  ease: BOUNCE }));
}

/* ─── FLYOUT POSITIONING ───────────────────────────────
   Shared by the cart panel and the nav menu panel — both
   sit 16px below the navbar's actual rendered height,
   which varies by breakpoint/content. */
function getFlyoutTop() {
  const navbar = document.getElementById('navbar');
  return navbar ? navbar.getBoundingClientRect().bottom + 16 : 0;
}

/* The navbar's own left/right edges are a fixed 5% only up to the point
   its max-width:1400px caps out -- past that (e.g. wide desktop monitors)
   it stays centered while a flyout pinned to a bare "5%"/"left" would
   drift out of alignment with it. Anchor to the navbar's real edges instead. */
function getFlyoutLeft() {
  const navbar = document.getElementById('navbar');
  return navbar ? navbar.getBoundingClientRect().left : 0;
}

function getFlyoutRight() {
  const navbar = document.getElementById('navbar');
  return navbar ? window.innerWidth - navbar.getBoundingClientRect().right : 0;
}

/* The navbar is always position:fixed now, so on pages with no hero
   behind it (.page-nav wraps it instead) something has to reserve
   the vertical space it would otherwise occupy. */
function reserveNavbarSpace() {
  const pageNav = document.querySelector('.page-nav');
  const navbar  = document.getElementById('navbar');
  if (!pageNav || !navbar) return;
  pageNav.style.height = `${navbar.getBoundingClientRect().bottom + 16}px`;
}

/* ─── SCROLL SHOW/HIDE ──────────────────────────────────
   Hides the navbar while scrolling down, brings it back the
   moment the user scrolls up (or is near the top). Paused
   while a flyout anchored to the navbar is open. */
function initNavbarScrollHide(navbar) {
  const REVEAL_ZONE = 80; // px from top where the navbar always stays visible
  let lastY = window.scrollY;
  let hidden = false;

  const anyPanelOpen = () =>
    document.querySelector('.cart-panel.is-open, .nav-menu-panel.is-open, .auth-modal.is-open');

  const show = () => {
    if (!hidden) return;
    hidden = false;
    gsap.to(navbar, { y: 0, duration: 0.35, ease: SMOOTH, overwrite: true });
  };

  const hide = () => {
    if (hidden) return;
    hidden = true;
    const hideBy = navbar.getBoundingClientRect().height + parseFloat(getComputedStyle(navbar).top || 0) + 24;
    gsap.to(navbar, { y: -hideBy, duration: 0.3, ease: SMOOTH, overwrite: true });
  };

  window.addEventListener('scroll', () => {
    const y = window.scrollY;

    if (!anyPanelOpen()) {
      if (y <= REVEAL_ZONE || y < lastY) show();
      else if (y > lastY) hide();
    }

    lastY = y;
  }, { passive: true });
}

/* ─── NAVBAR INIT ─────────────────────────────────────── */
function initNavbar() {
  const navbar    = document.getElementById('navbar');
  const menuBtn   = document.getElementById('menuBtn');
  const cartBtn   = document.getElementById('cartBtn');
  const hamburger = document.getElementById('hamburger');
  const menuFace  = menuBtn.querySelector('.nav-btn__face');
  const cartFace  = cartBtn.querySelector('.nav-btn__face');

  gsap.set(menuFace, { y: REST });
  gsap.set(cartFace, { y: REST });

  attachPress(menuBtn, menuFace);
  attachPress(cartBtn, cartFace);

  menuBtn.addEventListener('mouseenter', () => hamburger.classList.add('is-hovered'));
  menuBtn.addEventListener('mouseleave', () => hamburger.classList.remove('is-hovered'));

  reserveNavbarSpace();
  window.addEventListener('resize', reserveNavbarSpace);
  initNavbarScrollHide(navbar);
}

initNavbar();
