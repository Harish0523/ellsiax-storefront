import { initBusinessChrome, renderAlertBanner } from '../core/components.js';
import { injectCsrfIntoForm } from '../core/csrf.js';
import { formatChf } from '../core/format.js';
import { clearElement, el } from '../core/sanitize.js';
import { BusinessService } from '../services/business.service.js';
import { CartService } from '../services/cart.service.js';
import { CheckoutService } from '../services/checkout.service.js';

async function initBusinessCheckout() {
  await initBusinessChrome('checkout', 'Business Checkout');

  const form = document.getElementById('business-checkout-form');
  const feedbackHost = document.getElementById('bco-feedback');
  const summaryHost = document.getElementById('bco-summary-items');
  const subtotalEl = document.getElementById('bco-subtotal');
  const shippingEl = document.getElementById('bco-shipping');
  const totalEl = document.getElementById('bco-total');
  const submitBtn = document.getElementById('bco-submit-btn');

  injectCsrfIntoForm(form);

  try {
    const [cart, profile] = await Promise.all([
      CartService.getCart(true),
      BusinessService.getProfile().catch(() => null),
    ]);

    if (profile) {
      form.elements.deliveryAddress.value = profile.address || '';
      form.elements.city.value = profile.city || '';
      form.elements.postalCode.value = profile.postalCode || '';
    }

    clearElement(summaryHost);
    const items = (cart && cart.items) || [];
    subtotalEl.textContent = formatChf(cart ? cart.subtotalChf : 0);
    shippingEl.textContent = formatChf(cart ? cart.shippingChf : 0);
    totalEl.textContent = formatChf(cart ? cart.totalChf : 0);

    if (items.length === 0) {
      submitBtn.disabled = true;
      summaryHost.appendChild(el('p', { className: 'small text-secondary mb-0', text: 'Your business cart is empty.' }));
    } else {
      const list = el('ul', { className: 'list-unstyled mb-0 border-bottom pb-3' });
      for (const item of items) {
        list.appendChild(
          el('li', { className: 'd-flex justify-content-between gap-2 small mb-2' }, [
            el('span', { text: `${item.quantity} × ${item.name}` }),
            el('span', { className: 'ex-tabular', text: formatChf(item.lineTotalChf) }),
          ])
        );
      }
      summaryHost.appendChild(list);
    }
  } catch (err) {
    renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to initialize checkout.');
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    form.classList.add('was-validated');
    if (!form.checkValidity()) return;

    const fd = new FormData(form);
    submitBtn.disabled = true;
    submitBtn.textContent = 'Submitting...';
    try {
      const res = await CheckoutService.submitBusinessOrder({
        poNumber: String(fd.get('poNumber') || '').trim(),
        deliveryAddress: String(fd.get('deliveryAddress') || '').trim(),
        city: String(fd.get('city') || '').trim(),
        postalCode: String(fd.get('postalCode') || '').trim(),
        orderNotes: String(fd.get('orderNotes') || '').trim(),
        paymentMethod: String(fd.get('paymentMethod') || 'invoice_tbd'),
      });
      window.location.href = `/business/order-status.html?ref=${encodeURIComponent(res.orderRef || '')}`;
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Could not submit business order.');
      submitBtn.disabled = false;
      submitBtn.textContent = 'Submit Business Order';
    }
  });
}

initBusinessCheckout();
