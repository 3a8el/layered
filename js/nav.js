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

  // Landing on a page already scrolled to a #anchor, or the browser
  // restoring a previous scroll position, fires a 'scroll' event that's
  // indistinguishable from a real user gesture -- and its size can't be
  // used to tell them apart either: a small anchor jump looks just like a
  // small real scroll, and a big one can look just like a fast mobile
  // fling (unlike desktop wheel/trackpad ticks, iOS inertial scrolling
  // routinely reports single-event deltas of 400px+). A magnitude
  // threshold was tried here and is wrong on both ends -- too low and it
  // misses real jumps, too high and it swallows real flicks. What's
  // actually true is *when* this can happen: only in the brief window
  // right after the listener attaches, before the browser's own scroll
  // restoration has settled. So don't evaluate hide/show at all during
  // that window, regardless of size -- just track lastY through it. After
  // it passes, every scroll is a real user gesture, at any magnitude.
  let settled = false;
  setTimeout(() => { settled = true; lastY = window.scrollY; }, 500);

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

    if (!settled) {
      lastY = y;
      return;
    }

    if (!anyPanelOpen()) {
      if (y <= REVEAL_ZONE || y < lastY) show();
      else if (y > lastY) hide();
    }

    lastY = y;
  }, { passive: true });
}

/* ─── FOOTER ENTRANCE ───────────────────────────────────
   Rises up from a tiny pill/circle, overshoots past full size, then
   settles -- followed by its own content cascading in as a staggered
   grid reveal. Shared across every page since the footer is too. */
function initFooterEntrance() {
  const footer = document.querySelector('.footer');
  if (!footer) return;

  // Applied immediately, on every page, regardless of async content below --
  // this is what keeps the footer invisible from frame 1. It used to live
  // inside setup() alongside the ScrollTrigger creation, both deferred
  // together until 'menu:rendered' on the home page -- which meant the
  // footer sat there fully visible, full-size, directly under the hero
  // (nothing else had loaded yet) for however long the product fetch took.
  // Harmless on scroll-height/reachability grounds even applied this early,
  // since the trigger below is anchored to the *previous* element, not the
  // footer's own geometry.
  gsap.set(footer, { transformOrigin: '50% 100%', scale: 0.05, y: 60, borderRadius: 700, opacity: 0 });

  const setup = () => {
    // The ScrollTrigger watches the element right *before* the footer, not
    // the footer itself -- deliberately. fromTo() renders its FROM state
    // (scale:0.05) immediately, the instant this runs. scale doesn't
    // affect normal layout/reflow, but it DOES shrink the footer's
    // contribution to the page's *scrollable* area (browsers compute
    // scrollHeight from elements' post-transform painted extent), which
    // shrinks the page's own max scroll while the footer sits there
    // pre-shrunk. If the trigger were anchored to the footer's own
    // geometry, that self-shrinking would make it try to fire past a
    // scroll position that keeps receding out of reach as long as it
    // stays unfired -- a self-defeating loop (this was tried, and is why
    // an earlier version of this used a "bottom bottom+=150" anchor as a
    // workaround instead: it happened to need much less of that margin to
    // stay reachable, but it also meant not firing until the user had
    // scrolled through nearly the footer's *entire* height as blank,
    // invisible space -- unnoticeable on desktop, a long wall of empty
    // page on mobile, where the footer's content stacks into a single
    // column and gets much taller relative to the viewport). Anchoring to
    // the previous element sidesteps the whole problem: its geometry is
    // never touched by this animation, so the trigger point is stable
    // regardless of the footer's current scale.
    const trigger = footer.previousElementSibling || footer;
    const tl = gsap.timeline({
      scrollTrigger: { trigger, start: 'bottom 90%' },
    });

    tl.fromTo(footer,
      { scale: 0.05, y: 60, borderRadius: 700, opacity: 0 },
      { scale: 1, y: 0, borderRadius: 30, opacity: 1, duration: 1.1, ease: BOUNCE }
    );

    const pieces = footer.querySelectorAll('.footer__col, .footer__marquee, .footer__bottom');
    tl.from(pieces, {
      opacity: 0, y: 20, scale: 0.85,
      duration: 0.5, ease: SMOOTH,
      stagger: { each: 0.1, grid: 'auto', from: 'start' },
    }, '-=0.5');
  };

  // On the home page, menu items are fetched from the API and injected
  // into .menu well after this script runs -- setting the trigger up
  // immediately would compute its position against the page's much
  // shorter pre-content height. Since that position can already be behind
  // scrollY:0 at that point, ScrollTrigger fires the entrance the instant
  // it's created, before the user has scrolled (or even seen the page) at
  // all. Wait for the real content on any page that has it.
  if (document.querySelector('.menu')) {
    document.addEventListener('menu:rendered', setup, { once: true });
  } else {
    setup();
  }
}

/* ─── LANGUAGE BUTTON ───────────────────────────────────
   Next to the menu button on every page: "عربي", or "EN" in Arabic. */
function addLanguageButton(menuBtn) {
  const btn = document.createElement('button');
  btn.type = 'button';
  btn.className = 'nav-btn nav-btn--lang';
  btn.lang = IS_AR ? 'en' : 'ar';
  btn.setAttribute('aria-label', IS_AR ? 'Switch to English' : 'الموقع بالعربي');
  btn.innerHTML = `
    <div class="nav-btn__face"><span class="nav-btn__lang">${IS_AR ? 'EN' : 'عربي'}</span></div>
    <div class="nav-btn__base"></div>
  `;
  btn.addEventListener('click', switchLanguage);
  menuBtn.after(btn);

  const face = btn.querySelector('.nav-btn__face');
  gsap.set(face, { y: REST });
  attachPress(btn, face);
}

/* On phones the header has no room for that button, so the switch is a link
   in the menu panel instead (shown on phones only, see css). The footer has
   one on every screen. data-ar keeps the label from being translated. */
function addLanguageLinks() {
  const label = IS_AR ? 'English' : 'عربي';
  const lang = IS_AR ? 'en' : 'ar';

  const links = document.querySelector('.nav-menu-panel__links');
  if (links) {
    const item = document.createElement('button');
    item.type = 'button';
    item.className = 'nav-menu-panel__link nav-menu-panel__link--lang';
    item.lang = lang;
    item.innerHTML = `
      <img src="assets/icons/flower.svg" alt="" class="nav-menu-panel__icon" />
      <span class="nav-menu-panel__link-text" data-ar="${label}">${label}</span>
    `;
    item.addEventListener('click', switchLanguage);
    links.appendChild(item);
  }

  const legal = document.querySelector('.footer__legal');
  if (legal) {
    const link = document.createElement('button');
    link.type = 'button';
    link.className = 'footer__lang';
    link.lang = lang;
    link.dataset.ar = label;
    link.textContent = label;
    link.addEventListener('click', switchLanguage);
    legal.appendChild(link);
  }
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
  addLanguageButton(menuBtn);
  addLanguageLinks();

  // Checkout and the pages after it have no cart panel of their own.
  if (!document.getElementById('cartPanel')) {
    cartBtn.addEventListener('click', () => { window.location.href = '/#cart'; });
  }

  menuBtn.addEventListener('mouseenter', () => hamburger.classList.add('is-hovered'));
  menuBtn.addEventListener('mouseleave', () => hamburger.classList.remove('is-hovered'));

  reserveNavbarSpace();
  window.addEventListener('resize', reserveNavbarSpace);
  initNavbarScrollHide(navbar);
}

initNavbar();
initFooterEntrance();

/* ─── BFCACHE RESTORE DEFENSE ───────────────────────────
   iOS Safari aggressively serves back/forward navigations from its
   bfcache -- the whole page (DOM + JS heap) gets frozen and restored
   exactly as it was, with none of the init code above re-running. If the
   user had the nav menu, cart panel, or auth modal open (or the navbar
   mid-hide) at the moment they navigated away, that's precisely the state
   they'd land back in -- a panel stuck open over the page, or a header
   that never comes back, with no fresh page load to fix it. Force
   everything back to a clean baseline whenever that happens. */
window.addEventListener('pageshow', (e) => {
  if (!e.persisted) return;
  document.querySelectorAll('.cart-panel.is-open, .nav-menu-panel.is-open, .auth-modal.is-open')
    .forEach((el) => el.classList.remove('is-open'));
  const navbar = document.getElementById('navbar');
  if (navbar) gsap.set(navbar, { y: 0, opacity: 1 });
});
