import { API_CONFIG } from '../config/api.js';
import { updateCartBadgeCount } from '../core/components.js';
import { apiRequest } from '../core/http.js';

export const CartService = {
  async getCart(isBusiness = false) {
    const endpoint = isBusiness ? API_CONFIG.ENDPOINTS.BUSINESS_CART : API_CONFIG.ENDPOINTS.CART;
    const cart = await apiRequest(endpoint);
    if (cart && typeof cart.itemCount === 'number') {
      updateCartBadgeCount(cart.itemCount);
    }
    return cart;
  },

  async addItem(productId, quantity = 1, isBusiness = false) {
    const endpoint = isBusiness ? API_CONFIG.ENDPOINTS.BUSINESS_CART_ITEMS : API_CONFIG.ENDPOINTS.CART_ITEMS;
    const cart = await apiRequest(endpoint, {
      method: 'POST',
      body: { productId, quantity },
    });
    if (cart && typeof cart.itemCount === 'number') {
      updateCartBadgeCount(cart.itemCount);
    }
    return cart;
  },

  async updateItem(itemId, quantity, isBusiness = false) {
    const endpoint = isBusiness
      ? API_CONFIG.ENDPOINTS.BUSINESS_CART_ITEM(itemId)
      : API_CONFIG.ENDPOINTS.CART_ITEM(itemId);
    const cart = await apiRequest(endpoint, {
      method: 'PATCH',
      body: { quantity },
    });
    if (cart && typeof cart.itemCount === 'number') {
      updateCartBadgeCount(cart.itemCount);
    }
    return cart;
  },

  async removeItem(itemId, isBusiness = false) {
    const endpoint = isBusiness
      ? API_CONFIG.ENDPOINTS.BUSINESS_CART_ITEM(itemId)
      : API_CONFIG.ENDPOINTS.CART_ITEM(itemId);
    const cart = await apiRequest(endpoint, {
      method: 'DELETE',
    });
    if (cart && typeof cart.itemCount === 'number') {
      updateCartBadgeCount(cart.itemCount);
    }
    return cart;
  },
};
