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

function renderProfileDetails(user, defaultAddress) {
  document.getElementById('detailName').textContent = user.name || '—';
  document.getElementById('detailPhone').textContent = user.phone || '—';
  document.getElementById('detailEmail').textContent = user.email || '—';
  document.getElementById('detailBirthday').textContent = formatBirthday(user.birthday);
  document.getElementById('detailAddress').textContent = defaultAddress
    ? `${defaultAddress.full_address}, ${defaultAddress.neighborhood}`
    : '—';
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

async function renderProfile() {
  const user = getUser();
  if (!user) return;
  renderProfileHeader(user);

  let addresses = [];
  try {
    addresses = await apiFetch('/addresses');
  } catch {
    // No saved addresses yet, or request failed — show '—' for the address field.
  }
  const defaultAddress = addresses.find(a => a.is_default) || addresses[0] || null;

  renderProfileDetails(user, defaultAddress);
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
        email: document.getElementById('editEmail').value.trim(),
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
  // No one's signed in — there's nothing to show here.
  if (!getUser()) {
    window.location.href = 'index.html';
    return;
  }

  renderProfile();
  renderOrders();
  wireEditModal();

  document.getElementById('profileSignOut').addEventListener('click', async () => {
    await signOut();
    window.location.href = 'index.html';
  });

  document.addEventListener('auth:updated', () => {
    // A revoked/expired token clears the user elsewhere — leave rather than
    // show a stale profile.
    if (!getUser()) {
      window.location.href = 'index.html';
      return;
    }
    renderProfile();
  });
}

initProfilePage();
