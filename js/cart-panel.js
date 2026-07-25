/* ═══════════════════════════════════════════════════════
   LAYERED — cart-panel.js
   Renders the cart dropdown (items, countdown to the
   kitchen's cutoff, total) and wires the cart button.
═══════════════════════════════════════════════════════ */

let cartCountdownInterval = null;

/* parseTimeToday()/getCartCutoff() live in cart.js — shared with checkout.js */

function updateCartCountdown() {
  const countdownEl = document.getElementById('cartCountdown');
  const titleEl      = document.getElementById('cartTimerTitle');
  const subEl        = document.getElementById('cartTimerSub');
  // getCartCutoff() only knows about items actually in the cart, so it's
  // null when the cart is empty -- the timer still needs to show
  // something, so fall back to the kitchen's standard 6 PM close.
  const cutoff        = getCartCutoff() || getEgyptTimeToday(18, 0);

  if (cartCountdownInterval) clearInterval(cartCountdownInterval);
  if (!cutoff) return;

  const cutoffLabel = cutoff.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', timeZone: 'Africa/Cairo' });
  const CLOSING_SOON_MS = 120 * 60 * 1000;

  const tick = () => {
    const diff = cutoff - new Date();

    if (diff <= 0) {
      countdownEl.textContent = '00:00';
      titleEl.textContent = 'The Kitchen Is Closed';
      titleEl.classList.remove('is-hidden');
      subEl.textContent = 'Orders placed now ship the day after tomorrow.';
      clearInterval(cartCountdownInterval);
      return;
    }

    const totalSeconds = Math.floor(diff / 1000);
    const hh = Math.floor(totalSeconds / 3600);
    const mm = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, '0');
    const ss = String(totalSeconds % 60).padStart(2, '0');
    countdownEl.textContent = `${hh}h : ${mm}m : ${ss}s`;
    subEl.textContent = `Order by ${cutoffLabel} tonight for tomorrow's delivery.`;

    const isClosingSoon = diff < CLOSING_SOON_MS;
    titleEl.classList.toggle('is-hidden', !isClosingSoon);
    if (isClosingSoon) titleEl.textContent = 'The Kitchen Closes Soon!';
  };

  tick();
  cartCountdownInterval = setInterval(tick, 1000);
}

function renderCartPanel() {
  const items    = getCartItems();
  const count    = getCartCount();
  const list     = document.getElementById('cartItems');
  const empty    = document.getElementById('cartEmpty');
  const footer   = document.getElementById('cartFooter');
  const countEl  = document.getElementById('cartCount');
  const totalEl  = document.getElementById('cartTotal');

  countEl.textContent = `${count} Item${count === 1 ? '' : 's'}`;
  totalEl.textContent = `EGP ${getCartTotal()}`;

  list.innerHTML = '';

  const hasItems = items.length > 0;
  empty.classList.toggle('is-visible', !hasItems);
  list.classList.toggle('is-hidden', !hasItems);
  footer.classList.toggle('is-hidden', !hasItems);

  if (hasItems) {
    items.forEach(item => {
      const row = document.createElement('div');
      row.className = 'cart-item';
      row.innerHTML = `
        <img src="${item.image}" alt="${item.name}" class="cart-item__img" />
        <div class="cart-item__info">
          <h4 class="cart-item__name">${item.name}</h4>
          <span class="cart-item__price">EGP ${item.price}</span>
        </div>
        ${createQtyControl(item)}
      `;
      list.appendChild(row);
    });

    wireQtyButtons(list);
  }

  // Always visible, even for an empty cart -- see updateCartCountdown()'s
  // fallback for what it counts down to in that case.
  updateCartCountdown();
}

/* Header height varies by breakpoint/content, so its actual
   rendered position — not a guessed constant — drives the 16px gap. */
function positionCartPanel() {
  const panel = document.getElementById('cartPanel');
  if (!panel) return;
  panel.style.top = `${getFlyoutTop()}px`;

  // Below 768px the panel stretches edge-to-edge via CSS (left+right+width:auto);
  // an inline "right" here would fight that, so only align it to the navbar
  // above that breakpoint, where the panel has its own fixed width instead.
  panel.style.right = window.innerWidth > 768 ? `${getFlyoutRight()}px` : '';
}

/* Each block (header, items/empty-message, timer, footer) starts tiny and
   grows in, staggered so they cascade rather than pop in together.
   Deliberately no overshoot ease here (unlike the nav menu panel's
   springboard) -- scaling past 100% inside the panel's own
   overflow-y:auto briefly pushed content past its scrollable bounds,
   flashing a scrollbar open for the duration of the animation. Re-
   triggered on every open, not just the first. */
function animateCartPanelContents(panel) {
  const pieces = panel.querySelectorAll('.cart-panel__header, .cart-item, .cart-panel__empty, .cart-panel__timer, .cart-panel__footer');
  gsap.set(pieces, { scale: 0.5, opacity: 0 });
  gsap.to(pieces, {
    scale: 1, opacity: 1, duration: 0.35, ease: 'power2.out',
    stagger: 0.06, overwrite: true,
  });
}

function initCartPanel() {
  const cartBtn = document.getElementById('cartBtn');
  const panel   = document.getElementById('cartPanel');

  positionCartPanel();
  window.addEventListener('resize', positionCartPanel);

  const open  = () => {
    positionCartPanel();
    document.getElementById('navMenuPanel')?.classList.remove('is-open');
    panel.classList.add('is-open');
    animateCartPanelContents(panel);
  };
  const close = () => panel.classList.remove('is-open');

  cartBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    panel.classList.contains('is-open') ? close() : open();
  });

  // Capture phase: runs before a qty button's own click handler can
  // rebuild the cart panel's DOM (which would detach e.target and make
  // panel.contains(e.target) wrongly report "outside").
  document.addEventListener('click', (e) => {
    if (panel.classList.contains('is-open') && !panel.contains(e.target) && !cartBtn.contains(e.target)) {
      close();
    }
  }, true);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') close();
  });

  const checkoutBtn = document.getElementById('cartCheckout');
  if (checkoutBtn) {
    checkoutBtn.addEventListener('click', () => {
      window.location.href = 'checkout';
    });
  }
}

document.addEventListener('cart:updated', renderCartPanel);
renderCartPanel();
initCartPanel();
