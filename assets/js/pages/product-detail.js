import { initPublicChrome, renderAlertBanner, renderEmptyState } from '../core/components.js';
import { formatChf, getQueryParam } from '../core/format.js';
import { buildProductCard, buildStockBadge } from '../core/product-card.js';
import { clearElement, el, safeUrl } from '../core/sanitize.js';
import { updatePageSeo } from '../core/seo.js';
import { CartService } from '../services/cart.service.js';
import { CatalogService } from '../services/catalog.service.js';

async function initProductDetailPage() {
  const idOrSlug = getQueryParam('id') || 'sample-extra-virgin-olive-oil-750ml';
  const feedbackEl = document.getElementById('pdp-feedback');
  const breadcrumbName = document.getElementById('pdp-breadcrumb-name');
  const mainImg = document.getElementById('pdp-main-image');
  const thumbsEl = document.getElementById('pdp-thumbnails');
  const categoryEl = document.getElementById('pdp-category');
  const stockBadgeHost = document.getElementById('pdp-stock-badge');
  const titleEl = document.getElementById('pdp-title');
  const skuEl = document.getElementById('pdp-sku');
  const priceEl = document.getElementById('pdp-price');
  const unitEl = document.getElementById('pdp-unit');
  const descEl = document.getElementById('pdp-description');
  const qtyInput = document.getElementById('pdp-quantity');
  const addForm = document.getElementById('pdp-add-form');
  const addBtn = document.getElementById('pdp-add-btn');
  const relatedGrid = document.getElementById('pdp-related-grid');

  let activeProduct = null;

  try {
    const [data] = await Promise.all([
      CatalogService.getProductDetail(idOrSlug),
      initPublicChrome('products'),
    ]);
    const product = data.product;
    activeProduct = product;

    updatePageSeo({
      title: `${product.name} — Ellsiax Technologies (Pvt) Ltd`,
      description: product.shortDescription || product.description || 'Food and grocery retail product in CHF.',
    });

    breadcrumbName.textContent = product.name;
    categoryEl.textContent = product.category || 'Grocery';
    clearElement(stockBadgeHost);
    stockBadgeHost.appendChild(buildStockBadge(product.stockStatus));

    titleEl.textContent = product.name;
    skuEl.textContent = `SKU: ${product.sku || '—'}`;
    priceEl.textContent = formatChf(product.priceChf);
    unitEl.textContent = product.unit ? `/ ${product.unit}` : '';
    descEl.textContent = product.description || product.shortDescription || '';

    const images = Array.isArray(product.images) && product.images.length > 0
      ? product.images
      : [{ url: product.imageUrl, alt: product.imageAlt || product.name }];

    const setMainImage = (imgObj) => {
      mainImg.src = safeUrl(imgObj.url, '/assets/img/product-fallback.svg');
      mainImg.alt = imgObj.alt || product.name;
    };
    mainImg.addEventListener('error', () => {
      mainImg.src = '/assets/img/product-fallback.svg';
    });
    setMainImage(images[0]);

    clearElement(thumbsEl);
    images.forEach((imgObj, idx) => {
      const thumbImg = el('img', {
        src: safeUrl(imgObj.url, '/assets/img/product-fallback.svg'),
        alt: imgObj.alt || `${product.name} thumbnail ${idx + 1}`,
        loading: 'lazy',
        decoding: 'async',
      });
      const btn = el(
        'button',
        {
          type: 'button',
          className: `ex-pdp-thumb-btn ${idx === 0 ? 'active' : ''}`,
          'aria-label': `View image ${idx + 1}`,
        },
        thumbImg
      );
      btn.addEventListener('click', () => {
        thumbsEl.querySelectorAll('.ex-pdp-thumb-btn').forEach((node) => node.classList.remove('active'));
        btn.classList.add('active');
        setMainImage(imgObj);
      });
      thumbsEl.appendChild(btn);
    });

    const isOutOfStock = String(product.stockStatus || '').toLowerCase() === 'out_of_stock';
    if (isOutOfStock) {
      addBtn.disabled = true;
      addBtn.textContent = 'Out of Stock';
      qtyInput.disabled = true;
    }

    clearElement(relatedGrid);
    const related = data.related || [];
    if (related.length === 0) {
      renderEmptyState(relatedGrid, 'No related products', 'Browse the full catalogue for more options.', '/pages/products.html', 'View Catalogue');
    } else {
      for (const rel of related) {
        relatedGrid.appendChild(
          el('div', { className: 'col-12 col-sm-6 col-lg-4' }, [
            buildProductCard(rel, {
              onAddToCart: async (prod, btn) => {
                btn.disabled = true;
                try {
                  await CartService.addItem(prod.id, 1, false);
                  renderAlertBanner(feedbackEl, 'success', `Added "${prod.name}" to your cart.`);
                } catch (err) {
                  renderAlertBanner(feedbackEl, 'danger', err.message || 'Could not add item.');
                } finally {
                  btn.disabled = false;
                }
              },
            }),
          ])
        );
      }
    }
  } catch (err) {
    renderAlertBanner(feedbackEl, 'danger', err.message || 'Unable to load product details.');
  }

  addForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!activeProduct) return;
    const qty = Math.max(1, Number(qtyInput.value || 1));
    addBtn.disabled = true;
    addBtn.textContent = 'Adding...';
    try {
      await CartService.addItem(activeProduct.id, qty, false);
      renderAlertBanner(feedbackEl, 'success', `Added ${qty} × "${activeProduct.name}" to your cart.`);
    } catch (err) {
      renderAlertBanner(feedbackEl, 'danger', err.message || 'Could not add item to cart.');
    } finally {
      addBtn.disabled = false;
      addBtn.textContent = 'Add to Cart';
    }
  });
}

initProductDetailPage();
