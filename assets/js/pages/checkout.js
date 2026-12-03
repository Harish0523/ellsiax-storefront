import { initPublicChrome, renderAlertBanner } from '../core/components.js';
import { injectCsrfIntoForm } from '../core/csrf.js';
import { formatChf } from '../core/format.js';
import { clearElement, el } from '../core/sanitize.js';
import { CartService } from '../services/cart.service.js';
import { CheckoutService } from '../services/checkout.service.js';

function renderOrderSummary(cart, summaryHost, subtotalEl, shippingEl, totalEl, submitBtn) {
  clearElement(summaryHost);
  const items = (cart && cart.items) || [];
  subtotalEl.textContent = formatChf(cart ? cart.subtotalChf : 0);
  shippingEl.textContent = formatChf(cart ? cart.shippingChf : 0);
  totalEl.textContent = formatChf(cart ? cart.totalChf : 0);

  if (items.length === 0) {
    submitBtn.disabled = true;
    summaryHost.appendChild(el('p', { className: 'small text-secondary mb-0', text: 'Your cart is empty.' }));
    return;
  }

  const list = el('ul', { className: 'list-unstyled mb-0 border-bottom pb-3' });
  for (const item of items) {
    list.appendChild(
      el('li', { className: 'd-flex justify-content-between gap-2 small mb-2' }, [
        el('span', { className: 'text-dark', text: `${item.quantity} × ${item.name}` }),
        el('span', { className: 'ex-tabular text-nowrap', text: formatChf(item.lineTotalChf) }),
      ])
    );
  }
  summaryHost.appendChild(list);
}

async function initGuestCheckout() {
  await initPublicChrome('products');

  const form = document.getElementById('guest-checkout-form');
  const feedbackHost = document.getElementById('checkout-feedback');
  const summaryHost = document.getElementById('co-summary-items');
  const subtotalEl = document.getElementById('co-subtotal');
  const shippingEl = document.getElementById('co-shipping');
  const totalEl = document.getElementById('co-total');
  const submitBtn = document.getElementById('co-submit-btn');

  injectCsrfIntoForm(form);

  try {
    const cart = await CartService.getCart(false);
    renderOrderSummary(cart, summaryHost, subtotalEl, shippingEl, totalEl, submitBtn);
  } catch (err) {
    renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to load order summary.');
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    form.classList.add('was-validated');
    if (!form.checkValidity()) {
      renderAlertBanner(feedbackHost, 'warning', 'Please complete all required delivery fields.');
      return;
    }

    const formData = new FormData(form);
    const payload = {
      fullName: String(formData.get('fullName') || '').trim(),
      email: String(formData.get('email') || '').trim(),
      phone: String(formData.get('phone') || '').trim(),
      country: String(formData.get('country') || '').trim(),
      postalCode: String(formData.get('postalCode') || '').trim(),
      city: String(formData.get('city') || '').trim(),
      address: String(formData.get('address') || '').trim(),
      orderNotes: String(formData.get('orderNotes') || '').trim(),
      paymentMethod: String(formData.get('paymentMethod') || 'card_tbd'),
    };

    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting Order...';
    try {
      const res = await CheckoutService.submitGuestOrder(payload);
      if (res.paymentRedirectUrl) {
        window.location.href = res.paymentRedirectUrl;
        return;
      }
      const refParam = encodeURIComponent(res.orderRef || '');
      if (res.paymentStatus === 'failed') {
        window.location.href = `/pages/payment-failure.html?ref=${refParam}`;
      } else {
        window.location.href = `/pages/order-confirmation.html?ref=${refParam}`;
      }
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Order submission failed. Please review your details.');
      submitBtn.disabled = false;
      submitBtn.textContent = 'Place Order';
    }
  });
}

initGuestCheckout();
