import { API_CONFIG } from '../config/api.js';
import { apiRequest } from './http.js';
import { clearElement, el } from './sanitize.js';

let currentCartCount = 0;

async function fetchPartial(path) {
  const res = await fetch(path, { credentials: 'same-origin' });
  if (!res.ok) {
    throw new Error(`Failed to load partial: ${path}`);
  }
  return res.text();
}

function parseStaticPartial(htmlString) {
  const tpl = document.createElement('template');
  tpl.innerHTML = htmlString;
  return tpl.content;
}

export function updateCartBadgeCount(count) {
  currentCartCount = Number(count) || 0;
  document.querySelectorAll('[data-cart-count]').forEach((badge) => {
    badge.textContent = String(currentCartCount);
  });
}

export async function refreshPublicCartCount() {
  try {
    const cart = await apiRequest(API_CONFIG.ENDPOINTS.CART);
    updateCartBadgeCount(cart && typeof cart.itemCount === 'number' ? cart.itemCount : 0);
  } catch {
    updateCartBadgeCount(currentCartCount);
  }
}

export async function refreshBusinessCartCount() {
  try {
    const cart = await apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_CART);
    updateCartBadgeCount(cart && typeof cart.itemCount === 'number' ? cart.itemCount : 0);
  } catch {
    updateCartBadgeCount(0);
  }
}

function highlightActiveNav(container, activeKey) {
  if (!container || !activeKey) return;
  container.querySelectorAll('[data-nav-key]').forEach((link) => {
    if (link.dataset.navKey === activeKey) {
      link.classList.add('active');
      link.setAttribute('aria-current', 'page');
    }
  });
}

function bindHeaderSearch(headerHost) {
  const form = headerHost.querySelector('#exHeaderSearchForm');
  const input = headerHost.querySelector('#exHeaderSearchInput');
  if (!form || !input) return;

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const q = input.value.trim();
    const target = q
      ? `/pages/products.html?search=${encodeURIComponent(q)}`
      : '/pages/products.html';
    window.location.href = target;
  });
}

export async function initPublicChrome(activeNavKey = '') {
  const headerHost = document.getElementById('site-header');
  const footerHost = document.getElementById('site-footer');
  const whatsappHost = document.getElementById('site-whatsapp');

  const tasks = [];
  if (headerHost) {
    tasks.push(
      fetchPartial('/includes/header.html').then((html) => {
        clearElement(headerHost);
        headerHost.appendChild(parseStaticPartial(html));
        highlightActiveNav(headerHost, activeNavKey);
        bindHeaderSearch(headerHost);
      })
    );
  }
  if (footerHost) {
    tasks.push(
      fetchPartial('/includes/footer.html').then((html) => {
        clearElement(footerHost);
        footerHost.appendChild(parseStaticPartial(html));
      })
    );
  }
  if (whatsappHost) {
    tasks.push(
      fetchPartial('/includes/whatsapp-float.html').then((html) => {
        clearElement(whatsappHost);
        whatsappHost.appendChild(parseStaticPartial(html));
        const waLink = whatsappHost.querySelector('[data-whatsapp-link]');
        if (waLink) {
          waLink.setAttribute('href', API_CONFIG.WHATSAPP_URL);
        }
      })
    );
  }

  await Promise.all(tasks);
  await refreshPublicCartCount();
}

export async function initBusinessChrome(activeNavKey = '', pageHeading = 'Dashboard') {
  const sidebarHost = document.getElementById('business-sidebar');
  const mobileSidebarHost = document.getElementById('business-mobile-sidebar');
  const topbarHost = document.getElementById('business-topbar');

  const [sidebarHtml, topbarHtml] = await Promise.all([
    fetchPartial('/includes/business-sidebar.html'),
    fetchPartial('/includes/business-topbar.html'),
  ]);

  if (sidebarHost) {
    clearElement(sidebarHost);
    sidebarHost.appendChild(parseStaticPartial(sidebarHtml));
    highlightActiveNav(sidebarHost, activeNavKey);
  }
  if (mobileSidebarHost) {
    clearElement(mobileSidebarHost);
    mobileSidebarHost.appendChild(parseStaticPartial(sidebarHtml));
    highlightActiveNav(mobileSidebarHost, activeNavKey);
  }
  if (topbarHost) {
    clearElement(topbarHost);
    topbarHost.appendChild(parseStaticPartial(topbarHtml));
    const titleNode = topbarHost.querySelector('[data-dashboard-title]');
    if (titleNode) {
      titleNode.textContent = pageHeading;
    }
  }

  document.querySelectorAll('[data-business-logout]').forEach((btn) => {
    btn.addEventListener('click', async (event) => {
      event.preventDefault();
      btn.disabled = true;
      try {
        await apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_LOGOUT, { method: 'POST' });
      } catch {
        // Redirect to login even if session already expired
      }
      window.location.href = '/pages/business-login.html?loggedOut=1';
    });
  });

  await refreshBusinessCartCount();
}

export function renderAlertBanner(container, type, message) {
  if (!container) return;
  clearElement(container);
  if (!message) return;
  const alertType = type === 'success' ? 'alert-success' : type === 'warning' ? 'alert-warning' : 'alert-danger';
  container.appendChild(
    el('div', { className: `alert ${alertType} mb-3`, role: 'alert', text: message })
  );
}

export function renderEmptyState(container, title, subtitle, actionHref = '', actionLabel = '') {
  clearElement(container);
  const children = [
    el('span', { className: 'ex-empty-icon' }, [el('i', { className: 'bi bi-basket', 'aria-hidden': 'true' })]),
    el('h3', { className: 'h5 mb-2', text: title }),
    el('p', { className: 'text-secondary mb-3', text: subtitle }),
  ];
  if (actionHref && actionLabel) {
    children.push(
      el('a', { className: 'btn btn-ex-primary btn-sm px-3', href: actionHref, text: actionLabel })
    );
  }
  container.appendChild(
    el('div', { className: 'ex-surface-card p-5 text-center' }, children)
  );
}
