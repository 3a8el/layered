/* ═══════════════════════════════════════════════════════
   LAYERED — order-confirmation.js
   Reads the order checkout.js just stashed in localStorage
   and renders it, along with the 50% deposit payment info.
   If someone lands here without having just placed an order,
   there's nothing to show — send them home.
═══════════════════════════════════════════════════════ */

const WHATSAPP_NUMBER = '201041988383';

function initConfirmationPage() {
  const raw = localStorage.getItem('layered_last_order');
  if (!raw) {
    window.location.href = '/';
    return;
  }

  const order = JSON.parse(raw);
  const amountDueNow = Math.round(order.total * 0.5);

  document.getElementById('orderNumber').textContent = order.number;
  document.getElementById('amountDueNow').textContent = formatPrice(amountDueNow);
  document.getElementById('orderTotalAmount').textContent = formatPrice(order.total);

  const message = translate(`Hi! Here's my payment receipt for order ${order.number}.`);
  document.getElementById('whatsappLink').href = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(message)}`;
}

initConfirmationPage();
