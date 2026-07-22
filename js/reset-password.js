/* ═══════════════════════════════════════════════════════
   LAYERED — reset-password.js
   Reads the token/email pair from the emailed reset link
   and submits a new password via POST /api/reset-password.
═══════════════════════════════════════════════════════ */

function showResetError(message) {
  const el = document.getElementById('resetError');
  if (!el) return;
  el.textContent = message;
  el.classList.toggle('is-visible', Boolean(message));
}

function initResetPasswordPage() {
  const params = new URLSearchParams(window.location.search);
  const token = params.get('token');
  const email = params.get('email');

  if (!token || !email) {
    document.getElementById('resetForm').style.display = 'none';
    document.getElementById('resetInvalidLink').style.display = 'block';
    return;
  }

  document.getElementById('resetForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    showResetError('');

    const password = document.getElementById('resetPassword').value;
    const confirm = document.getElementById('resetPasswordConfirm').value;
    const submitBtn = document.getElementById('resetSubmitBtn');

    if (password !== confirm) {
      showResetError('Passwords do not match.');
      return;
    }

    submitBtn.disabled = true;
    try {
      await apiFetch('/reset-password', {
        method: 'POST',
        body: JSON.stringify({
          email,
          token,
          password,
          password_confirmation: confirm,
        }),
      });

      document.getElementById('resetTitle').textContent = 'Password Reset';
      document.getElementById('resetForm').style.display = 'none';

      if (getUser()) {
        document.getElementById('resetSubtitle').textContent = 'Your password has been updated.';
      } else {
        document.getElementById('resetSubtitle').textContent = 'Your password has been updated — sign in with it below.';
        openAuthModal();
      }
    } catch (error) {
      showResetError(firstApiError(error));
      submitBtn.disabled = false;
    }
  });
}

initResetPasswordPage();
