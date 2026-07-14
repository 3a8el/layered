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

/* ─── NAVBAR INIT ─────────────────────────────────────── */
function initNavbar() {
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
}

initNavbar();
