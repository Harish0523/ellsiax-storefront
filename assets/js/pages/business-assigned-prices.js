import { initBusinessChrome, renderAlertBanner } from '../core/components.js';
import { formatChf } from '../core/format.js';
import { buildStockBadge } from '../core/product-card.js';
import { clearElement, el } from '../core/sanitize.js';
import { BusinessService } from '../services/business.service.js';
import { CartService } from '../services/cart.service.js';

async function initAssignedPrices() {
  const feedbackHost = document.getElementById('ap-feedback');
  const tableHost = document.getElementById('assigned-prices-table');
  const emptyState = document.getElementById('assigned-prices-empty');
  const countEl = document.getElementById('assigned-prices-count');

  try {
    const session = await BusinessService.getAuthSession();
    if (!session.authenticated) {
      window.location.replace('/pages/business-login.html');
      return;
    }
  } catch (err) {
    tableHost.setAttribute('aria-busy', 'false');
    countEl.textContent = 'Prices unavailable';
    renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to verify your business session.');
    return;
  }

  await initBusinessChrome('assigned-prices', 'Assigned Prices');

  const tbody = document.getElementById('assigned-prices-body');

  try {
    const res = await BusinessService.getAssignedPrices();
    if (!res || !Array.isArray(res.items)) {
      throw new Error('The assigned prices response is invalid.');
    }

    const items = res.items;
    clearElement(tbody);
    countEl.textContent = `${items.length} ${items.length === 1 ? 'assigned price' : 'assigned prices'}`;
    tableHost.setAttribute('aria-busy', 'false');

    if (items.length === 0) {
      tableHost.hidden = true;
      emptyState.hidden = false;
      return;
    }

    tableHost.hidden = false;
    emptyState.hidden = true;

    for (const row of items) {
      const isOut = String(row.stockStatus || '').toLowerCase() === 'out_of_stock';
      const addBtn = el('button', {
        type: 'button',
        className: isOut ? 'btn btn-secondary btn-sm' : 'btn btn-ex-primary btn-sm ex-assigned-add-button',
        disabled: isOut,
        'aria-label': isOut ? `${row.name}: out of stock` : `Add minimum quantity of ${row.name} to cart`,
      }, [
        el('i', { className: isOut ? 'bi bi-x-circle me-1' : 'bi bi-bag-plus me-1', 'aria-hidden': 'true' }),
        isOut ? 'Out of stock' : 'Add minimum',
      ]);

      if (!isOut) {
        addBtn.addEventListener('click', async () => {
          addBtn.disabled = true;
          try {
            await CartService.addItem(row.productId, row.minOrderQty || 1, true);
            renderAlertBanner(feedbackHost, 'success', `Added ${row.minOrderQty || 1} × "${row.name}" to business cart.`);
          } catch (err) {
            renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to add item.');
          } finally {
            addBtn.disabled = false;
          }
        });
      }

      tbody.appendChild(
        el('tr', {}, [
          el('td', { className: 'ex-tabular small text-nowrap', text: row.sku }),
          el('td', { className: 'fw-semibold', text: row.name }),
          el('td', { className: 'small text-secondary', text: row.unit || '—' }),
          el('td', {}, buildStockBadge(row.stockStatus)),
          el('td', { className: 'text-end ex-tabular', text: String(row.minOrderQty ?? 1) }),
          el('td', { className: 'text-end ex-tabular fw-bold', text: formatChf(row.assignedPriceChf) }),
          el('td', { className: 'text-end' }, addBtn),
        ])
      );
    }
  } catch (err) {
    tableHost.setAttribute('aria-busy', 'false');
    countEl.textContent = 'Prices unavailable';
    renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to load assigned prices.');
  }
}

initAssignedPrices();
