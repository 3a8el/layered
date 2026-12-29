/* ═══════════════════════════════════════════════════════
   LAYERED — checkout.js
   Renders the order summary from the shared cart state,
   computes the earliest valid delivery date, and places
   the order through the API (POST /api/orders).
═══════════════════════════════════════════════════════ */

const SHIPPING_FEE = 50;
const NORTH_COAST_SHIPPING_FEE = 250;

// Mirrors Order::shippingFeeFor() on the backend, which is the
// actual authority on what gets charged -- this is just for showing the
// right number in the summary before the order is submitted.
function shippingFeeFor(neighborhood) {
  if (hasFreeDelivery(neighborhood)) return 0;
  return neighborhood === 'North Coast' ? NORTH_COAST_SHIPPING_FEE : SHIPPING_FEE;
}

function renderOrderSummary() {
  const items = getCartItems();
  const list  = document.getElementById('summaryItems');

  document.getElementById('summaryCount').textContent = `${getCartCount()} Item${getCartCount() === 1 ? '' : 's'}`;

  list.innerHTML = '';
  items.forEach(item => {
    const row = document.createElement('div');
    row.className = 'summary-item';
    row.innerHTML = `
      <div class="summary-item__thumb">
        <img src="${item.image}" alt="${item.name}" />
        <span class="summary-item__qty">${item.qty}</span>
      </div>
      <h4 class="summary-item__name">${item.name}</h4>
      <span class="summary-item__price">${formatPrice(item.price * item.qty)}</span>
    `;
    list.appendChild(row);
  });

  const subtotal = getCartTotal();
  const neighborhood = document.getElementById('neighborhood').value;
  const shippingFee = shippingFeeFor(neighborhood);
  const isFree = shippingFee === 0;
  // Free in Alexandria, but not here: say why, since the cart promised it.
  const missedFree = !isFree && hasFreeDelivery();
  const total = subtotal + shippingFee;

  document.getElementById('summarySubtotal').textContent = formatPrice(subtotal);
  const feeText = isFree ? 'free, on mama' : formatPrice(shippingFee);
  document.getElementById('summaryDelivery').textContent = feeText;
  document.getElementById('summaryDelivery').classList.toggle('is-free', isFree);
  document.getElementById('shippingFeeLabel').textContent = isFree ? 'Delivery' : 'Shipping Fees';
  document.getElementById('shippingFeeDisplay').textContent = feeText;
  document.getElementById('summaryNote').textContent = isFree
    ? 'free delivery included'
    : missedFree
      ? 'Free delivery on minis is for Alexandria only'
      : 'Including shipping fees';
  // Same rounding as the confirmation page and email.
  document.getElementById('depositAmount').textContent = ` (${formatPrice(Math.round(total * 0.5))})`;
  document.getElementById('summaryTotal').textContent = formatPrice(total);
}

/* toISOString() converts to UTC, which shifts the date backward
   whenever the local timezone is ahead of UTC — format from local
   date components instead so the <input type="date"> gets the
   date the user actually sees on their clock. */
function formatDateForInput(date) {
  const y = date.getFullYear();
  const m = String(date.getMonth() + 1).padStart(2, '0');
  const d = String(date.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

function isDayFull(iso) {
  const full = fullDeliveryTimes[iso] || [];
  return Boolean(deliveryTimes) && deliveryTimes.every(time => full.includes(time));
}

/* Set once the customer picks a day, so a day chosen for them can still
   move when the full days load, but their own choice never does. */
let dateChosen = false;

function setMinDeliveryDate() {
  const input = document.getElementById('deliveryDate');
  const date = new Date(getMinDeliveryDate());
  for (let i = 0; i < 60 && isDayFull(formatDateForInput(date)); i++) date.setDate(date.getDate() + 1);

  const iso = formatDateForInput(date);
  input.min = iso;
  if (!dateChosen || !input.value || input.value < iso) input.value = iso;
  renderDeliveryTimes();
}

/* The time the customer picked, remembered when a day doesn't have it, so
   it comes back if they return to a day that does. */
let wantedTime = '';

/* Fills "Pick a time" for the chosen day. Full times stay in the list but
   can't be picked, so people see the time exists on other days. */
function renderDeliveryTimes() {
  const select = document.getElementById('deliveryTime');
  const note = document.getElementById('deliveryTimeNote');
  const day = document.getElementById('deliveryDate').value;
  if (!deliveryTimes) return;

  const full = fullDeliveryTimes[day] || [];
  const canKeep = deliveryTimes.includes(wantedTime) && !full.includes(wantedTime);

  select.length = 1; // keeps the "Pick a time" placeholder
  deliveryTimes.forEach(time => {
    const option = new Option(full.includes(time) ? `${time} (full)` : time, time);
    option.disabled = full.includes(time);
    select.add(option);
  });
  select.refreshOptions();
  select.value = canKeep ? wantedTime : '';

  let message = '';
  if (isDayFull(day)) message = "We're all booked that day. Please pick another date.";
  else if (wantedTime && !canKeep) message = `${wantedTime} isn't available that day. Please pick another time.`;
  note.textContent = message;
  note.hidden = !message;
}

function wireDeliveryDate() {
  document.getElementById('deliveryDate').addEventListener('change', () => {
    dateChosen = true;
    renderDeliveryTimes();
  });
  document.getElementById('deliveryTime').addEventListener('change', (e) => {
    wantedTime = e.target.value;
    document.getElementById('deliveryTimeNote').hidden = true;
  });
}


function showCheckoutError(message) {
  const el = document.getElementById('checkoutError');
  if (!el) return;
  el.textContent = message;
  el.classList.toggle('is-visible', Boolean(message));
}

/* "٠١٠" -> "010", for customers typing on an Arabic keyboard. */
function toLatinDigits(text) {
  return text.replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
}

/* Selects enhanced by custom-select.js (neighborhood, delivery time, ...)
   are display:none in the DOM -- the real, visible thing on screen is the
   .custom-select wrapper it inserted right after itself. Highlighting or
   scrolling to the hidden <select> itself would be invisible to the user,
   so this resolves whichever element is actually the one they need to see. */
function checkoutVisibleTarget(field) {
  if (field.tagName === 'SELECT' && field.dataset.enhanced === 'true') {
    return field.nextElementSibling?.querySelector('.custom-select__trigger') || field;
  }
  return field;
}

function clearCheckoutInvalidHighlights(form) {
  form.querySelectorAll('.checkout__field--invalid').forEach(el => {
    el.classList.remove('checkout__field--invalid');
  });
}

/* Runs before every submit attempt. Browser-native required-field
   validation can't be relied on here: custom-select.js hides the real
   <select> elements (display:none) so it can render its own on-brand
   dropdown, and hidden form controls are silently skipped by the
   browser's own "please fill this in" prompt -- so without this, an
   empty required select just fails to submit with zero feedback.
   Finds the first empty/invalid required field in reading order,
   scrolls to it, and highlights it in the brand's dark pink. */
function validateCheckoutForm(form) {
  const phone = document.getElementById('checkoutPhone');
  const digits = toLatinDigits(phone.value).replace(/\D/g, '').length;
  phone.setCustomValidity(phone.value && (digits < 10 || digits > 15) ? 'phone' : '');

  clearCheckoutInvalidHighlights(form);

  const requiredFields = Array.from(form.querySelectorAll('[required]')).filter(f => !f.disabled);
  const firstInvalid = requiredFields.find(f => !f.checkValidity());

  if (!firstInvalid) return true;

  const target = checkoutVisibleTarget(firstInvalid);
  target.classList.add('checkout__field--invalid');
  target.scrollIntoView({ behavior: 'smooth', block: 'center' });

  if (typeof firstInvalid.focus === 'function') {
    firstInvalid.focus({ preventScroll: true });
  }

  const clearOnInteraction = () => target.classList.remove('checkout__field--invalid');
  firstInvalid.addEventListener('input', clearOnInteraction, { once: true });
  firstInvalid.addEventListener('change', clearOnInteraction, { once: true });

  showCheckoutError(!firstInvalid.value
    ? 'Please fill in the highlighted field.'
    : firstInvalid.id === 'checkoutPhone'
      ? 'Please check your phone number. It should have at least 10 digits.'
      : 'Please check the highlighted field.');
  return false;
}

/* Guest checkout: there's no sign-in. The backend creates (or reuses, by
   email) the customer record from these details. See
   OrderController::customerFor. */
function wireCheckoutForm() {
  const form = document.getElementById('checkoutForm');
  const submitBtn = document.getElementById('checkoutSubmitBtn');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    showCheckoutError('');

    if (!validateCheckoutForm(form)) return;

    submitBtn.disabled = true;
    try {
      const payload = {
        items: getCartItems().map(item => ({ slug: item.id, quantity: item.qty })),
        first_name: document.getElementById('checkoutFirstName').value.trim(),
        last_name: document.getElementById('checkoutLastName').value.trim(),
        email: document.getElementById('checkoutEmail').value.trim(),
        neighborhood: document.getElementById('neighborhood').value,
        full_address: document.getElementById('fullAddress').value.trim(),
        floor_apartment: document.getElementById('floorApartment').value.trim(),
        phone: toLatinDigits(document.getElementById('checkoutPhone').value).trim(),
        delivery_date: document.getElementById('deliveryDate').value,
        delivery_time_slot: document.getElementById('deliveryTime').value,
        wants_updates: document.getElementById('wantsUpdates').checked,
        payment_method: form.querySelector('input[name="payment"]:checked').value,
        locale: LANG, // the language of the customer's emails
      };

      const order = await apiFetch('/orders', {
        method: 'POST',
        body: JSON.stringify(payload),
      });

      window.umami?.track('order_placed', { order: order.number, revenue: order.total, currency: 'EGP' });

      localStorage.setItem('layered_last_order', JSON.stringify(order));
      clearCart();
      window.location.href = 'order-confirmation';
    } catch (error) {
      showCheckoutError(firstApiError(error));
      submitBtn.disabled = false;
      // A time may have filled up while this page was open.
      loadKitchenStatus().then(setMinDeliveryDate);
    }
  });
}

function initCheckoutPage() {
  // Nothing to check out — send the user back rather than showing an empty summary.
  if (getCartCount() === 0) {
    window.location.href = '/';
    return;
  }

  renderOrderSummary();
  wireDeliveryDate();
  setMinDeliveryDate();
  loadKitchenStatus().then(setMinDeliveryDate);
  wireCheckoutForm();

  document.getElementById('neighborhood').addEventListener('change', renderOrderSummary);

  document.addEventListener('cart:updated', renderOrderSummary);
}

initCheckoutPage();
