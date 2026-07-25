/* ═══════════════════════════════════════════════════════
   LAYERED — product.js
   Single product page: reads ?id= from the URL, renders
   the product hero + related products, wires the tabs.
   Reuses getProducts()/createMenuItem()/wireQtyButtons()/
   revealMenuItems()/wireMenuItemLinks() from products.js.
═══════════════════════════════════════════════════════ */

function getProductIdFromUrl() {
  return new URLSearchParams(window.location.search).get('id');
}

function renderProductHero(product) {
  document.title = `Layered — ${product.name}`;
  document.getElementById('breadcrumbCurrent').textContent = product.name;

  const days = product.daysInAdvance;
  const hero = document.getElementById('productHero');

  // The main image is always shown first; any extra gallery photos follow
  // as thumbnails. Products without extras just render a plain image, no
  // thumbnail strip.
  const galleryImages = [product.image, ...(product.images || [])];

  hero.innerHTML = `
    <div class="product-hero__media">
      <img src="${product.image}" alt="${product.name}" class="product-hero__img" id="productHeroImg" />
      ${galleryImages.length > 1 ? `
        <div class="product-hero__thumbs">
          ${galleryImages.map((src, i) => `
            <button type="button" class="product-hero__thumb${i === 0 ? ' is-active' : ''}" data-src="${src}" aria-label="Show photo ${i + 1} of ${product.name}">
              <img src="${src}" alt="" />
            </button>
          `).join('')}
        </div>
      ` : ''}
    </div>
    <div class="product-hero__info">
      <h1 class="product-hero__name">${product.name}</h1>
      <p class="product-hero__desc">${product.description}</p>
      <p class="product-hero__allergens">* Allergens: ${product.allergens}.</p>

      <div class="menu-item__tags">
        <span class="tag">
          <img src="assets/icons/calendar-icon.svg" alt="" class="tag__icon" />
          ${days} day${days > 1 ? 's' : ''} in advance
        </span>
        <span class="tag tag--wide">
          <img src="assets/icons/clock-icon.svg" alt="" class="tag__icon" />
          Last Order ${product.lastOrderTime}
        </span>
        <span class="tag">
          <img src="assets/icons/serving-icon.svg" alt="" class="tag__icon" />
          ${product.servings}
        </span>
      </div>

      <div class="product-hero__footer">
        <span class="product-hero__price">EGP ${product.price}</span>

        ${createQtyControl(product)}
      </div>
    </div>
  `;

  if (galleryImages.length > 1) {
    const mainImg = hero.querySelector('#productHeroImg');
    hero.querySelectorAll('.product-hero__thumb').forEach(thumb => {
      thumb.addEventListener('click', () => {
        mainImg.src = thumb.dataset.src;
        hero.querySelectorAll('.product-hero__thumb').forEach(t => t.classList.remove('is-active'));
        thumb.classList.add('is-active');
      });
    });
  }
}

function renderRelatedProducts(allProducts, currentId) {
  const grid = document.getElementById('relatedGrid');
  const related = allProducts.filter(p => p.id !== currentId).slice(0, 3);
  related.forEach(product => grid.appendChild(createMenuItem(product)));
  wireMenuItemLinks(grid);
}

/* Same 3D press feel as attachPress() (nav/qty buttons), but the
   active tab stays pressed down (y: 0) instead of springing back
   up on mouseleave. */
const TAB_REST = -5;

function wireTabs() {
  const buttons = document.querySelectorAll('.product-tabs__btn');

  buttons.forEach(btn => {
    const face = btn.querySelector('.product-tabs__btn-face');
    gsap.set(face, { y: btn.classList.contains('is-active') ? 0 : TAB_REST });

    btn.addEventListener('mouseenter', () => {
      if (!btn.classList.contains('is-active')) gsap.to(face, { y: TAB_REST / 2, duration: 0.2, ease: SMOOTH, overwrite: true });
    });
    btn.addEventListener('mouseleave', () => {
      if (!btn.classList.contains('is-active')) gsap.to(face, { y: TAB_REST, duration: 0.35, ease: BOUNCE, overwrite: true });
    });
    btn.addEventListener('mousedown', () => {
      if (!btn.classList.contains('is-active')) gsap.to(face, { y: 0, duration: 0.12, ease: 'power2.in', overwrite: true });
    });
    btn.addEventListener('mouseup', () => {
      if (!btn.classList.contains('is-active')) gsap.to(face, { y: TAB_REST, duration: 0.4, ease: BOUNCE, overwrite: true });
    });

    btn.addEventListener('click', () => {
      buttons.forEach(b => {
        b.classList.remove('is-active');
        if (b !== btn) gsap.to(b.querySelector('.product-tabs__btn-face'), { y: TAB_REST, duration: 0.3, ease: BOUNCE, overwrite: true });
      });
      document.querySelectorAll('.product-tabs__panel').forEach(p => p.classList.remove('is-active'));

      btn.classList.add('is-active');
      gsap.to(face, { y: 0, duration: 0.3, ease: BOUNCE, overwrite: true });
      document.querySelector(`.product-tabs__panel[data-panel="${btn.dataset.tab}"]`).classList.add('is-active');
    });
  });
}

function revealProductPage() {
  gsap.from('.product-hero', { y: 20, opacity: 0, duration: 0.6, ease: 'power3.out' });
  gsap.from('.product-tabs', {
    scrollTrigger: { trigger: '.product-tabs', start: 'top 90%' },
    y: 20, opacity: 0, duration: 0.6, ease: 'power3.out',
  });
  gsap.from('.related__title', {
    scrollTrigger: { trigger: '.related__title', start: 'top 90%' },
    y: 20, opacity: 0, duration: 0.6, ease: 'power3.out',
  });
}

async function initProductPage() {
  const id = getProductIdFromUrl();
  const products = await getProducts();
  const product = products.find(p => p.id === id) || products[0];

  renderProductHero(product);
  renderRelatedProducts(products, product.id);
  wireTabs();

  wireQtyButtons();
  revealMenuItems();
  revealProductPage();
  ScrollTrigger.refresh();
}

initProductPage();
