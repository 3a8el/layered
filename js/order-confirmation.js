/* ═══════════════════════════════════════════════════════
   LAYERED — order-confirmation.js
   Reads the order checkout.js just stashed in localStorage
   and renders it. If someone lands here without having just
   placed an order, there's nothing to show — send them home.
═══════════════════════════════════════════════════════ */

/* "YYYY-MM-DD" -> "DD/MM/YYYY (Today|Tomorrow)" */
function formatOrderDate(dateStr) {
  const [y, m, d] = dateStr.split('-').map(Number);
  const selected = new Date(y, m - 1, d);

  const today = new Date();
  today.setHours(0, 0, 0, 0);
  const tomorrow = new Date(today);
  tomorrow.setDate(today.getDate() + 1);

  const formatted = `${String(d).padStart(2, '0')}/${String(m).padStart(2, '0')}/${y}`;

  if (selected.getTime() === today.getTime()) return `${formatted} (Today)`;
  if (selected.getTime() === tomorrow.getTime()) return `${formatted} (Tomorrow)`;
  return formatted;
}

function initConfirmationPage() {
  const raw = localStorage.getItem('layered_last_order');
  if (!raw) {
    window.location.href = 'index.html';
    return;
  }

  const order = JSON.parse(raw);
  document.getElementById('orderNumber').textContent = order.number;
  document.getElementById('orderDate').textContent = formatOrderDate(order.date);
  document.getElementById('orderTime').textContent = order.time;
}

initConfirmationPage();
