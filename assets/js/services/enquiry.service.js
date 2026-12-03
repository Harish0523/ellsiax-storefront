import { API_CONFIG } from '../config/api.js';
import { apiRequest } from '../core/http.js';

export const EnquiryService = {
  submitBusinessEnquiry(payload) {
    return apiRequest(API_CONFIG.ENDPOINTS.BUSINESS_ENQUIRY, {
      method: 'POST',
      body: payload,
    });
  },

  submitContactForm(payload) {
    return apiRequest(API_CONFIG.ENDPOINTS.CONTACT, {
      method: 'POST',
      body: payload,
    });
  },
};
