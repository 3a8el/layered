/* ═══════════════════════════════════════════════════════
   LAYERED — products.js
   Loads product data and renders the menu list. Also used
   by product.js to render "related products" cards with
   the exact same markup/behavior.
═══════════════════════════════════════════════════════ */

async function getProducts() {
  const res = await fetch(`${API_BASE}/products`);
  return res.json();
}

/* Qty control markup: carries the product data the cart needs
   (id/name/price/image/lastOrderTime) as data-* attributes so
   wireQtyButtons() can update the cart without extra lookups.
   Reused by createMenuItem(), the product-hero, and cart rows. */
function createQtyControl(product) {
  const qty = getCartQty(product.id);
  return `
    <div class="menu-item__qty qty-control"
      data-id="${product.id}"
      data-name="${product.name}"
      data-price="${product.price}"
      data-image="${product.image}"
      data-last-order="${product.lastOrderTime || ''}"
      data-days-advance="${product.daysInAdvance || 1}">
      <button class="qty-btn qty-btn--minus" aria-label="Decrease">
        <div class="qty-btn__face"><span class="qty-icon"></span></div>
        <div class="qty-btn__base"></div>
      </button>
      <span class="qty-value">${qty}</span>
      <button class="qty-btn qty-btn--plus" aria-label="Increase">
        <div class="qty-btn__face"><span class="qty-icon qty-icon--plus"></span></div>
        <div class="qty-btn__base"></div>
      </button>
    </div>
  `;
}

function createMenuItem(product) {
  const article = document.createElement('article');
  article.className = 'menu-item';
  article.dataset.id = product.id;

  const days = product.daysInAdvance;

  article.innerHTML = `
    <img src="${product.image}" alt="${product.name}" class="menu-item__img" />
    <div class="menu-item__body">
      <div class="menu-item__data">

        <div class="menu-item__info">
          <h3 class="menu-item__name">${product.name}</h3>
          <p class="menu-item__desc">${product.description}</p>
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
        <span class="menu-item__price">EGP ${product.price}</span>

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

function wireQtyButtons(root = document) {
  root.querySelectorAll('.qty-control').forEach(control => {
    const minus = control.querySelector('.qty-btn--minus');
    const plus  = control.querySelector('.qty-btn--plus');
    const value = control.querySelector('.qty-value');
    const id    = control.dataset.id;
    const meta  = {
      name: control.dataset.name,
      price: Number(control.dataset.price),
      image: control.dataset.image,
      lastOrderTime: control.dataset.lastOrder,
      daysInAdvance: Number(control.dataset.daysAdvance) || 1,
    };

    plus.addEventListener('click', () => {
      setCartQty(id, getCartQty(id) + 1, meta);
    });

    minus.addEventListener('click', () => {
      setCartQty(id, Math.max(0, getCartQty(id) - 1), meta);
    });
  });

  root.querySelectorAll('.qty-btn').forEach(btn => {
    const face = btn.querySelector('.qty-btn__face');
    gsap.set(face, { y: QTY_REST });
    attachPress(btn, face, QTY_REST);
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
  gsap.utils.toArray(root.querySelectorAll('.menu-item')).forEach((item, i) => {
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
      window.location.href = `product.html?id=${item.dataset.id}`;
    });
  });
}

async function renderMenu() {
  const list = document.querySelector('.menu__list');
  if (!list) return;

  const products = await getProducts();
  products.forEach(product => list.appendChild(createMenuItem(product)));
  wireMenuItemLinks();
  document.dispatchEvent(new CustomEvent('menu:rendered'));
}

renderMenu();
