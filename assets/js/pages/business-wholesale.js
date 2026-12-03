import { initBusinessChrome, renderAlertBanner, renderEmptyState } from '../core/components.js';
import { formatChf } from '../core/format.js';
import { buildStockBadge } from '../core/product-card.js';
import { clearElement, el, safeUrl } from '../core/sanitize.js';
import { BusinessService } from '../services/business.service.js';
import { CartService } from '../services/cart.service.js';

async function initWholesaleProducts() {
  await initBusinessChrome('wholesale', 'Wholesale Products');

  const grid = document.getElementById('wholesale-grid');
  const feedbackHost = document.getElementById('ws-feedback');

  try {
    const res = await BusinessService.getWholesaleProducts();
    const items = res.items || [];
    clearElement(grid);

    if (items.length === 0) {
      renderEmptyState(grid, 'No wholesale products available', 'Wholesale listings for your account will appear here once assigned.');
      return;
    }

    for (const item of items) {
      const isOut = String(item.stockStatus || '').toLowerCase() === 'out_of_stock';
      const img = el('img', {
        src: safeUrl(item.imageUrl, '/assets/img/product-fallback.svg'),
        alt: item.imageAlt || item.name,
        loading: 'lazy',
      });
      img.addEventListener('error', () => {
        img.src = '/assets/img/product-fallback.svg';
      });

      const addBtn = el('button', {
        type: 'button',
        className: isOut ? 'btn btn-secondary btn-sm w-100' : 'btn btn-ex-primary btn-sm w-100',
        disabled: isOut,
        text: isOut ? 'Out of Stock' : `Add ${item.minOrderCases || 1} Cases to Cart`,
      });

      if (!isOut) {
        addBtn.addEventListener('click', async () => {
          addBtn.disabled = true;
          try {
            await CartService.addItem(item.productId, item.minOrderCases || 1, true);
            renderAlertBanner(feedbackHost, 'success', `Added "${item.name}" to business cart.`);
          } catch (err) {
            renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to add wholesale item.');
          } finally {
            addBtn.disabled = false;
          }
        });
      }

      grid.appendChild(
        el('div', { className: 'col-12 col-sm-6 col-xl-4' }, [
          el('article', { className: 'card h-100 ex-surface-card border' }, [
            el('div', { className: 'ex-product-thumb' }, img),
            el('div', { className: 'card-body d-flex flex-column p-3' }, [
              el('div', { className: 'd-flex justify-content-between align-items-center mb-2' }, [
                el('span', { className: 'small text-secondary ex-tabular', text: item.sku }),
                buildStockBadge(item.stockStatus),
              ]),
              el('h2', { className: 'h6 fw-semibold mb-1', text: item.name }),
              el('p', { className: 'small text-secondary mb-2', text: `${item.packSize || ''} · Min ${item.minOrderCases || 1} cases` }),
              el('div', { className: 'ex-price-chf mb-3 mt-auto', text: `${formatChf(item.wholesalePriceChf)} / case` }),
              addBtn,
            ]),
          ]),
        ])
      );
    }
  } catch (err) {
    renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to load wholesale products.');
  }
}

initWholesaleProducts();
