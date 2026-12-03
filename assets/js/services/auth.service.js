import { API_CONFIG } from '../config/api.js';
import { apiRequest } from '../core/http.js';

export const AuthService = {
  register(formData) {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_REGISTER, {
      method: 'POST',
      body: formData,
    });
  },

  login(payload) {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_LOGIN, {
      method: 'POST',
      body: payload,
    });
  },

  logout() {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_LOGOUT, {
      method: 'POST',
    });
  },

  forgotPassword(email) {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_FORGOT_PASSWORD, {
      method: 'POST',
      body: { email },
    });
  },

  resetPassword(payload) {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_RESET_PASSWORD, {
      method: 'POST',
      body: payload,
    });
  },
};
