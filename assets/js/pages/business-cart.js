import { initBusinessChrome, renderAlertBanner, renderEmptyState } from '../core/components.js';
import { formatChf } from '../core/format.js';
import { clearElement, el, safeUrl } from '../core/sanitize.js';
import { CartService } from '../services/cart.service.js';

function renderBusinessCart(cart, hosts) {
  const { itemsHost, subtotalEl, shippingEl, totalEl, checkoutBtn, feedbackHost } = hosts;
  clearElement(itemsHost);

  const items = (cart && cart.items) || [];
  subtotalEl.textContent = formatChf(cart ? cart.subtotalChf : 0);
  shippingEl.textContent = formatChf(cart ? cart.shippingChf : 0);
  totalEl.textContent = formatChf(cart ? cart.totalChf : 0);

  if (items.length === 0) {
    checkoutBtn.classList.add('disabled');
    checkoutBtn.setAttribute('aria-disabled', 'true');
    renderEmptyState(
      itemsHost,
      'Business cart is empty',
      'Add items from Product Catalogue, Assigned Prices, or Wholesale Products.',
      '/business/catalogue.html',
      'Browse Catalogue'
    );
    return;
  }

  checkoutBtn.classList.remove('disabled');
  checkoutBtn.removeAttribute('aria-disabled');

  const wrap = el('div', { className: 'ex-surface-card overflow-hidden' });
  items.forEach((item, index) => {
    const qtyInput = el('input', {
      type: 'number',
      className: 'form-control form-control-sm ex-tabular',
      min: '1',
      max: '9999',
      value: String(item.quantity),
      style: 'width: 84px;',
    });

    const updateBtn = el('button', { type: 'button', className: 'btn btn-sm btn-ex-outline', text: 'Update' });
    const removeBtn = el('button', { type: 'button', className: 'btn btn-sm btn-outline-danger', text: 'Remove' });

    updateBtn.addEventListener('click', async () => {
      updateBtn.disabled = true;
      try {
        const updated = await CartService.updateItem(item.itemId, Math.max(1, Number(qtyInput.value || 1)), true);
        renderBusinessCart(updated, hosts);
        renderAlertBanner(feedbackHost, 'success', 'Quantity updated.');
      } catch (err) {
        renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to update cart.');
      } finally {
        updateBtn.disabled = false;
      }
    });

    removeBtn.addEventListener('click', async () => {
      removeBtn.disabled = true;
      try {
        const updated = await CartService.removeItem(item.itemId, true);
        renderBusinessCart(updated, hosts);
        renderAlertBanner(feedbackHost, 'success', `Removed "${item.name}".`);
      } catch (err) {
        renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to remove item.');
      } finally {
        removeBtn.disabled = false;
      }
    });

    const img = el('img', {
      src: safeUrl(item.imageUrl, '/assets/img/product-fallback.svg'),
      alt: item.imageAlt || item.name,
      className: 'rounded border',
      style: 'width: 72px; height: 56px; object-fit: cover;',
    });

    wrap.appendChild(
      el('div', { className: `p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 ${index > 0 ? 'border-top' : ''}` }, [
        el('div', { className: 'd-flex align-items-center gap-3' }, [
          img,
          el('div', {}, [
            el('h2', { className: 'h6 mb-1 fw-semibold', text: item.name }),
            el('div', { className: 'small text-secondary ex-tabular', text: `Unit: ${formatChf(item.unitPriceChf)}` }),
          ]),
        ]),
        el('div', { className: 'd-flex flex-wrap align-items-center gap-2' }, [
          qtyInput,
          updateBtn,
          el('span', { className: 'fw-semibold ex-tabular ms-md-2 me-md-2', text: formatChf(item.lineTotalChf) }),
          removeBtn,
        ]),
      ])
    );
  });

  itemsHost.appendChild(wrap);
}

async function initBusinessCartPage() {
  await initBusinessChrome('cart', 'Business Cart');

  const hosts = {
    itemsHost: document.getElementById('bcart-items-host'),
    subtotalEl: document.getElementById('bcart-subtotal'),
    shippingEl: document.getElementById('bcart-shipping'),
    totalEl: document.getElementById('bcart-total'),
    checkoutBtn: document.getElementById('bcart-checkout-btn'),
    feedbackHost: document.getElementById('bcart-feedback'),
  };

  try {
    const cart = await CartService.getCart(true);
    renderBusinessCart(cart, hosts);
  } catch (err) {
    renderAlertBanner(hosts.feedbackHost, 'danger', err.message || 'Unable to load business cart.');
  }
}

initBusinessCartPage();
