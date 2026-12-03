import { initBusinessChrome, renderAlertBanner } from '../core/components.js';
import { formatChf, formatDate } from '../core/format.js';
import { clearElement, el } from '../core/sanitize.js';
import { BusinessService } from '../services/business.service.js';

async function initBusinessOrders() {
  await initBusinessChrome('orders', 'Orders');

  const form = document.getElementById('orders-filter-form');
  const searchInput = document.getElementById('orders-search');
  const statusSelect = document.getElementById('orders-status');
  const tbody = document.getElementById('orders-table-body');
  const feedbackHost = document.getElementById('orders-feedback');

  async function loadOrders() {
    clearElement(tbody);
    try {
      const res = await BusinessService.getOrders({
        search: searchInput.value.trim(),
        status: statusSelect.value,
      });
      const items = res.items || [];
      if (items.length === 0) {
        tbody.appendChild(
          el('tr', {}, [
            el('td', { colspan: '6', className: 'text-center text-secondary py-4', text: 'No orders matched your filter.' }),
          ])
        );
        return;
      }

      for (const order of items) {
        tbody.appendChild(
          el('tr', {}, [
            el('td', { className: 'ex-tabular fw-semibold', text: order.orderRef }),
            el('td', { text: formatDate(order.placedAt) }),
            el('td', { text: order.status }),
            el('td', { className: 'text-end ex-tabular', text: String(order.itemCount) }),
            el('td', { className: 'text-end ex-tabular fw-semibold', text: formatChf(order.totalChf) }),
            el('td', { className: 'text-end' }, [
              el('a', {
                href: `/business/order-status.html?ref=${encodeURIComponent(order.orderRef)}`,
                className: 'btn btn-sm btn-ex-outline',
                text: 'Track Status',
              }),
            ]),
          ])
        );
      }
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to load orders.');
    }
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    loadOrders();
  });

  await loadOrders();
}

initBusinessOrders();
