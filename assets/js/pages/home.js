import { initPublicChrome, renderAlertBanner, renderEmptyState } from '../core/components.js';
import { buildProductCard } from '../core/product-card.js';
import { clearElement, el, safeUrl } from '../core/sanitize.js';
import { CartService } from '../services/cart.service.js';
import { CatalogService } from '../services/catalog.service.js';

function renderProductSkeletons(container, count = 3) {
  clearElement(container);
  for (let i = 0; i < count; i += 1) {
    container.appendChild(
      el('div', { className: 'col-12 col-sm-6 col-lg-4' }, [
        el('div', { className: 'ex-surface-card p-3' }, [
          el('div', { className: 'ex-skeleton mb-3', style: 'height: 180px;' }),
          el('div', { className: 'ex-skeleton mb-2', style: 'height: 18px; width: 70%;' }),
          el('div', { className: 'ex-skeleton mb-3', style: 'height: 14px; width: 90%;' }),
          el('div', { className: 'ex-skeleton', style: 'height: 34px; width: 100%;' }),
        ]),
      ])
    );
  }
}

function renderCategories(container, categories) {
  clearElement(container);
  if (!categories || categories.length === 0) {
    renderEmptyState(container, 'No categories available', 'Product categories will appear here once published.');
    return;
  }

  for (const cat of categories) {
    const href = `/pages/products.html?category=${encodeURIComponent(cat.slug || '')}`;
    const img = el('img', {
      src: safeUrl(cat.imageUrl, '/assets/img/product-fallback.svg'),
      alt: cat.imageAlt || `${cat.name} category`,
      loading: 'lazy',
      referrerpolicy: 'no-referrer',
    });
    img.addEventListener('error', () => {
      img.src = '/assets/img/product-fallback.svg';
    });

    container.appendChild(
      el('div', { className: 'col-12 col-sm-6 col-lg-3' }, [
        el('a', { href, className: 'ex-category-card d-block text-decoration-none' }, [
          img,
          el('div', { className: 'ex-category-card-body' }, [
            el('h3', { text: cat.name || 'Grocery Category' }),
            el('span', { className: 'ex-tabular', text: `${cat.productCount ?? 0} ${cat.productCount === 1 ? 'item' : 'items'}` }),
          ]),
        ]),
      ])
    );
  }
}

function renderPromoBanners(container, banners) {
  if (!container || !Array.isArray(banners) || banners.length === 0) return;
  clearElement(container);
  for (const [index, banner] of banners.slice(0, 2).entries()) {
    container.appendChild(
      el('div', { className: 'col-12 col-md-6' }, [
        el('div', { className: `ex-promo-card ${index === 1 ? 'ex-promo-card-gold' : ''} h-100 d-flex flex-column justify-content-between` }, [
          el('div', {}, [
            el('span', { className: 'ex-promo-icon', text: index === 1 ? 'B2B' : 'NEW' }),
            el('h2', { className: 'h4 fw-semibold mb-2 mt-3', text: banner.title }),
            el('p', { className: 'small text-secondary mb-4', text: banner.subtitle }),
          ]),
          el('div', {}, [
            el('a', {
              href: safeUrl(banner.ctaHref, '/pages/products.html'),
              className: 'btn btn-sm btn-ex-outline',
              text: banner.ctaLabel || 'Learn More',
            }),
          ]),
        ]),
      ])
    );
  }
}

function renderProductSection(container, products, feedbackHost) {
  clearElement(container);
  if (!products || products.length === 0) {
    renderEmptyState(container, 'No products available', 'Check back soon for updated storefront listings.');
    return;
  }

  const handleAddToCart = async (product, buttonNode) => {
    const originalText = buttonNode.textContent;
    buttonNode.disabled = true;
    buttonNode.textContent = 'Adding...';
    try {
      await CartService.addItem(product.id, 1, false);
      renderAlertBanner(feedbackHost, 'success', `Added "${product.name}" to your cart.`);
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to add product to cart.');
    } finally {
      buttonNode.disabled = false;
      buttonNode.textContent = originalText;
    }
  };

  for (const prod of products) {
    container.appendChild(
      el('div', { className: 'col-12 col-sm-6 col-lg-4' }, [
        buildProductCard(prod, { onAddToCart: handleAddToCart }),
      ])
    );
  }
}

async function initHomePage() {
  await initPublicChrome('home');

  const promoHost = document.getElementById('home-promo-banners');
  const featuredHost = document.getElementById('home-featured-grid');
  const categoriesHost = document.getElementById('home-categories-grid');
  const newArrivalsHost = document.getElementById('home-new-arrivals-grid');
  const popularHost = document.getElementById('home-popular-grid');
  const feedbackHost = document.getElementById('home-feedback');

  renderProductSkeletons(featuredHost, 3);
  renderProductSkeletons(newArrivalsHost, 3);
  renderProductSkeletons(popularHost, 3);

  try {
    const data = await CatalogService.getHomeData();
    renderPromoBanners(promoHost, data.banners);
    renderCategories(categoriesHost, data.categories);
    renderProductSection(featuredHost, data.featured, feedbackHost);
    renderProductSection(newArrivalsHost, data.newArrivals, feedbackHost);
    renderProductSection(popularHost, data.popular, feedbackHost);
  } catch (err) {
    renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to load storefront catalog.');
    renderEmptyState(featuredHost, 'Storefront unavailable', 'Please refresh the page or try again shortly.');
  }
}

initHomePage();
