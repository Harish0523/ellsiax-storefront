import { initBusinessChrome, renderAlertBanner } from '../core/components.js';
import { formatChf, formatDate } from '../core/format.js';
import { clearElement, el } from '../core/sanitize.js';
import { BusinessService } from '../services/business.service.js';

function renderStatusBanner(container, status, message) {
  clearElement(container);
  const normalized = String(status || '').toLowerCase();
  if (!['pending', 'rejected', 'suspended'].includes(normalized)) {
    return;
  }

  const label = normalized.charAt(0).toUpperCase() + normalized.slice(1);
  const fallbackMessages = {
    pending: 'Your business registration is pending verification. Assigned pricing will activate after approval.',
    rejected: 'Your business registration was rejected. Contact support for clarification.',
    suspended: 'Your business account is currently suspended. Ordering is temporarily disabled.',
  };

  container.appendChild(
    el('div', { className: `ex-status-banner ex-status-banner-${normalized}`, role: 'alert' }, [
      el('strong', { className: 'd-block mb-1', text: `Account Status: ${label}` }),
      el('p', { className: 'mb-0 small', text: message || fallbackMessages[normalized] }),
    ])
  );
}

function getAccountStatusTone(status) {
  const key = String(status || '').toLowerCase();
  return ['approved', 'pending', 'rejected', 'suspended'].includes(key) ? key : 'neutral';
}

function getOrderStatusTone(status) {
  const key = String(status || '').toLowerCase();
  if (['pending', 'delivered', 'cancelled'].includes(key)) return key;
  if (['confirmed', 'processing', 'dispatched'].includes(key)) return key;
  return 'neutral';
}

async function initBusinessOverview() {
  const overviewMain = document.getElementById('overview-main');
  const feedbackHost = document.getElementById('overview-feedback');

  try {
    const session = await BusinessService.getAuthSession();
    if (!session.authenticated) {
      window.location.replace('/pages/business-login.html');
      return;
    }
  } catch (err) {
    overviewMain.setAttribute('aria-busy', 'false');
    renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to verify your business session.');
    return;
  }

  await initBusinessChrome('overview', 'Overview');

  const bannerHost = document.getElementById('overview-status-banner');
  const nameEl = document.getElementById('overview-business-name');
  const statusEl = document.getElementById('metric-account-status');
  const skusEl = document.getElementById('metric-assigned-skus');
  const activeOrdersEl = document.getElementById('metric-active-orders');
  const ordersBody = document.getElementById('overview-orders-body');

  try {
    const data = await BusinessService.getOverview();
    overviewMain.setAttribute('aria-busy', 'false');
    nameEl.textContent = data.businessName || 'Business Account';
    const accountStatus = data.accountStatus || 'Unknown';
    statusEl.textContent = accountStatus;
    statusEl.className = `ex-overview-status ex-overview-status-${getAccountStatusTone(accountStatus)}`;
    skusEl.textContent = String(data.metrics?.assignedSkus ?? 0);
    activeOrdersEl.textContent = String(data.metrics?.activeOrders ?? 0);

    renderStatusBanner(bannerHost, data.accountStatus, data.statusMessage);

    clearElement(ordersBody);
    const orders = data.recentOrders || [];
    if (orders.length === 0) {
      ordersBody.appendChild(
        el('tr', {}, [
          el('td', { colspan: '6', className: 'p-0' }, [
            el('div', { className: 'ex-overview-empty' }, [
              el('i', { className: 'bi bi-receipt', 'aria-hidden': 'true' }),
              el('p', { text: 'No orders yet. Browse the catalogue to place your first order.' }),
              el('a', { href: '/business/catalogue.html', className: 'btn btn-ex-primary btn-sm', text: 'Browse Catalogue' }),
            ]),
          ]),
        ])
      );
      return;
    }

    for (const order of orders) {
      const orderRef = String(order.orderRef || '');
      const orderStatus = String(order.status || 'Unknown');
      ordersBody.appendChild(
        el('tr', {}, [
          el('td', { className: 'ex-tabular fw-semibold', text: orderRef || '—' }),
          el('td', { text: formatDate(order.placedAt) }),
          el('td', {}, [
            el('span', { className: `ex-order-status ex-order-status-${getOrderStatusTone(orderStatus)}`, text: orderStatus }),
          ]),
          el('td', { className: 'text-end ex-tabular', text: String(order.itemCount ?? 0) }),
          el('td', { className: 'text-end ex-tabular fw-semibold', text: formatChf(order.totalChf) }),
          el('td', { className: 'text-end' }, orderRef ? [
            el('a', {
              href: `/business/order-status.html?ref=${encodeURIComponent(order.orderRef)}`,
              className: 'btn btn-sm btn-ex-outline',
              text: 'View Status',
            }),
          ] : [el('span', { className: 'text-secondary', text: '—' })]),
        ])
      );
    }
  } catch (err) {
    overviewMain.setAttribute('aria-busy', 'false');
    renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to load dashboard overview.');
  }
}

initBusinessOverview();
