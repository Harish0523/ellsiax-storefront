import { formatChf } from './format.js';
import { el, safeUrl } from './sanitize.js';

export function buildStockBadge(stockStatus) {
  const normalized = String(stockStatus || '').toLowerCase();
  if (normalized === 'out_of_stock') {
    return el('span', { className: 'ex-stock-label ex-stock-out', text: 'Out of Stock' });
  }
  if (normalized === 'low_stock') {
    return el('span', { className: 'ex-stock-label ex-stock-low', text: 'Low Stock' });
  }
  return el('span', { className: 'ex-stock-label ex-stock-in', text: 'In Stock' });
}

/**
 * Renders a modern Bootstrap 5 product card with clean unboxed metadata.
 */
export function buildProductCard(product, { onAddToCart, detailBaseUrl = '/pages/product-detail.html' } = {}) {
  const isOutOfStock = String(product.stockStatus || '').toLowerCase() === 'out_of_stock';
  const detailUrl = `${detailBaseUrl}?id=${encodeURIComponent(product.slug || product.id)}`;

  const img = el('img', {
    src: safeUrl(product.imageUrl, '/assets/img/product-fallback.svg'),
    alt: product.imageAlt || `${product.name || 'Provision'} photograph`,
    loading: 'lazy',
    referrerpolicy: 'no-referrer',
  });
  img.addEventListener('error', () => {
    img.src = '/assets/img/product-fallback.svg';
  });

  const addButton = el(
    'button',
    {
      type: 'button',
      className: isOutOfStock
        ? 'btn btn-secondary btn-sm flex-fill'
        : 'btn btn-ex-primary btn-sm flex-fill',
      disabled: isOutOfStock,
      text: isOutOfStock ? 'Out of Stock' : 'Add to Cart',
    }
  );

  if (!isOutOfStock && typeof onAddToCart === 'function') {
    addButton.addEventListener('click', () => onAddToCart(product, addButton));
  }

  return el('article', { className: 'card h-100 ex-surface-card ex-product-card' }, [
    el('a', { href: detailUrl, className: 'ex-product-thumb d-block', 'aria-label': `View details for ${product.name}` }, img),
    el('div', { className: 'card-body d-flex flex-column p-3 p-lg-4' }, [
      el('div', { className: 'd-flex align-items-center justify-content-between gap-2 small mb-2' }, [
        el('span', { className: 'text-secondary text-truncate', text: product.category || 'Grocery' }),
        buildStockBadge(product.stockStatus),
      ]),
      el('h3', { className: 'h6 fw-semibold mb-2' }, [
        el('a', { href: detailUrl, className: 'text-decoration-none text-dark', text: product.name || 'Curated Provision' }),
      ]),
      el('p', {
        className: 'small text-secondary mb-3 flex-grow-1',
        text: product.shortDescription || 'Quality-verified grocery provision priced in CHF.',
      }),
      el('div', { className: 'd-flex align-items-baseline justify-content-between gap-2 mb-3' }, [
        el('span', { className: 'ex-price-chf', text: formatChf(product.priceChf) }),
        product.unit ? el('span', { className: 'small text-muted ex-tabular', text: product.unit }) : null,
      ]),
      el('div', { className: 'd-grid mt-auto' }, [addButton]),
    ]),
  ]);
}
