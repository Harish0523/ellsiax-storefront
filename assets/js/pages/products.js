import { initPublicChrome, renderAlertBanner, renderEmptyState } from '../core/components.js';
import { getQueryParam } from '../core/format.js';
import { buildProductCard } from '../core/product-card.js';
import { clearElement, el } from '../core/sanitize.js';
import { CartService } from '../services/cart.service.js';
import { CatalogService } from '../services/catalog.service.js';

const state = {
  search: '',
  category: '',
  in_stock: false,
  sort: 'newest',
  page: 1,
  per_page: 6,
};

function syncStateFromUrl() {
  state.search = getQueryParam('search');
  state.category = getQueryParam('category');
  state.in_stock = getQueryParam('in_stock') === '1';
  state.sort = getQueryParam('sort') || 'newest';
  state.page = Math.max(1, Number(getQueryParam('page') || 1));
}

function updateUrlFromState() {
  const qs = new URLSearchParams();
  if (state.search) qs.set('search', state.search);
  if (state.category) qs.set('category', state.category);
  if (state.in_stock) qs.set('in_stock', '1');
  if (state.sort && state.sort !== 'newest') qs.set('sort', state.sort);
  if (state.page > 1) qs.set('page', String(state.page));
  const query = qs.toString();
  const nextUrl = `${window.location.pathname}${query ? `?${query}` : ''}${window.location.hash}`;
  window.history.replaceState({}, '', nextUrl);
}

function renderCategoryControls(categories, selectEl, stripEl, onSelectCategory) {
  clearElement(selectEl);
  selectEl.appendChild(el('option', { value: '', text: 'All Categories' }));

  clearElement(stripEl);
  stripEl.appendChild(
    el('button', {
      type: 'button',
      className: `btn btn-sm ${!state.category ? 'btn-ex-primary' : 'btn-ex-outline'}`,
      text: 'All Categories',
      onClick: () => onSelectCategory(''),
    })
  );

  for (const cat of categories || []) {
    selectEl.appendChild(el('option', { value: cat.slug, text: cat.name }));
    stripEl.appendChild(
      el('button', {
        type: 'button',
        className: `btn btn-sm ${state.category === cat.slug ? 'btn-ex-primary' : 'btn-ex-outline'}`,
        text: cat.name,
        onClick: () => onSelectCategory(cat.slug),
      })
    );
  }
  selectEl.value = state.category;
}

function renderPagination(paginationEl, pagination, onPageChange) {
  clearElement(paginationEl);
  if (!pagination || pagination.totalPages <= 1) return;

  const { page, totalPages } = pagination;
  const makePageItem = (label, targetPage, disabled, active) => {
    const btn = el('button', {
      type: 'button',
      className: 'page-link',
      text: label,
      disabled,
    });
    if (!disabled && !active) {
      btn.addEventListener('click', () => onPageChange(targetPage));
    }
    return el('li', { className: `page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}` }, btn);
  };

  paginationEl.appendChild(makePageItem('Previous', page - 1, page <= 1, false));
  for (let i = 1; i <= totalPages; i += 1) {
    paginationEl.appendChild(makePageItem(String(i), i, false, i === page));
  }
  paginationEl.appendChild(makePageItem('Next', page + 1, page >= totalPages, false));
}

async function initProductsPage() {
  await initPublicChrome(window.location.hash === '#categories' ? 'categories' : 'products');
  syncStateFromUrl();

  const filterForm = document.getElementById('products-filter-form');
  const searchInput = document.getElementById('filter-search');
  const categorySelect = document.getElementById('filter-category');
  const sortSelect = document.getElementById('filter-sort');
  const inStockCheck = document.getElementById('filter-in-stock');
  const stripEl = document.getElementById('products-category-pills');
  const gridEl = document.getElementById('products-grid');
  const paginationEl = document.getElementById('products-pagination');
  const countEl = document.getElementById('products-result-count');
  const feedbackEl = document.getElementById('products-feedback');

  searchInput.value = state.search;
  sortSelect.value = state.sort;
  inStockCheck.checked = state.in_stock;

  let categoriesCache = [];

  async function loadProducts() {
    updateUrlFromState();
    clearElement(gridEl);
    countEl.textContent = 'Loading products...';

    try {
      const res = await CatalogService.getProducts(state);
      const items = res.items || [];
      const pagination = res.pagination || { page: 1, totalPages: 1, totalItems: items.length };

      countEl.textContent = `${pagination.totalItems} product${pagination.totalItems === 1 ? '' : 's'} found`;
      clearElement(gridEl);

      if (items.length === 0) {
        renderEmptyState(
          gridEl,
          'No matching products',
          'Try adjusting your search keywords, category, or stock filter.',
          '/pages/products.html',
          'Reset Filters'
        );
      } else {
        for (const product of items) {
          gridEl.appendChild(
            el('div', { className: 'col-12 col-sm-6 col-lg-4' }, [
              buildProductCard(product, {
                onAddToCart: async (prod, btn) => {
                  const prev = btn.textContent;
                  btn.disabled = true;
                  btn.textContent = 'Adding...';
                  try {
                    await CartService.addItem(prod.id, 1, false);
                    renderAlertBanner(feedbackEl, 'success', `Added "${prod.name}" to your cart.`);
                  } catch (err) {
                    renderAlertBanner(feedbackEl, 'danger', err.message || 'Failed to add to cart.');
                  } finally {
                    btn.disabled = false;
                    btn.textContent = prev;
                  }
                },
              }),
            ])
          );
        }
      }

      renderPagination(paginationEl, pagination, (nextPage) => {
        state.page = nextPage;
        loadProducts();
      });
    } catch (err) {
      countEl.textContent = 'Unable to load catalogue';
      renderAlertBanner(feedbackEl, 'danger', err.message || 'Unable to load products.');
    }
  }

  const handleCategorySelect = (slug) => {
    state.category = slug;
    state.page = 1;
    renderCategoryControls(categoriesCache, categorySelect, stripEl, handleCategorySelect);
    loadProducts();
  };

  try {
    const catRes = await CatalogService.getCategories();
    categoriesCache = catRes.items || [];
    renderCategoryControls(categoriesCache, categorySelect, stripEl, handleCategorySelect);
  } catch {
    // Non-blocking
  }

  filterForm.addEventListener('submit', (event) => {
    event.preventDefault();
    state.search = searchInput.value.trim();
    state.category = categorySelect.value;
    state.sort = sortSelect.value;
    state.in_stock = inStockCheck.checked;
    state.page = 1;
    renderCategoryControls(categoriesCache, categorySelect, stripEl, handleCategorySelect);
    loadProducts();
  });

  sortSelect.addEventListener('change', () => {
    state.sort = sortSelect.value;
    state.page = 1;
    loadProducts();
  });

  inStockCheck.addEventListener('change', () => {
    state.in_stock = inStockCheck.checked;
    state.page = 1;
    loadProducts();
  });

  await loadProducts();
}

initProductsPage();
