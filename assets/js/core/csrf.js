/**
 * CSRF Token Utility
 * Reads token from <meta name="csrf-token"> and attaches it to forms and state-changing requests.
 * Never persists tokens in localStorage or sessionStorage.
 */
let runtimeCsrfToken = '';

export function getCsrfToken() {
  if (runtimeCsrfToken) {
    return runtimeCsrfToken;
  }
  const meta = document.querySelector('meta[name="csrf-token"]');
  const value = meta ? String(meta.getAttribute('content') || '').trim() : '';
  runtimeCsrfToken = value;
  return runtimeCsrfToken;
}

export function setCsrfToken(token) {
  const clean = String(token || '').trim();
  if (!clean) return;
  runtimeCsrfToken = clean;
  let meta = document.querySelector('meta[name="csrf-token"]');
  if (!meta) {
    meta = document.createElement('meta');
    meta.setAttribute('name', 'csrf-token');
    document.head.appendChild(meta);
  }
  meta.setAttribute('content', clean);
}

export function injectCsrfIntoForm(formElement) {
  if (!formElement) return;
  const token = getCsrfToken();
  let input = formElement.querySelector('input[name="_token"]');
  if (!input) {
    input = document.createElement('input');
    input.type = 'hidden';
    input.name = '_token';
    formElement.appendChild(input);
  }
  input.value = token;
}
