export const LOW_STOCK_THRESHOLD = 10

export function money(value) {
  if (value === null || value === undefined || value === '') return '—'
  return `$${Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
}

export function dateTime(iso) {
  if (!iso) return '—'
  const date = new Date(iso)
  return Number.isNaN(date.getTime()) ? '—' : date.toLocaleString()
}

/** 'out' | 'low' | 'ok' | 'unknown' */
export function stockLevel(quantity) {
  if (quantity === null || quantity === undefined) return 'unknown'
  if (quantity <= 0) return 'out'
  if (quantity <= LOW_STOCK_THRESHOLD) return 'low'
  return 'ok'
}
