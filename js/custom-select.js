/* ═══════════════════════════════════════════════════════
   LAYERED — custom-select.js
   The closed box of a native <select> can be fully styled,
   but the open dropdown list can't — it's rendered by the
   OS/browser, same limitation as the date picker. This
   replaces the open list with an on-brand panel while
   leaving the original <select> in the DOM (hidden) as the
   real source of truth, so existing code that reads/writes
   its .value or .disabled keeps working with zero changes —
   both properties are intercepted here and mirrored to the
   custom UI automatically, however they're set.
═══════════════════════════════════════════════════════ */

function enhanceSelect(select) {
  if (select.dataset.enhanced) return;
  select.dataset.enhanced = 'true';

  const wrapper = document.createElement('div');
  wrapper.className = 'custom-select';

  const trigger = document.createElement('button');
  trigger.type = 'button';
  trigger.className = 'custom-select__trigger form-select';

  const valueLabel = document.createElement('span');
  valueLabel.className = 'custom-select__value';
  trigger.appendChild(valueLabel);

  const panel = document.createElement('div');
  panel.className = 'custom-select__panel';

  function syncDisplay() {
    const selectedOption = select.options[select.selectedIndex];
    valueLabel.textContent = selectedOption ? selectedOption.textContent : '';
    valueLabel.classList.toggle('is-placeholder', Boolean(selectedOption?.disabled) || !select.value);
    panel.querySelectorAll('.custom-select__option').forEach(btn => {
      btn.classList.toggle('is-selected', btn.dataset.value === select.value);
    });
  }

  function closePanel() { wrapper.classList.remove('is-open'); }
  function openPanel() {
    document.querySelectorAll('.custom-select.is-open').forEach(el => { if (el !== wrapper) el.classList.remove('is-open'); });
    wrapper.classList.add('is-open');
  }

  function renderOptions() {
    panel.innerHTML = '';
    Array.from(select.options).forEach(option => {
      if (!option.value) return; // the placeholder ("Neighborhood", "Pick a time") isn't a real choice
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'custom-select__option';
      btn.dataset.value = option.value;
      btn.textContent = option.textContent;
      btn.disabled = option.disabled; // e.g. a delivery time that's full
      btn.addEventListener('click', () => {
        select.value = option.value; // goes through the intercepted setter below, which syncs the display
        select.dispatchEvent(new Event('change', { bubbles: true }));
        closePanel();
      });
      panel.appendChild(btn);
    });
  }

  renderOptions();

  // For code that changes the <option>s after the page has loaded.
  select.refreshOptions = () => {
    renderOptions();
    syncDisplay();
  };

  trigger.addEventListener('click', (e) => {
    e.stopPropagation();
    if (select.disabled) return;
    wrapper.classList.contains('is-open') ? closePanel() : openPanel();
  });

  document.addEventListener('click', (e) => {
    if (!wrapper.contains(e.target)) closePanel();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closePanel();
  });

  // Intercept .value / .disabled so ANY code setting them (checkout.js
  // pre-filling from a saved address, etc.) keeps the custom UI in sync,
  // without that code needing to know the custom UI exists.
  const valueDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value');
  Object.defineProperty(select, 'value', {
    get() { return valueDescriptor.get.call(select); },
    set(v) {
      valueDescriptor.set.call(select, v);
      syncDisplay();
    },
    configurable: true,
  });

  const disabledDescriptor = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'disabled');
  Object.defineProperty(select, 'disabled', {
    get() { return disabledDescriptor.get.call(select); },
    set(v) {
      disabledDescriptor.set.call(select, v);
      trigger.disabled = v;
      if (v) closePanel();
    },
    configurable: true,
  });

  select.insertAdjacentElement('afterend', wrapper);
  wrapper.appendChild(trigger);
  wrapper.appendChild(panel);
  select.style.display = 'none';

  syncDisplay();
}

function enhanceAllSelects(root = document) {
  root.querySelectorAll('select.form-select').forEach(enhanceSelect);
}

enhanceAllSelects();
