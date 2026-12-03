import { API_CONFIG } from '../config/api.js';
import { apiRequest } from '../core/http.js';

export const CatalogService = {
  getHomeData() {
    return apiRequest(API_CONFIG.ENDPOINTS.HOME);
  },

  getCategories() {
    return apiRequest(API_CONFIG.ENDPOINTS.CATEGORIES);
  },

  getProducts(params = {}) {
    const query = new URLSearchParams();
    if (params.search) query.set('search', params.search);
    if (params.category) query.set('category', params.category);
    if (params.in_stock) query.set('in_stock', '1');
    if (params.sort) query.set('sort', params.sort);
    if (params.page) query.set('page', String(params.page));
    if (params.per_page) query.set('per_page', String(params.per_page));
    const qs = query.toString();
    return apiRequest(`${API_CONFIG.ENDPOINTS.PRODUCTS}${qs ? `?${qs}` : ''}`);
  },

  getProductDetail(idOrSlug) {
    return apiRequest(API_CONFIG.ENDPOINTS.PRODUCT_DETAIL(idOrSlug));
  },
};
