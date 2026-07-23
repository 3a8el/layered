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
  document.getElementById('amountDueNow').textContent = amountDueNow.toLocaleString();
  document.getElementById('orderTotalAmount').textContent = order.total.toLocaleString();

  const message = `Hi! Here's my payment receipt for order ${order.number}.`;
  document.getElementById('whatsappLink').href = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(message)}`;

  initCopyInstapayButton();
}

const CHECK_ICON = '<svg width="16" height="16" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4.167 10.833 8.056 14.583 15.833 5.417" stroke="currentColor" stroke-width="1.667" stroke-linecap="round" stroke-linejoin="round" /></svg>';

function initCopyInstapayButton() {
  const btn = document.getElementById('copyInstapayBtn');
  if (!btn) return;

  const originalIcon = btn.innerHTML;
  let resetTimer = null;

  btn.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText('layered@instapay');
    } catch {
      return;
    }

    clearTimeout(resetTimer);
    btn.innerHTML = CHECK_ICON;
    btn.classList.add('is-copied');
    btn.setAttribute('aria-label', 'Copied!');

    resetTimer = setTimeout(() => {
      btn.innerHTML = originalIcon;
      btn.classList.remove('is-copied');
      btn.setAttribute('aria-label', 'Copy InstaPay handle');
    }, 1500);
  });
}

initConfirmationPage();
