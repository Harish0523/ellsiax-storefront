import { API_CONFIG } from '../config/api.js';
import { getCsrfToken, setCsrfToken } from './csrf.js';

let mockHandlerPromise = null;
let csrfRequestPromise = null;

async function getMockAdapter() {
  if (!API_CONFIG.USE_DEV_MOCKS) return null;
  if (!mockHandlerPromise) {
    mockHandlerPromise = import('/dev-mocks/mock-adapter.js')
      .then((mod) => mod.handleMockRequest)
      .catch(() => null);
  }
  return mockHandlerPromise;
}

async function ensureCsrfToken() {
  const existingToken = getCsrfToken();
  if (existingToken) return existingToken;

  if (!csrfRequestPromise) {
    csrfRequestPromise = apiRequest(API_CONFIG.ENDPOINTS.CSRF_TOKEN)
      .then((response) => {
        if (!response || !response.csrfToken) {
          throw new ApiError('Unable to initialize a secure session.', 500);
        }
        setCsrfToken(response.csrfToken);
        return response.csrfToken;
      })
      .finally(() => {
        csrfRequestPromise = null;
      });
  }

  return csrfRequestPromise;
}

export class ApiError extends Error {
  constructor(message, status = 500, fields = null) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.fields = fields;
  }
}

export async function apiRequest(endpoint, options = {}) {
  const method = (options.method || 'GET').toUpperCase();
  const isMutation = ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method);
  const url = `${API_CONFIG.BASE_URL}${endpoint}`;

  if (API_CONFIG.USE_DEV_MOCKS) {
    const mockHandler = await getMockAdapter();
    if (mockHandler) {
      const mockRes = await mockHandler(endpoint, { ...options, method });
      if (mockRes !== undefined) {
        if (mockRes.csrfToken) {
          setCsrfToken(mockRes.csrfToken);
        }
        if (mockRes.__error) {
          throw new ApiError(mockRes.message || 'Request failed.', mockRes.status || 400, mockRes.fields || null);
        }
        return mockRes;
      }
    }
  }

  const headers = new Headers(options.headers || {});
  headers.set('Accept', 'application/json');
  headers.set('X-Requested-With', 'XMLHttpRequest');

  if (isMutation) {
    const csrfToken = await ensureCsrfToken();
    headers.set('X-CSRF-Token', csrfToken);
  }

  let body = options.body;
  if (body && !(body instanceof FormData) && typeof body === 'object') {
    headers.set('Content-Type', 'application/json');
    body = JSON.stringify(body);
  }

  const response = await fetch(url, {
    method,
    headers,
    body,
    credentials: 'include',
  });

  const nextCsrf = response.headers.get('X-CSRF-Token');
  if (nextCsrf) {
    setCsrfToken(nextCsrf);
  }

  let data = null;
  const contentType = response.headers.get('content-type') || '';
  if (contentType.includes('application/json')) {
    data = await response.json().catch(() => null);
  }

  if (!response.ok) {
    const error = data && data.error;
    const msg = (data && data.message) || (error && error.message) || `Request failed with status ${response.status}.`;
    const fields = (data && (data.errors || data.fields)) || (error && error.fields) || null;
    throw new ApiError(msg, response.status, fields);
  }

  if (data && data.success === true && Object.prototype.hasOwnProperty.call(data, 'data')) {
    return data.data;
  }

  return data;
}

export async function fetchContentFile(relativePath) {
  const response = await fetch(`${API_CONFIG.CONTENT_BASE_URL}${relativePath}`, {
    headers: { Accept: 'application/json' },
  });
  if (!response.ok) {
    throw new ApiError('Unable to load page content.', response.status);
  }
  return response.json();
}
