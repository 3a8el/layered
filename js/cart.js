/* ═══════════════════════════════════════════════════════
   LAYERED — cart.js
   Cart state, persisted to localStorage and shared across
   every page. Fires 'cart:updated' on every change so the
   UI (qty controls, cart panel, badge) can stay in sync.
═══════════════════════════════════════════════════════ */

const CART_KEY = 'layered_cart';

/* Product ids that were renamed: carts saved before the change, and old
   links, still use the first one. */
const RENAMED_PRODUCTS = { 'dolce': 'dulce', 'mini-dolce': 'mini-dulce' };

(function renameCartProducts() {
  const cart = getCart();
  let changed = false;
  Object.entries(RENAMED_PRODUCTS).forEach(([oldId, newId]) => {
    if (!cart[oldId]) return;
    cart[newId] = { ...cart[oldId], id: newId, qty: cart[oldId].qty + (cart[newId]?.qty || 0) };
    delete cart[oldId];
    changed = true;
  });
  if (changed) localStorage.setItem(CART_KEY, JSON.stringify(cart));
})();

function getCart() {
  try {
    return JSON.parse(localStorage.getItem(CART_KEY)) || {};
  } catch {
    return {};
  }
}

function saveCart(cart) {
  localStorage.setItem(CART_KEY, JSON.stringify(cart));
  document.dispatchEvent(new CustomEvent('cart:updated'));
}

function setCartQty(id, qty, meta) {
  const cart = getCart();
  if (qty <= 0) {
    delete cart[id];
  } else {
    cart[id] = { ...meta, id, qty };
  }
  saveCart(cart);
}

function getCartQty(id) {
  const cart = getCart();
  return cart[id] ? cart[id].qty : 0;
}

function getCartItems() {
  return Object.values(getCart());
}

function getCartCount() {
  return getCartItems().reduce((sum, item) => sum + item.qty, 0);
}

function getCartTotal() {
  return getCartItems().reduce((sum, item) => sum + item.price * item.qty, 0);
}

/* Every price on the site goes through here: "EGP 1,960". 'en-US' keeps the
   same digits and comma whatever language the visitor's browser is in. */
function formatPrice(amount) {
  // The space is a non-breaking one, so a price never splits over two lines.
  return `EGP\u00a0${Number(amount).toLocaleString('en-US')}`;
}

function clearCart() {
  saveCart({});
}

/* Builds a Date for hour:minute today in Africa/Cairo time — correct
   regardless of the visitor's own browser timezone. */
function getEgyptTimeToday(hour, minute) {
  const now = new Date();
  const parts = new Intl.DateTimeFormat('en-US', {
    timeZone: 'Africa/Cairo',
    year: 'numeric', month: '2-digit', day: '2-digit',
    hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false,
  }).formatToParts(now).reduce((acc, p) => { acc[p.type] = p.value; return acc; }, {});

  const egyptNowAsUTC = Date.UTC(parts.year, parts.month - 1, parts.day, parts.hour, parts.minute, parts.second);
  const offsetMs = egyptNowAsUTC - now.getTime();

  const targetAsEgyptWallClock = Date.UTC(parts.year, parts.month - 1, parts.day, hour, minute, 0);
  return new Date(targetAsEgyptWallClock - offsetMs);
}

/* "6:00 PM" -> a Date for that time today, interpreted as Egypt time
   (the kitchen's actual clock) */
function parseTimeToday(timeStr) {
  const match = String(timeStr).match(/(\d+):(\d+)\s*(AM|PM)/i);
  if (!match) return null;

  let [, h, m, ampm] = match;
  h = parseInt(h);
  m = parseInt(m);
  if (ampm.toUpperCase() === 'PM' && h !== 12) h += 12;
  if (ampm.toUpperCase() === 'AM' && h === 12) h = 0;

  return getEgyptTimeToday(h, m);
}

/* Kitchen closes at the earliest last-order time among cart items */
function getCartCutoff() {
  const times = getCartItems()
    .map(item => parseTimeToday(item.lastOrderTime))
    .filter(Boolean);
  if (!times.length) return null;
  return new Date(Math.min(...times));
}

/* "2026-11-05" -> local midnight on that date (new Date("2026-11-05")
   would be UTC midnight instead, i.e. the day before in some timezones). */
function parseIsoDate(iso) {
  if (!iso) return null;
  const [y, m, d] = iso.split('-').map(Number);
  return new Date(y, m - 1, d);
}

/* When the kitchen is fully booked: the first date it can deliver again
   ("2026-11-05"), else null. Filled in by loadKitchenStatus(). */
let kitchenAvailableFrom = null;

/* Delivery times from the dashboard: the list offered every day (null =
   not loaded, so checkout keeps the ones in its HTML), and the ones marked
   full by day, e.g. { "2026-12-30": ["3-5 PM"] }. */
let deliveryTimes = null;
let fullDeliveryTimes = {};

async function loadKitchenStatus() {
  try {
    const res = await fetch(`${API_BASE}/kitchen`);
    const kitchen = await res.json();
    kitchenAvailableFrom = kitchen.availableFrom;
    deliveryTimes = kitchen.deliveryTimes || null;
    fullDeliveryTimes = kitchen.fullTimes || {};
  } catch {
    // Treat the kitchen as open; the API still rejects a blocked date.
  }
  return kitchenAvailableFrom;
}

/* Earliest date a delivery can be scheduled for, respecting each
   cart item's days-in-advance requirement, today's cutoff, and the
   kitchen being fully booked. */
function getMinDeliveryDate() {
  const items = getCartItems();
  const maxDays = items.reduce((max, item) => Math.max(max, item.daysInAdvance || 1), 1);
  const cutoff = getCartCutoff();

  let daysToAdd = maxDays;
  if (cutoff && new Date() > cutoff) daysToAdd += 1;

  const date = new Date();
  date.setHours(0, 0, 0, 0);
  date.setDate(date.getDate() + daysToAdd);

  const kitchenFrom = parseIsoDate(kitchenAvailableFrom);
  return kitchenFrom && kitchenFrom > date ? kitchenFrom : date;
}

/* ─── FREE DELIVERY ON MINIS ──────────────────────────────
   2 or more minis = free delivery. Minis only: a cart with a tray in it
   pays normal delivery, and so does North Coast. The backend decides what
   is really charged, in Order::shippingFeeFor(). Keep the two the same. */
const FREE_DELIVERY_MINIS = 2;

function isMiniItem(item) {
  return item.size === 'mini';
}

function getMinisOnlyCount() {
  const items = getCartItems();
  return items.every(isMiniItem) ? getCartCount() : 0;
}

function hasFreeDelivery(neighborhood = '') {
  return neighborhood !== 'North Coast' && getMinisOnlyCount() >= FREE_DELIVERY_MINIS;
}

/* Keeps the small badge on the navbar cart icon in sync everywhere. */
function syncCartBadge() {
  const badge = document.getElementById('cartBadge');
  if (!badge) return;
  const count = getCartCount();
  badge.textContent = count;
  badge.classList.toggle('is-empty', count === 0);
}
document.addEventListener('cart:updated', syncCartBadge);
syncCartBadge();
