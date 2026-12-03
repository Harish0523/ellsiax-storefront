import { API_CONFIG } from '../config/api.js';
import { apiRequest } from '../core/http.js';

export const CheckoutService = {
  submitGuestOrder(payload) {
    return apiRequest(API_CONFIG.ENDPOINTS.GUEST_CHECKOUT, {
      method: 'POST',
      body: payload,
    });
  },

  submitBusinessOrder(payload) {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_CHECKOUT, {
      method: 'POST',
      body: payload,
    });
  },

  getOrderConfirmation(orderRef) {
    return apiRequest(API_CONFIG.ENDPOINTS.ORDER_CONFIRMATION(orderRef));
  },
};
