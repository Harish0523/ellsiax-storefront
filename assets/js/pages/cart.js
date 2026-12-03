import { initPublicChrome, renderAlertBanner, renderEmptyState } from '../core/components.js';
import { formatChf } from '../core/format.js';
import { clearElement, el, safeUrl } from '../core/sanitize.js';
import { CartService } from '../services/cart.service.js';

function renderCartView(cart, hosts, isBusiness = false) {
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
      'Your cart is currently empty',
      'Browse our food and grocery catalogue to add items to your order.',
      isBusiness ? '/business/catalogue.html' : '/pages/products.html',
      'Browse Products'
    );
    return;
  }

  checkoutBtn.classList.remove('disabled');
  checkoutBtn.removeAttribute('aria-disabled');

  const listWrap = el('div', { className: 'ex-surface-card overflow-hidden' });
  items.forEach((item, index) => {
    const qtyInput = el('input', {
      type: 'number',
      className: 'form-control form-control-sm ex-tabular',
      min: '1',
      max: '999',
      value: String(item.quantity),
      'aria-label': `Quantity for ${item.name}`,
      style: 'width: 78px;',
    });

    const updateBtn = el('button', {
      type: 'button',
      className: 'btn btn-sm btn-ex-outline',
      text: 'Update',
    });

    const removeBtn = el('button', {
      type: 'button',
      className: 'btn btn-sm btn-outline-danger',
      text: 'Remove',
    });

    updateBtn.addEventListener('click', async () => {
      const nextQty = Math.max(1, Number(qtyInput.value || 1));
      updateBtn.disabled = true;
      try {
        const updated = await CartService.updateItem(item.itemId, nextQty, isBusiness);
        renderCartView(updated, hosts, isBusiness);
        renderAlertBanner(feedbackHost, 'success', 'Cart quantity updated.');
      } catch (err) {
        renderAlertBanner(feedbackHost, 'danger', err.message || 'Could not update quantity.');
      } finally {
        updateBtn.disabled = false;
      }
    });

    removeBtn.addEventListener('click', async () => {
      removeBtn.disabled = true;
      try {
        const updated = await CartService.removeItem(item.itemId, isBusiness);
        renderCartView(updated, hosts, isBusiness);
        renderAlertBanner(feedbackHost, 'success', `Removed "${item.name}" from cart.`);
      } catch (err) {
        renderAlertBanner(feedbackHost, 'danger', err.message || 'Could not remove item.');
      } finally {
        removeBtn.disabled = false;
      }
    });

    const img = el('img', {
      src: safeUrl(item.imageUrl, '/assets/img/product-fallback.svg'),
      alt: item.imageAlt || item.name,
      className: 'rounded border',
      style: 'width: 76px; height: 60px; object-fit: cover;',
    });
    img.addEventListener('error', () => {
      img.src = '/assets/img/product-fallback.svg';
    });

    const row = el(
      'div',
      {
        className: `p-3 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 ${
          index > 0 ? 'border-top' : ''
        }`,
      },
      [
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
      ]
    );

    listWrap.appendChild(row);
  });

  itemsHost.appendChild(listWrap);
}

async function initCartPage() {
  await initPublicChrome('products');

  const hosts = {
    itemsHost: document.getElementById('cart-items-host'),
    subtotalEl: document.getElementById('cart-subtotal'),
    shippingEl: document.getElementById('cart-shipping'),
    totalEl: document.getElementById('cart-total'),
    checkoutBtn: document.getElementById('cart-checkout-btn'),
    feedbackHost: document.getElementById('cart-feedback'),
  };

  try {
    const cart = await CartService.getCart(false);
    renderCartView(cart, hosts, false);
  } catch (err) {
    renderAlertBanner(hosts.feedbackHost, 'danger', err.message || 'Unable to load shopping cart.');
  }
}

initCartPage();
