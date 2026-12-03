import { API_CONFIG } from '../config/api.js';
import { apiRequest } from '../core/http.js';

export const BusinessService = {
  getAuthSession() {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_AUTH_SESSION);
  },

  getOverview() {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_OVERVIEW);
  },

  getProfile() {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_PROFILE);
  },

  updateProfile(payload) {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_PROFILE, {
      method: 'PUT',
      body: payload,
    });
  },

  getCatalogue(params = {}) {
    const q = new URLSearchParams();
    if (params.search) q.set('search', params.search);
    if (params.category) q.set('category', params.category);
    if (params.in_stock) q.set('in_stock', '1');
    if (params.sort) q.set('sort', params.sort);
    if (params.page) q.set('page', String(params.page));
    const qs = q.toString();
    return apiRequest(`${API_CONFIG.ENDPOINTS.BUSINESS_CATALOGUE}${qs ? `?${qs}` : ''}`);
  },

  getAssignedPrices(params = {}) {
    const q = new URLSearchParams();
    if (params.search) q.set('search', params.search);
    if (params.page) q.set('page', String(params.page));
    const qs = q.toString();
    return apiRequest(`${API_CONFIG.ENDPOINTS.BUSINESS_ASSIGNED_PRICES}${qs ? `?${qs}` : ''}`);
  },

  getWholesaleProducts(params = {}) {
    const q = new URLSearchParams();
    if (params.search) q.set('search', params.search);
    if (params.category) q.set('category', params.category);
    if (params.page) q.set('page', String(params.page));
    const qs = q.toString();
    return apiRequest(`${API_CONFIG.ENDPOINTS.BUSINESS_WHOLESALE_PRODUCTS}${qs ? `?${qs}` : ''}`);
  },

  getOrders(params = {}) {
    const q = new URLSearchParams();
    if (params.status) q.set('status', params.status);
    if (params.search) q.set('search', params.search);
    if (params.page) q.set('page', String(params.page));
    const qs = q.toString();
    return apiRequest(`${API_CONFIG.ENDPOINTS.BUSINESS_ORDERS}${qs ? `?${qs}` : ''}`);
  },

  getOrderDetail(orderId) {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_ORDER_DETAIL(orderId));
  },

  updatePassword(payload) {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_PASSWORD, {
      method: 'PUT',
      body: payload,
    });
  },

  updatePreferences(payload) {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_PREFERENCES, {
      method: 'PUT',
      body: payload,
    });
  },
};
