import { initBusinessChrome, renderAlertBanner } from '../core/components.js';
import { formatChf, formatDate, getQueryParam } from '../core/format.js';
import { clearElement, el } from '../core/sanitize.js';
import { BusinessService } from '../services/business.service.js';

async function initOrderStatusPage() {
  await initBusinessChrome('order-status', 'Order Status');

  const form = document.getElementById('os-lookup-form');
  const input = document.getElementById('os-order-input');
  const detailHost = document.getElementById('os-detail-host');
  const feedbackHost = document.getElementById('os-feedback');

  const initialRef = getQueryParam('ref').trim();
  input.value = initialRef;

  async function loadOrder(orderRef) {
    clearElement(detailHost);
    clearElement(feedbackHost);
    try {
      const order = await BusinessService.getOrderDetail(orderRef);

      const timelineItems = (order.timeline || []).map((step) =>
        el('li', { className: 'list-group-item d-flex justify-content-between align-items-center' }, [
          el('span', { className: step.completedAt ? 'fw-semibold text-dark' : 'text-secondary', text: step.label }),
          el('span', {
            className: 'small ex-tabular text-secondary',
            text: step.completedAt ? formatDate(step.completedAt) : 'Pending',
          }),
        ])
      );

      const itemRows = (order.items || []).map((item) =>
        el('tr', {}, [
          el('td', { className: 'ex-tabular small', text: item.sku }),
          el('td', { text: item.name }),
          el('td', { className: 'text-end ex-tabular', text: String(item.quantity) }),
          el('td', { className: 'text-end ex-tabular', text: formatChf(item.unitPriceChf) }),
          el('td', { className: 'text-end ex-tabular fw-semibold', text: formatChf(item.lineTotalChf) }),
        ])
      );

      detailHost.appendChild(
        el('div', { className: 'row g-4' }, [
          el('div', { className: 'col-12 col-lg-5' }, [
            el('div', { className: 'ex-surface-card p-4' }, [
              el('div', { className: 'small text-secondary mb-1', text: 'Order Reference' }),
              el('h2', { className: 'h4 ex-tabular mb-2', text: order.orderRef }),
              el('p', { className: 'small mb-3', text: `Current Status: ${order.status}` }),
              el('ul', { className: 'list-group list-group-flush' }, timelineItems),
            ]),
          ]),
          el('div', { className: 'col-12 col-lg-7' }, [
            el('div', { className: 'ex-surface-card p-4' }, [
              el('h2', { className: 'h5 mb-3', text: 'Order Items' }),
              el('div', { className: 'table-responsive' }, [
                el('table', { className: 'table ex-dashboard-table mb-3' }, [
                  el('thead', {}, [
                    el('tr', {}, [
                      el('th', { text: 'SKU' }),
                      el('th', { text: 'Product' }),
                      el('th', { className: 'text-end', text: 'Qty' }),
                      el('th', { className: 'text-end', text: 'Unit (CHF)' }),
                      el('th', { className: 'text-end', text: 'Total (CHF)' }),
                    ]),
                  ]),
                  el('tbody', {}, itemRows),
                ]),
              ]),
              el('div', { className: 'd-flex justify-content-between fw-bold border-top pt-2' }, [
                el('span', { text: 'Order Total' }),
                el('span', { className: 'ex-tabular', text: formatChf(order.totalChf) }),
              ]),
            ]),
          ]),
        ])
      );
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to load order status.');
    }
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const ref = input.value.trim();
    if (ref) loadOrder(ref);
  });

  if (initialRef) {
    await loadOrder(initialRef);
  }
}

initOrderStatusPage();
