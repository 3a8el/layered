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
  // something, so fall back to the kitchen's standard 9 PM close.
  const cutoff        = getCartCutoff() || getEgyptTimeToday(21, 0);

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
    countdownEl.textContent = IS_AR ? `${String(hh).padStart(2, '0')} : ${mm} : ${ss}` : `${hh}h : ${mm}m : ${ss}s`;
    subEl.textContent = `Order by ${cutoffLabel} tonight for tomorrow's delivery.`;

    const isClosingSoon = diff < CLOSING_SOON_MS;
    titleEl.classList.toggle('is-hidden', !isClosingSoon);
    if (isClosingSoon) titleEl.textContent = 'The Kitchen Closes Soon!';
  };

  tick();
  cartCountdownInterval = setInterval(tick, 1000);
}

/* ─── MINI OFFER ──────────────────────────────────────────
   "One's lonely" with one mini in the cart, "Full bag" from two. Hidden
   when the cart is empty or has a tray in it (see hasFreeDelivery()). */
function getCartOfferEl() {
  let el = document.getElementById('cartOffer');
  if (!el) {
    el = document.createElement('div');
    el.id = 'cartOffer';
    el.className = 'cart-offer';
    document.getElementById('cartItems').after(el);
  }
  return el;
}

function createOfferBag(minis) {
  const slots = [0, 1].map(i => minis[i]
    ? `<img src="${minis[i].image}" alt="" class="cart-offer__slot" />`
    : `<div class="cart-offer__slot cart-offer__slot--empty">
         <span class="cart-offer__slot-plus"></span>
         your pick
       </div>`);
  return `
    <div class="cart-offer__bag" aria-hidden="true">
      <div class="cart-offer__handle"></div>
      <div class="cart-offer__bag-body">
        <div class="cart-offer__slots">${slots.join('')}</div>
        <img src="assets/icons/Layered-Primary-Logo.svg" alt="" class="cart-offer__logo" />
      </div>
    </div>
  `;
}

function createOfferPick(mini) {
  return `
    <div class="cart-offer__pick">
      <img src="${mini.image}" alt="" class="cart-offer__pick-img" />
      <div class="cart-offer__pick-info">
        <span class="cart-offer__pick-name">${mini.name.replace(/^mini\s+/i, '')}</span>
        <span class="cart-offer__pick-price">${formatPrice(mini.price)}</span>
      </div>
      <button type="button" class="qty-btn qty-btn--plus" data-pick="${mini.id}" aria-label="Add ${mini.name}">
        <div class="qty-btn__face"><span class="qty-icon qty-icon--plus"></span></div>
        <div class="qty-btn__base"></div>
      </button>
    </div>
  `;
}

async function renderCartOffer() {
  const el = getCartOfferEl();
  const count = getMinisOnlyCount();
  el.classList.toggle('is-visible', count > 0);
  if (!count) {
    el.innerHTML = '';
    return;
  }

  // One entry per mini, so 2 of the same flavor fill both slots.
  const minis = getCartItems().flatMap(item => Array(item.qty).fill(item));
  const full = hasFreeDelivery();

  el.innerHTML = `
    ${createOfferBag(minis)}
    <div class="cart-offer__content">
      <div role="status">
        <h4 class="cart-offer__title">${full ? 'Full bag. Free delivery, from Mama.' : 'One’s lonely.'}</h4>
        <p class="cart-offer__line">${full
          ? 'sharing is optional.'
          : 'one more mini = <strong>free delivery</strong>. (mama’s paying, shh)'}</p>
      </div>
      ${full ? '' : '<div class="cart-offer__picks"></div>'}
    </div>
  `;
  if (full) return;

  const products = await getProducts().catch(() => []);
  // The cart may have changed while the products were loading.
  const picks = el.querySelector('.cart-offer__picks');
  if (!picks || picks.childElementCount) return;

  const available = products.filter(p => isMiniProduct(p) && !p.outOfStock && !isAtStockLimit(p.id));
  picks.innerHTML = available.map(createOfferPick).join('');
  picks.querySelectorAll('[data-pick]').forEach(btn => {
    const face = btn.querySelector('.qty-btn__face');
    gsap.set(face, { y: QTY_REST });
    attachPress(btn, face, QTY_REST);
    btn.addEventListener('click', () => {
      const mini = available.find(p => p.id === btn.dataset.pick);
      setCartQty(mini.id, getCartQty(mini.id) + 1, {
        name: mini.name,
        price: mini.price,
        image: mini.image,
        size: mini.size,
        lastOrderTime: mini.lastOrderTime,
        daysInAdvance: mini.daysInAdvance || 1,
      });
      window.umami?.track('add_to_cart', { product: mini.name, price: mini.price, source: 'mini_offer' });
    });
  });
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
  totalEl.textContent = formatPrice(getCartTotal());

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
          <span class="cart-item__price">${formatPrice(item.price * item.qty)}</span>
        </div>
        ${createQtyControl(item)}
      `;
      list.appendChild(row);
    });

    wireQtyButtons(list);
  }

  renderCartOffer();
  document.querySelector('.cart-panel__shipping-note').textContent = hasFreeDelivery()
    ? 'Free delivery, on mama'
    : 'Shipping fees calculated at checkout';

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
  // The cart is on the left in Arabic.
  if (IS_AR) panel.style.left = window.innerWidth > 768 ? `${getFlyoutLeft()}px` : '';
  else panel.style.right = window.innerWidth > 768 ? `${getFlyoutRight()}px` : '';
}

/* Each block (header, items/empty-message, timer, footer) starts tiny and
   grows in, staggered so they cascade rather than pop in together.
   Deliberately no overshoot ease here (unlike the nav menu panel's
   springboard) -- scaling past 100% inside the panel's own
   overflow-y:auto briefly pushed content past its scrollable bounds,
   flashing a scrollbar open for the duration of the animation. Re-
   triggered on every open, not just the first. */
function animateCartPanelContents(panel) {
  const pieces = panel.querySelectorAll('.cart-panel__header, .cart-item, .cart-panel__empty, .cart-offer, .cart-panel__timer, .cart-panel__footer > *');
  gsap.set(pieces, { scale: 0.5, opacity: 0 });
  gsap.to(pieces, {
    scale: 1, opacity: 1, duration: 0.35, ease: 'power2.out',
    stagger: 0.06, overwrite: true,
  });
}

/* When the cart is taller than the screen, the checkout bar waits below the
   edge and slides in as soon as the customer scrolls, then stays put (it's
   position:sticky). In a short cart it's simply there. */
function tuckCheckoutBar(panel) {
  const bar = document.getElementById('cartFooter');
  const tucked = panel.scrollHeight > panel.clientHeight + 1;
  bar.classList.toggle('is-tucked', tucked);
  if (!tucked) return;

  const onScroll = () => {
    if (panel.scrollTop < 8) return;
    bar.classList.remove('is-tucked');
    panel.removeEventListener('scroll', onScroll);
  };
  panel.addEventListener('scroll', onScroll, { passive: true });
}

function initCartPanel() {
  const cartBtn = document.getElementById('cartBtn');
  const panel   = document.getElementById('cartPanel');

  positionCartPanel();
  window.addEventListener('resize', positionCartPanel);

  const open  = () => {
    positionCartPanel();
    panel.scrollTop = 0;
    document.getElementById('navMenuPanel')?.classList.remove('is-open');
    panel.classList.add('is-open');
    animateCartPanelContents(panel);
    tuckCheckoutBar(panel);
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

  // "Back to cart" and the cart button on pages without a cart land here.
  if (window.location.hash === '#cart') {
    history.replaceState(null, '', window.location.pathname + window.location.search);
    setTimeout(open, 400);
  }

  const checkoutBtn = document.getElementById('cartCheckout');
  if (checkoutBtn) {
    checkoutBtn.addEventListener('click', () => {
      window.location.href = 'checkout';
    });
  }
}

document.addEventListener('cart:updated', renderCartPanel);
// Changing the cart shows the bar too: the new cart may be too short to scroll.
document.addEventListener('cart:updated', () => document.getElementById('cartFooter').classList.remove('is-tucked'));
renderCartPanel();
initCartPanel();
