/* ═══════════════════════════════════════════════════════
   LAYERED — checkout.js
   Renders the order summary from the shared cart state,
   computes the earliest valid delivery date, and places
   the order through the API (POST /api/orders).
═══════════════════════════════════════════════════════ */

const SHIPPING_FEE = 50;
const NORTH_COAST_SHIPPING_FEE = 250;

// Mirrors OrderController::shippingFeeFor() on the backend, which is the
// actual authority on what gets charged -- this is just for showing the
// right number in the summary before the order is submitted.
function shippingFeeFor(neighborhood) {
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
      <span class="summary-item__price">EGP ${item.price}</span>
    `;
    list.appendChild(row);
  });

  const subtotal = getCartTotal();
  const shippingFee = shippingFeeFor(document.getElementById('neighborhood').value);
  const total = subtotal + shippingFee;

  document.getElementById('summarySubtotal').textContent = `${subtotal.toLocaleString()} EGP`;
  document.getElementById('summaryDelivery').textContent = `EGP ${shippingFee}`;
  document.getElementById('summaryTotal').textContent = `EGP ${total.toLocaleString()}`;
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

function setMinDeliveryDate() {
  const input = document.getElementById('deliveryDate');
  const iso = formatDateForInput(getMinDeliveryDate());
  input.min = iso;
  if (!input.value || input.value < iso) input.value = iso;
}


function showCheckoutError(message) {
  const el = document.getElementById('checkoutError');
  if (!el) return;
  el.textContent = message;
  el.classList.toggle('is-visible', Boolean(message));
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

  showCheckoutError('Please fill in the highlighted field.');
  return false;
}

/* Fills the name fields from the signed-in account — only when they're
   still empty, so it never clobbers something the person already typed
   (e.g. if they sign in mid-checkout via the modal). */
function prefillCheckoutName() {
  const user = getUser();
  if (!user) return;

  const firstNameInput = document.getElementById('checkoutFirstName');
  const lastNameInput  = document.getElementById('checkoutLastName');
  if (!firstNameInput.value) firstNameInput.value = user.first_name || '';
  if (!lastNameInput.value) lastNameInput.value = user.last_name || '';
}

/* ─── SAVED ADDRESSES ───────────────────────────────────── */
let savedAddresses = [];
let selectedAddressId = null; // null = "new address" mode

function addressFields() {
  return [
    document.getElementById('neighborhood'),
    document.getElementById('fullAddress'),
    document.getElementById('floorApartment'),
    document.getElementById('checkoutPhone'),
  ];
}

function renderSavedAddressList() {
  const list = document.getElementById('savedAddressList');
  list.innerHTML = '';
  if (!savedAddresses.length) return;

  const optionHtml = (value, checked, label, detail, badge) => `
    <input type="radio" name="savedAddress" value="${value}" ${checked ? 'checked' : ''} />
    <span class="address-option__radio"></span>
    <span class="address-option__body">
      <strong class="address-option__label">${label}</strong>
      ${detail ? `<span class="address-option__detail">${detail}</span>` : ''}
    </span>
    ${badge ? '<span class="address-option__default-badge">Default</span>' : ''}
  `;

  savedAddresses.forEach(address => {
    const option = document.createElement('label');
    option.className = 'address-option';
    option.innerHTML = optionHtml(
      address.id,
      selectedAddressId === address.id,
      address.label || 'Address',
      `${address.full_address}, ${address.neighborhood}`,
      address.is_default
    );
    list.appendChild(option);
  });

  const newOption = document.createElement('label');
  newOption.className = 'address-option';
  newOption.innerHTML = optionHtml('new', selectedAddressId === null, '+ Use a new address', '', false);
  list.appendChild(newOption);

  list.querySelectorAll('input[name="savedAddress"]').forEach(input => {
    input.addEventListener('change', () => {
      selectAddress(input.value === 'new' ? null : Number(input.value));
    });
  });
}

/* Selecting a saved address fills + locks the manual fields (so it's clear
   which address will actually be used); selecting "new" clears + unlocks
   them. Editing a saved address here would be ambiguous — does it update the
   saved copy or just this order? — so that's handled from the profile page
   instead, not inline at checkout. */
function selectAddress(addressId) {
  selectedAddressId = addressId;
  const saveRow = document.getElementById('saveAddress').closest('.form-checkbox');
  const labelInput = document.getElementById('addressLabel');

  if (addressId === null) {
    addressFields().forEach(field => { field.disabled = false; });
    document.getElementById('neighborhood').value = '';
    document.getElementById('fullAddress').value = '';
    document.getElementById('floorApartment').value = '';
    document.getElementById('checkoutPhone').value = '';
    saveRow.style.display = '';
    labelInput.style.display = document.getElementById('saveAddress').checked ? '' : 'none';
    renderOrderSummary();
    return;
  }

  const address = savedAddresses.find(a => a.id === addressId);
  if (!address) return;

  document.getElementById('neighborhood').value = address.neighborhood;
  document.getElementById('fullAddress').value = address.full_address;
  document.getElementById('floorApartment').value = address.floor_apartment || '';
  document.getElementById('checkoutPhone').value = address.phone;
  addressFields().forEach(field => { field.disabled = true; });
  saveRow.style.display = 'none';
  labelInput.style.display = 'none';
  renderOrderSummary();
}

/* Loads the account's saved addresses and auto-selects the default one —
   this is the actual "pre-fill" a signed-in returning customer sees. */
async function loadSavedAddresses() {
  if (!getUser()) return;

  try {
    savedAddresses = await apiFetch('/addresses');
  } catch {
    savedAddresses = [];
  }

  if (savedAddresses.length) {
    const defaultAddress = savedAddresses.find(a => a.is_default) || savedAddresses[0];
    selectAddress(defaultAddress.id);
  }
  renderSavedAddressList();
}

function wireCheckoutForm() {
  const form = document.getElementById('checkoutForm');
  const submitBtn = document.getElementById('checkoutSubmitBtn');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    showCheckoutError('');

    const user = getUser();
    if (!user) {
      showCheckoutError('Please sign in to place an order.');
      openAuthModal();
      return;
    }

    if (!validateCheckoutForm(form)) return;

    const firstName = document.getElementById('checkoutFirstName').value.trim();
    const lastName  = document.getElementById('checkoutLastName').value.trim();

    submitBtn.disabled = true;
    try {
      // Keep the account name in sync if it was edited here.
      if (firstName !== user.first_name || lastName !== user.last_name) {
        await updateUser({ first_name: firstName, last_name: lastName });
      }

      const payload = {
        items: getCartItems().map(item => ({ slug: item.id, quantity: item.qty })),
        email: document.getElementById('checkoutEmail').value.trim(),
        delivery_date: document.getElementById('deliveryDate').value,
        delivery_time_slot: document.getElementById('deliveryTime').value,
        payment_method: form.querySelector('input[name="payment"]:checked').value,
      };

      if (selectedAddressId !== null) {
        payload.address_id = selectedAddressId;
      } else {
        payload.neighborhood = document.getElementById('neighborhood').value;
        payload.full_address = document.getElementById('fullAddress').value.trim();
        payload.floor_apartment = document.getElementById('floorApartment').value.trim();
        payload.phone = document.getElementById('checkoutPhone').value.trim();
        payload.save_address = document.getElementById('saveAddress').checked;
        if (payload.save_address) {
          payload.label = document.getElementById('addressLabel').value.trim();
        }
      }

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
  setMinDeliveryDate();
  loadKitchenStatus().then(setMinDeliveryDate);
  prefillCheckoutName();
  loadSavedAddresses();
  wireCheckoutForm();

  document.getElementById('saveAddress').addEventListener('change', (e) => {
    document.getElementById('addressLabel').style.display = e.target.checked ? '' : 'none';
  });

  document.getElementById('neighborhood').addEventListener('change', renderOrderSummary);

  document.addEventListener('cart:updated', renderOrderSummary);
  document.addEventListener('auth:updated', () => {
    prefillCheckoutName();
    loadSavedAddresses();
  });
}

initCheckoutPage();
