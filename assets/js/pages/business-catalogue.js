import { initBusinessChrome, renderAlertBanner, renderEmptyState } from '../core/components.js';
import { buildProductCard } from '../core/product-card.js';
import { clearElement, el } from '../core/sanitize.js';
import { BusinessService } from '../services/business.service.js';
import { CartService } from '../services/cart.service.js';

async function initBusinessCatalogue() {
  await initBusinessChrome('catalogue', 'Product Catalogue');

  const form = document.getElementById('cat-filter-form');
  const searchInput = document.getElementById('cat-search');
  const inStockCheck = document.getElementById('cat-in-stock');
  const grid = document.getElementById('business-catalogue-grid');
  const feedbackHost = document.getElementById('cat-feedback');

  async function loadCatalogue() {
    clearElement(grid);
    try {
      const res = await BusinessService.getCatalogue({
        search: searchInput.value.trim(),
        in_stock: inStockCheck.checked,
      });
      const items = res.items || [];
      if (items.length === 0) {
        renderEmptyState(grid, 'No products available', 'No catalogue items matched your current filter.');
        return;
      }

      for (const product of items) {
        grid.appendChild(
          el('div', { className: 'col-12 col-sm-6 col-xl-4' }, [
            buildProductCard(product, {
              onAddToCart: async (prod, btn) => {
                const prev = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Adding...';
                try {
                  await CartService.addItem(prod.id, 1, true);
                  renderAlertBanner(feedbackHost, 'success', `Added "${prod.name}" to business cart.`);
                } catch (err) {
                  renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to add item.');
                } finally {
                  btn.disabled = false;
                  btn.textContent = prev;
                }
              },
            }),
          ])
        );
      }
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to load business catalogue.');
    }
  }

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    loadCatalogue();
  });

  await loadCatalogue();
}

initBusinessCatalogue();
