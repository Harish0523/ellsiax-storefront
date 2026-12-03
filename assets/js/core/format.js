/**
 * Formatting helpers for CHF currency and dates.
 */
const chfFormatter = new Intl.NumberFormat('de-CH', {
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
});

export function formatChf(amount) {
  if (amount === null || amount === undefined || Number.isNaN(Number(amount))) {
    return 'CHF —';
  }
  return `CHF ${chfFormatter.format(Number(amount))}`;
}

export function formatDate(isoString) {
  if (!isoString) return '—';
  const date = new Date(isoString);
  if (Number.isNaN(date.getTime())) return String(isoString);
  return new Intl.DateTimeFormat('en-CH', {
    year: 'numeric',
    month: 'short',
    day: '2-digit',
  }).format(date);
}

export function getQueryParam(name) {
  const params = new URLSearchParams(window.location.search);
  return params.get(name) || '';
}
