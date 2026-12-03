import { initPublicChrome, renderAlertBanner } from '../core/components.js';
import { formatChf, formatDate, getQueryParam } from '../core/format.js';
import { clearElement, el } from '../core/sanitize.js';
import { CheckoutService } from '../services/checkout.service.js';

async function initOrderResultPage() {
  await initPublicChrome('products');

  const resultType = document.body.dataset.resultType || 'confirmation';
  const ref = getQueryParam('ref');
  const refEl = document.getElementById('res-order-ref');
  const feedbackHost = document.getElementById('res-feedback');
  const summaryHost = document.getElementById('res-summary-host');
  const resultIcon = document.getElementById('res-result-icon');
  const resultKicker = document.getElementById('res-result-kicker');
  const resultTitle = document.getElementById('res-result-title');
  const resultDescription = document.getElementById('res-result-description');

  if (!ref) {
    if (refEl) refEl.textContent = '—';
    if (resultIcon) resultIcon.className = 'bi bi-info-circle-fill text-secondary fs-2';
    if (resultKicker) {
      resultKicker.textContent = 'No reference supplied';
      resultKicker.className = 'text-secondary small fw-semibold mb-0';
    }
    if (resultTitle) {
      resultTitle.textContent = resultType === 'failure' ? 'Payment status unavailable' : 'Order reference needed';
    }
    if (resultDescription) {
      resultDescription.textContent =
        resultType === 'failure'
          ? 'Open the payment status link from your order email, or contact our support team for help with your payment.'
          : 'Open the confirmation link from your order email to view the receipt and current order status.';
    }
    clearElement(summaryHost);
    return;
  }

  if (refEl) refEl.textContent = ref;

  try {
    const order = await CheckoutService.getOrderConfirmation(ref);
    clearElement(summaryHost);

    const tableRows = (order.items || []).map((item) =>
      el('tr', {}, [
        el('td', { text: item.name }),
        el('td', { className: 'text-end ex-tabular', text: String(item.quantity) }),
        el('td', { className: 'text-end ex-tabular', text: formatChf(item.unitPriceChf) }),
        el('td', { className: 'text-end ex-tabular fw-semibold', text: formatChf(item.lineTotalChf) }),
      ])
    );

    summaryHost.appendChild(
      el('div', { className: 'border rounded p-3 bg-light' }, [
        el('div', { className: 'd-flex flex-wrap justify-content-between gap-2 small text-secondary mb-3' }, [
          el('span', { text: `Status: ${order.status || 'Confirmed'}` }),
          el('span', { text: `Placed: ${formatDate(order.createdAt)}` }),
        ]),
        el('div', { className: 'table-responsive' }, [
          el('table', { className: 'table table-sm mb-3 bg-white' }, [
            el('thead', {}, [
              el('tr', {}, [
                el('th', { text: 'Item' }),
                el('th', { className: 'text-end', text: 'Qty' }),
                el('th', { className: 'text-end', text: 'Unit' }),
                el('th', { className: 'text-end', text: 'Line Total' }),
              ]),
            ]),
            el('tbody', {}, tableRows),
          ]),
        ]),
        el('div', { className: 'd-flex justify-content-between small mb-1' }, [
          el('span', { className: 'text-secondary', text: 'Subtotal' }),
          el('span', { className: 'ex-tabular', text: formatChf(order.subtotalChf) }),
        ]),
        el('div', { className: 'd-flex justify-content-between small mb-2' }, [
          el('span', { className: 'text-secondary', text: 'Shipping' }),
          el('span', { className: 'ex-tabular', text: formatChf(order.shippingChf) }),
        ]),
        el('div', { className: 'd-flex justify-content-between fw-bold border-top pt-2' }, [
          el('span', { text: 'Total' }),
          el('span', { className: 'ex-tabular', text: formatChf(order.totalChf) }),
        ]),
      ])
    );
  } catch (err) {
    renderAlertBanner(feedbackHost, 'warning', err.message || 'Unable to retrieve full order summary.');
  }
}

initOrderResultPage();
