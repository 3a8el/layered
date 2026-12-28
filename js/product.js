/* ═══════════════════════════════════════════════════════
   LAYERED — product.js
   Single product page: reads ?id= from the URL, renders
   the product hero + related products, wires the tabs.
   A flavor with a mini gets a size switch in the hero.
   Reuses getProducts()/createMenuItem()/wireQtyButtons()/
   revealMenuItems()/wireMenuItemLinks() from products.js.
═══════════════════════════════════════════════════════ */

function getProductIdFromUrl() {
  return new URLSearchParams(window.location.search).get('id');
}

/* ─── SIZE SWITCH (The Full Table / The Mini) ─────────── */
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

function renderProductHero(product, sizes) {
  // Both sizes share one page under the flavor's name.
  const flavorName = (sizes.full || product).name;
  document.title = `Layered — ${flavorName}`;
  document.getElementById('breadcrumbCurrent').textContent = flavorName;

  const days = product.daysInAdvance;
  const hero = document.getElementById('productHero');

  // Trays show two photos: the main image, then the first gallery photo as a
  // second thumbnail. Minis show their main image only, no thumbnail strip.
  const galleryImages = isMiniProduct(product)
    ? [product.image]
    : [product.image, ...(product.images || [])].slice(0, 2);
  const hasSwitch = Boolean(sizes.full && sizes.mini);

  hero.innerHTML = `
    <div class="product-hero__media">
      <div class="product-hero__img-wrap">
        <img src="${product.image}" alt="${product.name}" class="product-hero__img${galleryImages.length > 1 ? '' : ' product-hero__img--single'}" id="productHeroImg" />
        ${createStockBadge(product)}
      </div>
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
      <h1 class="product-hero__name">${flavorName}</h1>
      ${hasSwitch ? createSizeSwitch(product, sizes) : ''}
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
        ${hasSwitch ? '' : `
        <span class="tag">
          <img src="assets/icons/serving-icon.svg" alt="" class="tag__icon" />
          ${product.servings}
        </span>`}
      </div>

      <div class="product-hero__footer">
        <span class="product-hero__price">EGP ${product.price}</span>

        ${createQtyControl(product)}
      </div>
    </div>
  `;

  clearInterval(galleryTimer);
  if (galleryImages.length > 1) {
    initProductGallery(hero, galleryImages.length);
  }
}

/* The old photo shrinks away to nothing; only once it's gone does the src
   actually swap, so there's never a flash of the new image at the old
   (small) scale -- it then grows back in fresh from zero up to full size.
   Same sequence for a manual thumbnail click and for autoplay's automatic
   advance. No overshoot on either end -- scale settles at exactly 1
   instead of snapping past it. */
function switchGalleryImage(mainImg, newSrc) {
  if (mainImg.getAttribute('src') === newSrc) return;

  gsap.timeline({ defaults: { overwrite: true } })
    .to(mainImg, { scale: 0, duration: 0.22, ease: 'power2.in' })
    .call(() => { mainImg.src = newSrc; })
    .fromTo(mainImg, { scale: 0 }, { scale: 1, duration: 0.4, ease: 'power2.out' });
}

const GALLERY_AUTOPLAY_MS = 3500;
let galleryTimer = null; // shared, so switching size stops the old gallery

function initProductGallery(hero, count) {
  const mainImg = hero.querySelector('#productHeroImg');
  const thumbs = [...hero.querySelectorAll('.product-hero__thumb')];
  let index = 0;

  const goTo = (i) => {
    index = i;
    switchGalleryImage(mainImg, thumbs[index].dataset.src);
    thumbs.forEach(t => t.classList.remove('is-active'));
    thumbs[index].classList.add('is-active');
  };

  // Restarted on every manual click too, so autoplay doesn't immediately
  // yank the image away right after someone picks one on purpose.
  const restartAutoplay = () => {
    clearInterval(galleryTimer);
    galleryTimer = setInterval(() => goTo((index + 1) % count), GALLERY_AUTOPLAY_MS);
  };

  thumbs.forEach((thumb, i) => {
    thumb.addEventListener('click', () => {
      goTo(i);
      restartAutoplay();
    });
  });

  restartAutoplay();
}

/* Related cards stay in the size being looked at: trays next to a tray,
   minis next to a mini. */
function renderRelatedProducts(allProducts, product) {
  const grid = document.getElementById('relatedGrid');
  const related = allProducts
    .filter(p => p.id !== product.id && isMiniProduct(p) === isMiniProduct(product))
    .slice(0, 3);
  grid.innerHTML = '';
  related.forEach(item => grid.appendChild(createMenuItem(item)));
  document.querySelector('.related').hidden = related.length === 0;
  wireMenuItemLinks(grid);
}

/* Parts of the tabs' text that differ between the tray and the mini. */
function showSizeCopy(size) {
  document.querySelectorAll('[data-size-copy]').forEach(el => {
    el.hidden = el.dataset.sizeCopy !== size;
  });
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

/* Draws everything that depends on the size. Runs on load and again on
   every switch; the tabs keep whichever one is open. */
function showProduct(product, sizes, products) {
  const hero = document.getElementById('productHero');
  const grid = document.getElementById('relatedGrid');

  renderProductHero(product, sizes);
  renderRelatedProducts(products, product);
  showSizeCopy(isMiniProduct(product) ? 'mini' : 'full');
  wireQtyButtons(hero);
  wireQtyButtons(grid);

  hero.querySelectorAll('.size-switch__btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const next = sizes[btn.dataset.size];
      if (next === product) return;
      showProduct(next, sizes, products);
      // Keeps the chosen size on refresh, back and shared links.
      history.replaceState(null, '', `?id=${next.id}`);
      hero.querySelector(`.size-switch__btn[data-size="${btn.dataset.size}"]`).focus({ preventScroll: true });
      window.umami?.track('switch_size', { product: next.name, size: btn.dataset.size });
      ScrollTrigger.refresh();
    });
  });
}

async function initProductPage() {
  const id = getProductIdFromUrl();
  const products = await getProducts();
  const product = products.find(p => p.id === id) || menuProducts(products)[0];

  const sizes = isMiniProduct(product)
    ? { full: findTrayOf(product, products), mini: product }
    : { full: product, mini: findMiniOf(product, products) };

  showProduct(product, sizes, products);
  wireTabs();

  revealMenuItems();
  revealProductPage();
  ScrollTrigger.refresh();
}

initProductPage();
