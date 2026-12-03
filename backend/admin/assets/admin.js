document.addEventListener('DOMContentLoaded', () => {
  // Confirm destructive delete forms
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (event) => {
      const msg = el.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(msg)) {
        event.preventDefault();
      }
    });
  });

  // Prevent negative price entries on daily pricing table
  document.querySelectorAll('input[data-non-negative]').forEach((input) => {
    input.addEventListener('change', () => {
      const val = parseFloat(input.value);
      if (!Number.isNaN(val) && val < 0) {
        input.value = '0.00';
      }
    });
  });
});
