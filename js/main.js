/* ═══════════════════════════════════════════════════════
   LAYERED — main.js
   Home page only (hero entrance + menu scroll reveal).
   Shared navbar logic lives in nav.js.
═══════════════════════════════════════════════════════ */

/* ─── SELECTORS ───────────────────────────────────────── */
const hero      = document.getElementById('hero');
const navbar    = document.getElementById('navbar');
const badge     = document.getElementById('heroBadge');
const tagline   = document.getElementById('heroTagline');
const menuBtn   = document.getElementById('menuBtn');
const cartBtn   = document.getElementById('cartBtn');

/* ═══════════════════════════════════════════════════════
   1. INIT
═══════════════════════════════════════════════════════ */
gsap.set(badge,   { scale: 0.6, rotation: -15, opacity: 0 });
gsap.set(tagline, { y: 24, opacity: 0 });
gsap.set(navbar,  { y: -40, opacity: 0 });

/* ═══════════════════════════════════════════════════════
   2. PAGE LOAD
═══════════════════════════════════════════════════════ */
gsap.timeline({ defaults: { ease: SMOOTH } })
  .to(hero,    { opacity: 1, duration: 0.6 })
  .to(navbar,  { y: 0, opacity: 1, duration: 0.7, ease: BOUNCE }, '-=0.2')
  .from([menuBtn, cartBtn], { scale: 0.7, opacity: 0, duration: 0.5, stagger: 0.1, ease: BOUNCE }, '-=0.4')
  .to(badge,   { scale: 1, rotation: 0, opacity: 1, duration: 0.8, ease: BOUNCE }, '-=0.2')
  .to(tagline, { y: 0, opacity: 1, duration: 0.7 }, '-=0.4');

/* ═══════════════════════════════════════════════════════
   3. BADGE FLOAT
═══════════════════════════════════════════════════════ */
gsap.to(badge, {
  y: '-=2', rotation: 1, duration: 2.8,
  ease: 'sine.inOut', yoyo: true, repeat: -1, delay: 1.5,
});

/* ═══════════════════════════════════════════════════════
   4. BADGE FRAME FLICKER
   Hard-swaps the two nearly-identical star frames on a fast,
   fixed cadence -- no crossfade, just a snapping "electric" cut.
═══════════════════════════════════════════════════════ */
const badgeFrames = badge.querySelectorAll('.hero__badge-frame');
if (badgeFrames.length === 2 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
  let activeFrame = 0;
  setInterval(() => {
    activeFrame = 1 - activeFrame;
    badgeFrames.forEach((frame, i) => frame.classList.toggle('is-visible', i === activeFrame));
  }, 150);
}

/* ═══════════════════════════════════════════════════════
   4. MENU INTERACTIONS + SCROLL ANIMATIONS
   Menu items are injected by products.js — wait for the
   'menu:rendered' event before wiring qty buttons and
   scroll-triggered animations.
═══════════════════════════════════════════════════════ */
document.addEventListener('menu:rendered', () => {
  wireQtyButtons();
  revealMenuItems();
  ScrollTrigger.refresh();
});

gsap.from('.menu__header', {
  scrollTrigger: {
    trigger: '.menu__header',
    start: 'top 90%',
  },
  y: 20,
  opacity: 0,
  duration: 0.6,
  ease: 'power3.out',
});
