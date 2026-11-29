/* ═══════════════════════════════════════════════════════
   LAYERED — profile.js
   Renders the signed-in user's details + order history, and
   wires the "Edit" details modal.
═══════════════════════════════════════════════════════ */

const STATUS_CLASS = {
  Delivered: 'profile__status--delivered',
  Preparing: 'profile__status--preparing',
  Cancelled: 'profile__status--cancelled',
};

/* "YYYY-MM-DD" -> "Month Dst, YYYY" (e.g. "June 1st, 1998") */
function formatBirthday(dateStr) {
  if (!dateStr) return '—';
  const [y, m, d] = dateStr.split('-').map(Number);
  const date = new Date(y, m - 1, d);
  const month = date.toLocaleDateString('en-US', { month: 'long' });
  const suffix = (d % 10 === 1 && d !== 11) ? 'st'
    : (d % 10 === 2 && d !== 12) ? 'nd'
    : (d % 10 === 3 && d !== 13) ? 'rd' : 'th';
  return `${month} ${d}${suffix}, ${y}`;
}

function formatOrderDate(dateStr) {
  const [y, m, d] = dateStr.split('-').map(Number);
  return `${String(d).padStart(2, '0')}/${String(m).padStart(2, '0')}/${y}`;
}

function renderProfileHeader(user) {
  document.getElementById('profileAvatar').innerHTML = AVATAR_SVG;
  document.getElementById('profileName').textContent = user.name;
  document.getElementById('profileBadge').textContent = user.badge;
}

function renderProfileDetails(user) {
  document.getElementById('detailName').textContent = user.name || '—';
  document.getElementById('detailPhone').textContent = user.phone || '—';
  document.getElementById('detailEmail').textContent = user.email || '—';
  document.getElementById('detailBirthday').textContent = formatBirthday(user.birthday);
}

async function renderOrders() {
  const table = document.getElementById('ordersTable');
  const empty = document.getElementById('ordersEmpty');
  let orders = [];

  try {
    orders = await apiFetch('/orders');
  } catch {
    // Not signed in / request failed — treat as no orders rather than breaking the page.
  }

  table.querySelectorAll('.profile__orders-row:not(.profile__orders-row--head)').forEach(row => row.remove());

  empty.classList.toggle('is-visible', orders.length === 0);
  table.classList.toggle('is-hidden', orders.length === 0);
  if (!orders.length) return;

  orders.forEach(order => {
    const row = document.createElement('div');
    row.className = 'profile__orders-row';
    const statusClass = STATUS_CLASS[order.status] || STATUS_CLASS.Preparing;
    row.innerHTML = `
      <span class="profile__orders-number">${order.number}</span>
      <span>${order.items.join(', ')}</span>
      <span>${formatOrderDate(order.date)}</span>
      <span>${order.total.toLocaleString()} EGP</span>
      <span class="profile__status ${statusClass}">${order.status}</span>
    `;
    table.appendChild(row);
  });
}

function renderProfile() {
  const user = getUser();
  if (!user) return;
  renderProfileHeader(user);
  renderProfileDetails(user);
}

/* ─── MY ADDRESSES ──────────────────────────────────────── */
let profileAddresses = [];
let editingAddressId = null;

function addressCardHtml(address) {
  return `
    <div class="profile__address-card" data-id="${address.id}">
      <div class="profile__address-body">
        <span class="profile__address-label">
          ${address.label || 'Address'}
          ${address.is_default ? '<span class="address-option__default-badge">Default</span>' : ''}
        </span>
        <span class="profile__address-detail">${address.full_address}, ${address.neighborhood}${address.floor_apartment ? ', ' + address.floor_apartment : ''}</span>
        <span class="profile__address-detail">${address.phone}</span>
      </div>
      <div class="profile__address-actions">
        ${address.is_default ? '' : '<button type="button" class="profile__address-action" data-action="default">Set Default</button>'}
        <button type="button" class="profile__address-action" data-action="edit">Edit</button>
        <button type="button" class="profile__address-action profile__address-action--danger" data-action="delete">Delete</button>
      </div>
    </div>
  `;
}

async function renderAddresses() {
  const list = document.getElementById('addressesList');
  const empty = document.getElementById('addressesEmpty');

  try {
    profileAddresses = await apiFetch('/addresses');
  } catch {
    profileAddresses = [];
  }

  empty.classList.toggle('is-visible', profileAddresses.length === 0);
  list.innerHTML = profileAddresses.map(addressCardHtml).join('');
}

function showAddressFormError(message) {
  const el = document.getElementById('addressFormError');
  if (!el) return;
  el.textContent = message;
  el.classList.toggle('is-visible', Boolean(message));
}

function openAddressModal(address = null) {
  editingAddressId = address ? address.id : null;
  document.getElementById('addressModalTitle').textContent = address ? 'Edit Address' : 'Add Address';
  document.getElementById('addressFormLabel').value = address?.label || '';
  document.getElementById('addressFormNeighborhood').value = address?.neighborhood || '';
  document.getElementById('addressFormFullAddress').value = address?.full_address || '';
  document.getElementById('addressFormFloorApartment').value = address?.floor_apartment || '';
  document.getElementById('addressFormPhone').value = address?.phone || '';
  document.getElementById('addressFormDefault').checked = address?.is_default || false;
  showAddressFormError('');
  document.getElementById('addressModal').classList.add('is-open');
}

function closeAddressModal() {
  document.getElementById('addressModal').classList.remove('is-open');
}

function wireAddressModal() {
  document.getElementById('addAddressBtn').addEventListener('click', () => openAddressModal());
  document.getElementById('addressModalBackdrop').addEventListener('click', closeAddressModal);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAddressModal();
  });

  document.getElementById('addressForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    showAddressFormError('');
    const submitBtn = document.getElementById('addressFormSubmitBtn');

    const payload = {
      label: document.getElementById('addressFormLabel').value.trim(),
      neighborhood: document.getElementById('addressFormNeighborhood').value,
      full_address: document.getElementById('addressFormFullAddress').value.trim(),
      floor_apartment: document.getElementById('addressFormFloorApartment').value.trim(),
      phone: document.getElementById('addressFormPhone').value.trim(),
      is_default: document.getElementById('addressFormDefault').checked,
    };

    submitBtn.disabled = true;
    try {
      if (editingAddressId) {
        await apiFetch(`/addresses/${editingAddressId}`, { method: 'PUT', body: JSON.stringify(payload) });
      } else {
        await apiFetch('/addresses', { method: 'POST', body: JSON.stringify(payload) });
      }
      closeAddressModal();
      await renderAddresses();
    } catch (error) {
      showAddressFormError(firstApiError(error));
    } finally {
      submitBtn.disabled = false;
    }
  });

  document.getElementById('addressesList').addEventListener('click', async (e) => {
    const btn = e.target.closest('button[data-action]');
    if (!btn) return;
    const card = btn.closest('.profile__address-card');
    const id = Number(card.dataset.id);
    const address = profileAddresses.find(a => a.id === id);
    if (!address) return;

    try {
      if (btn.dataset.action === 'edit') {
        openAddressModal(address);
        return;
      }
      if (btn.dataset.action === 'delete') {
        if (!confirm(`Delete "${address.label || 'this address'}"?`)) return;
        await apiFetch(`/addresses/${id}`, { method: 'DELETE' });
      } else if (btn.dataset.action === 'default') {
        await apiFetch(`/addresses/${id}`, { method: 'PUT', body: JSON.stringify({ is_default: true }) });
      }
      await renderAddresses();
    } catch (error) {
      alert(firstApiError(error));
    }
  });
}

/* ─── EDIT DETAILS MODAL ───────────────────────────────── */
function showEditError(message) {
  const el = document.getElementById('editError');
  if (!el) return;
  el.textContent = message;
  el.classList.toggle('is-visible', Boolean(message));
}

function openEditModal() {
  const user = getUser();
  if (!user) return;

  document.getElementById('editFirstName').value = user.first_name || '';
  document.getElementById('editLastName').value = user.last_name || '';
  document.getElementById('editPhone').value = user.phone || '';
  document.getElementById('editEmail').value = user.email || '';
  document.getElementById('editBirthday').value = user.birthday || '';
  showEditError('');

  document.getElementById('editModal').classList.add('is-open');
}

function closeEditModal() {
  document.getElementById('editModal').classList.remove('is-open');
}

function wireEditModal() {
  document.getElementById('profileEditBtn').addEventListener('click', openEditModal);
  document.getElementById('editModalBackdrop').addEventListener('click', closeEditModal);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeEditModal();
  });

  document.getElementById('editForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    showEditError('');
    const submitBtn = document.getElementById('editSubmitBtn');

    submitBtn.disabled = true;
    try {
      await updateUser({
        first_name: document.getElementById('editFirstName').value.trim(),
        last_name: document.getElementById('editLastName').value.trim(),
        phone: document.getElementById('editPhone').value.trim(),
        birthday: document.getElementById('editBirthday').value,
      });
      closeEditModal();
    } catch (error) {
      showEditError(firstApiError(error));
    } finally {
      submitBtn.disabled = false;
    }
  });
}

function initProfilePage() {
  // No one's signed in (or accounts are switched off), so there's nothing to show here.
  if (!CUSTOMER_ACCOUNTS_ENABLED || !getUser()) {
    window.location.href = '/';
    return;
  }

  renderProfile();
  renderOrders();
  renderAddresses();
  wireEditModal();
  wireAddressModal();

  const signOutBtn = document.getElementById('profileSignOut');
  const signOutFace = signOutBtn.querySelector('.product-tabs__btn-face');
  gsap.set(signOutFace, { y: -5 });
  attachPress(signOutBtn, signOutFace, -5);

  signOutBtn.addEventListener('click', async () => {
    await signOut();
    window.location.href = '/';
  });

  document.addEventListener('auth:updated', () => {
    // A revoked/expired token clears the user elsewhere — leave rather than
    // show a stale profile.
    if (!getUser()) {
      window.location.href = '/';
      return;
    }
    renderProfile();
  });
}

initProfilePage();
