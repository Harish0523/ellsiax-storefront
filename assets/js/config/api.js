/**
 * Centralized API Endpoint & Environment Configuration
 * Ellsiax Technologies (Pvt) Ltd — Frontend
 *
 * Production deployment:
 * 1. Set BASE_URL to your PHP 8+ API base path (e.g. '/api/v1' or full origin).
 * 2. Set USE_DEV_MOCKS to false and remove the /dev-mocks directory.
 */
export const API_CONFIG = Object.freeze({
  BASE_URL: '/api/v1',
  CONTENT_BASE_URL: '/content',
  /**
   * DEV ONLY: Set to false in production when connected to the PHP 8+ backend.
   */
  USE_DEV_MOCKS: false,
  WHATSAPP_URL: 'https://wa.me/41445804210',
  ENDPOINTS: Object.freeze({
    CSRF_TOKEN: '/csrf-token',

    // Public Storefront & Catalog
    HOME: '/home',
    CATEGORIES: '/categories',
    PRODUCTS: '/products',
    PRODUCT_DETAIL: (idOrSlug) => `/products/${encodeURIComponent(idOrSlug)}`,

    // Public Cart & Guest Checkout
    CART: '/cart',
    CART_ITEMS: '/cart/items',
    CART_ITEM: (itemId) => `/cart/items/${encodeURIComponent(itemId)}`,
    GUEST_CHECKOUT: '/checkout/guest',
    ORDER_CONFIRMATION: (orderRef) => `/orders/confirmation/${encodeURIComponent(orderRef)}`,

    // Enquiries & Contact
    BUSINESS_ENQUIRY: '/enquiries/business',
    CONTACT: '/contact',

    // Business Authentication
    BUSINESS_REGISTER: '/business/auth/register',
    BUSINESS_LOGIN: '/business/auth/login',
    BUSINESS_LOGOUT: '/business/auth/logout',
    BUSINESS_FORGOT_PASSWORD: '/business/auth/forgot-password',
    BUSINESS_RESET_PASSWORD: '/business/auth/reset-password',
    BUSINESS_AUTH_SESSION: '/business/auth/session',

    // Business Dashboard (Authenticated)
    BUSINESS_OVERVIEW: '/business/overview',
    BUSINESS_PROFILE: '/business/profile',
    BUSINESS_CATALOGUE: '/business/catalogue',
    BUSINESS_ASSIGNED_PRICES: '/business/assigned-prices',
    BUSINESS_WHOLESALE_PRODUCTS: '/business/wholesale-products',
    BUSINESS_CART: '/business/cart',
    BUSINESS_CART_ITEMS: '/business/cart/items',
    BUSINESS_CART_ITEM: (itemId) => `/business/cart/items/${encodeURIComponent(itemId)}`,
    BUSINESS_CHECKOUT: '/business/checkout',
    BUSINESS_ORDERS: '/business/orders',
    BUSINESS_ORDER_DETAIL: (orderId) => `/business/orders/${encodeURIComponent(orderId)}`,
    BUSINESS_PASSWORD: '/business/settings/password',
    BUSINESS_PREFERENCES: '/business/settings/preferences',
  }),
  CONTENT_FILES: Object.freeze({
    IMPORT_EXPORT: '/import-export.json',
  }),
});
