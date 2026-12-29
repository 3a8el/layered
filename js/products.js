/* ═══════════════════════════════════════════════════════
   LAYERED — products.js
   Loads product data and renders the menu list. Also used
   by product.js to render "related products" cards with
   the exact same markup/behavior.
═══════════════════════════════════════════════════════ */

/* Fetched once per page: the menu, the product page and the cart's mini
   offer all share the same request. */
let productsRequest = null;

/* How many of each product can still be ordered, by id. null, or missing
   before the products load = no limit known. The API always checks too. */
const stockLeft = {};

function isAtStockLimit(id) {
  return stockLeft[id] != null && getCartQty(id) >= stockLeft[id];
}

function getProducts() {
  if (!productsRequest) {
    productsRequest = fetch(`${API_BASE}/products`).then(res => res.json()).then(products => {
      products.forEach(p => { stockLeft[p.id] = p.stock ?? null; });
      rememberArabicNames(products);
      return products;
    });
    productsRequest.catch(() => { productsRequest = null; });
  }
  return productsRequest;
}

/* ─── SIZES ───────────────────────────────────────────────
   Each flavor is two products: the tray ("halawa") and its mini
   ("mini-halawa"). The mini's slug is the tray's slug with "mini-" in
   front; that's what pairs them for the size switch. */
const MINI_PREFIX = 'mini-';

function isMiniProduct(product) {
  return product.size === 'mini';
}

function findMiniOf(tray, products) {
  return products.find(p => isMiniProduct(p) && p.id === MINI_PREFIX + tray.id);
}

function findTrayOf(mini, products) {
  return products.find(p => !isMiniProduct(p) && MINI_PREFIX + p.id === mini.id);
}

function formatShortDate(date) {
  if (IS_AR) return `${date.getDate()} ${AR_MONTHS[date.getMonth()]}`;
  return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

/* Qty control markup: carries the product data the cart needs
   (id/name/price/image/lastOrderTime) as data-* attributes so
   wireQtyButtons() can update the cart without extra lookups.
   Reused by createMenuItem(), the product-hero, and cart rows.
   Out-of-stock products get a disabled control (wireQtyButtons()
   skips it), so they can't be added to the cart. */
function createQtyControl(product) {
  const qty = getCartQty(product.id);
  const disabled = product.outOfStock ? ' disabled' : '';
  return `
    <div class="menu-item__qty qty-control${product.outOfStock ? ' qty-control--disabled' : ''}"
      data-id="${product.id}"
      data-name="${product.name}"
      data-price="${product.price}"
      data-image="${product.image}"
      data-size="${product.size || 'full'}"
      data-last-order="${product.lastOrderTime || ''}"
      data-days-advance="${product.daysInAdvance || 1}">
      <button class="qty-btn qty-btn--minus" aria-label="Decrease"${disabled}>
        <div class="qty-btn__face"><span class="qty-icon"></span></div>
        <div class="qty-btn__base"></div>
      </button>
      <span class="qty-value">${qty}</span>
      <button class="qty-btn qty-btn--plus" aria-label="Increase"${disabled}>
        <div class="qty-btn__face"><span class="qty-icon qty-icon--plus"></span></div>
        <div class="qty-btn__base"></div>
      </button>
    </div>
  `;
}

/* ─── SIZE SWITCH (The Full Table / The Mini) ───────────
   Used in the product page's hero. The menu has tabs instead. */
function createSizeSwitch(product, sizes) {
  const option = (size, label) => {
    const active = sizes[size] === product;
    return `
      <button type="button" class="size-switch__btn${active ? ' is-active' : ''}" data-size="${size}" aria-pressed="${active}">
        <span class="size-switch__face">
          <span class="size-switch__label">${label}</span>
          <span class="size-switch__servings">${sizes[size].servings}</span>
        </span>
      </button>
    `;
  };
  return `
    <div class="size-switch" role="group" aria-label="Size">
      ${option('full', 'The Full Table')}
      ${option('mini', 'The Mini')}
    </div>
  `;
}

function createMenuItem(product) {
  const article = document.createElement('article');
  article.className = 'menu-item';
  article.dataset.id = product.id;
  article.dataset.size = product.size || 'full';

  const days = product.daysInAdvance;

  article.innerHTML = `
    <div class="menu-item__media">
      <img src="${product.image}" alt="${product.name}" class="menu-item__img" />
      ${createStockBadge(product)}
    </div>
    <div class="menu-item__body">
      <div class="menu-item__data">

        <div class="menu-item__info">
          <h3 class="menu-item__name">${product.name}</h3>
          <p class="menu-item__desc">${productDescription(product)}</p>
        </div>

        <div class="menu-item__tags">
          <span class="tag">
            <img src="assets/icons/calendar-icon.svg" alt="" class="tag__icon" />
            ${days} day${days > 1 ? 's' : ''} in advance
          </span>
          <span class="tag">
            <img src="assets/icons/serving-icon.svg" alt="" class="tag__icon" />
            ${product.servings}
          </span>
          <span class="tag tag--wide">
            <img src="assets/icons/clock-icon.svg" alt="" class="tag__icon" />
            Last Order ${product.lastOrderTime}
          </span>
        </div>

      </div>

      <div class="menu-item__side">
        <span class="menu-item__price">${formatPrice(product.price)}</span>

        ${createQtyControl(product)}
      </div>

    </div>
  `;

  return article;
}

/* ─── SHARED INTERACTIONS ─────────────────────────────────
   Reused by main.js (home menu list) and product.js
   (related-products grid + the single-product qty control).
────────────────────────────────────────────────────────── */

/* Flies a clone of the product thumbnail from the plus button to the
   cart icon on add-to-cart, then gives the cart icon a little pop. */
function flyToCart(sourceEl, imageUrl) {
  const cartBtn = document.getElementById('cartBtn');
  if (!cartBtn || !imageUrl) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const startRect = sourceEl.getBoundingClientRect();
  const endRect = cartBtn.getBoundingClientRect();
  const startX = startRect.left + startRect.width / 2;
  const startY = startRect.top + startRect.height / 2;
  const endX = endRect.left + endRect.width / 2;
  const endY = endRect.top + endRect.height / 2;

  const flyer = document.createElement('img');
  flyer.src = imageUrl;
  flyer.className = 'fly-to-cart';
  flyer.alt = '';
  document.body.appendChild(flyer);

  gsap.set(flyer, { xPercent: -50, yPercent: -50, x: startX, y: startY, scale: 0.9, opacity: 1 });

  gsap.timeline({ onComplete: () => flyer.remove() })
    .to(flyer, { x: endX, y: endY - 50, scale: 0.35, duration: 0.45, ease: 'power1.out' })
    .to(flyer, { y: endY, scale: 0.1, opacity: 0, duration: 0.18, ease: 'power1.in' })
    .to(cartBtn.querySelector('.nav-btn__face'), { scale: 1.15, duration: 0.12, ease: 'power2.out', yoyo: true, repeat: 1 }, '-=0.15');
}

/* "Sold out" takes priority over "Few left" if both are switched on. */
function createStockBadge(product) {
  if (product.outOfStock) return '<span class="sold-out-badge">Sold out</span>';
  if (product.fewLeft) return '<span class="sold-out-badge sold-out-badge--few-left">Few left</span>';
  return '';
}

/* Small note above the + when the cart already has all that's left. */
function showStockNote(control, id) {
  control.querySelector('.qty-control__note')?.remove();
  const note = document.createElement('span');
  note.className = 'qty-control__note';
  note.setAttribute('role', 'status');
  note.textContent = stockLeft[id] === 0 ? 'Sold out' : `Only ${stockLeft[id]} left`;
  control.appendChild(note);
  setTimeout(() => note.remove(), 2200);
}

function wireQtyButtons(root = document) {
  root.querySelectorAll('.qty-control:not(.qty-control--disabled)').forEach(control => {
    const minus = control.querySelector('.qty-btn--minus');
    const plus  = control.querySelector('.qty-btn--plus');
    const value = control.querySelector('.qty-value');
    const id    = control.dataset.id;
    const meta  = {
      name: control.dataset.name,
      price: Number(control.dataset.price),
      image: control.dataset.image,
      size: control.dataset.size,
      lastOrderTime: control.dataset.lastOrder,
      daysInAdvance: Number(control.dataset.daysAdvance) || 1,
    };

    plus.addEventListener('click', () => {
      if (isAtStockLimit(id)) {
        showStockNote(control, id);
        return;
      }
      flyToCart(plus.querySelector('.qty-btn__face'), meta.image);
      setCartQty(id, getCartQty(id) + 1, meta);
      // Optional chaining: if the analytics script is ad-blocked or fails to
      // load, adding to cart must still work regardless.
      window.umami?.track('add_to_cart', { product: meta.name, price: meta.price });
    });

    minus.addEventListener('click', () => {
      setCartQty(id, Math.max(0, getCartQty(id) - 1), meta);
    });
  });

  root.querySelectorAll('.qty-btn').forEach(btn => {
    const face = btn.querySelector('.qty-btn__face');
    gsap.set(face, { y: QTY_REST });
    if (!btn.disabled) attachPress(btn, face, QTY_REST);
  });
}

/* Keep every qty control on the page (a product can appear more
   than once, e.g. in "related products") in sync with the cart. */
function syncQtyDisplays() {
  document.querySelectorAll('.qty-control').forEach(control => {
    const value = control.querySelector('.qty-value');
    value.textContent = getCartQty(control.dataset.id);
  });
}
document.addEventListener('cart:updated', syncQtyDisplays);

function revealMenuItems(root = document) {
  gsap.utils.toArray(root.querySelectorAll('.menu-item:not([hidden])')).forEach((item, i) => {
    gsap.from(item, {
      scrollTrigger: {
        trigger: item,
        start: 'top 85%',
      },
      y: 40,
      opacity: 0,
      duration: 0.7,
      ease: 'power3.out',
      delay: i * 0.1,
    });
  });
}

/* Clicking a card (outside the qty control) opens its product page */
function wireMenuItemLinks(root = document) {
  root.querySelectorAll('.menu-item').forEach(item => {
    item.addEventListener('click', (e) => {
      if (e.target.closest('.menu-item__qty')) return;
      window.location.href = `product?id=${item.dataset.id}`;
    });
  });
}

/* "Sunday" within the coming week, "Nov 12" further out (where a bare
   weekday name would be ambiguous). */
function formatNearDate(date) {
  const weekAhead = new Date();
  weekAhead.setHours(0, 0, 0, 0);
  weekAhead.setDate(weekAhead.getDate() + 7);
  return date < weekAhead
    ? (IS_AR ? AR_DAYS[date.getDay()] : date.toLocaleDateString('en-US', { weekday: 'long' }))
    : formatShortDate(date);
}

/* Kitchen-wide "fully booked" notice above the menu, set from the
   dashboard. Hidden once the first available date is no later than
   tomorrow anyway (nothing left to block). */
async function renderKitchenFullNotice(list) {
  const firstAvailable = parseIsoDate(await loadKitchenStatus());
  const tomorrow = new Date();
  tomorrow.setHours(0, 0, 0, 0);
  tomorrow.setDate(tomorrow.getDate() + 1);
  if (!firstAvailable || firstAvailable <= tomorrow) return;

  const fullUntil = new Date(firstAvailable);
  fullUntil.setDate(fullUntil.getDate() - 1);

  const notice = document.createElement('div');
  notice.className = 'menu__notice';
  notice.innerHTML = `
    <h3 class="menu__notice-title">The kitchen’s full till ${formatNearDate(fullUntil)}</h3>
    <p class="menu__notice-text">Mama’s kitchen is fully booked. You can order now for ${formatNearDate(firstAvailable)} delivery.</p>
  `;
  list.before(notice);
}

/* ─── SIZE TABS ───────────────────────────────────────────
   The Full Table (size "full") / The Minis (size "mini"). Every card is rendered once; switching tabs just hides the
   other size, so the qty buttons stay wired. A product's size is set in
   the dashboard ("Size"). The chosen tab is remembered for the visit, so
   coming back from a mini's page lands on The Minis again. */
const MENU_SIZE_KEY = 'layered_menu_size';

function rememberMenuSize(size) {
  try { sessionStorage.setItem(MENU_SIZE_KEY, size); } catch (e) { /* private mode */ }
}

function getRememberedMenuSize() {
  try { return sessionStorage.getItem(MENU_SIZE_KEY) === 'mini' ? 'mini' : 'full'; } catch (e) { return 'full'; }
}

const TAB_DESCRIPTIONS = { full: 'serves 6-8', mini: 'just for you' };

function fillMenuTabPrices(products) {
  Object.keys(TAB_DESCRIPTIONS).forEach(size => {
    const el = document.querySelector(`[data-tab-desc="${size}"]`);
    if (!el) return;
    const prices = products.filter(p => (p.size || 'full') === size).map(p => Number(p.price));
    // The price part is its own span so phones can hide it (see style.css).
    const extra = document.createElement('span');
    extra.className = 'menu-tab__price';
    extra.textContent = prices.length ? ` · from ${formatPrice(Math.min(...prices))}` : ' · coming soon';
    el.textContent = TAB_DESCRIPTIONS[size];
    el.appendChild(extra);
  });
}

function showMenuSize(size) {
  document.querySelectorAll('.menu-tab').forEach(tab => {
    const active = tab.dataset.size === size;
    tab.classList.toggle('is-active', active);
    tab.setAttribute('aria-selected', String(active));
  });

  let visible = 0;
  document.querySelectorAll('.menu__list .menu-item').forEach(item => {
    const show = item.dataset.size === size;
    item.hidden = !show;
    if (show) visible++;
  });

  const empty = document.querySelector('.menu__empty');
  if (empty) empty.hidden = visible > 0;

  // Hidden cards had no height, so scroll-triggered reveals need new positions.
  if (window.ScrollTrigger) ScrollTrigger.refresh();
}

function wireMenuTabs() {
  document.querySelectorAll('.menu-tab').forEach(tab => {
    tab.addEventListener('click', () => {
      showMenuSize(tab.dataset.size);
      rememberMenuSize(tab.dataset.size);
      window.umami?.track('switch_size', { size: tab.dataset.size, source: 'menu' });
    });
  });
}

async function renderMenu() {
  const list = document.querySelector('.menu__list');
  if (!list) return;

  renderKitchenFullNotice(list);
  const products = await getProducts();
  products.forEach(product => list.appendChild(createMenuItem(product)));
  wireMenuItemLinks();
  fillMenuTabPrices(products);
  wireMenuTabs();
  showMenuSize(getRememberedMenuSize());
  document.dispatchEvent(new CustomEvent('menu:rendered'));
}

renderMenu();
