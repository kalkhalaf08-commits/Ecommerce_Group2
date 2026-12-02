import { laravel } from './http.js'

export const listOrders = ({ page = 1, perPage = 15, status } = {}) =>
  laravel('/api/v1/admin/orders', { query: { page, per_page: perPage, status } })

export const getOrder = (id) => laravel(`/api/v1/orders/${id}`)

export const updateOrderStatus = (id, status) =>
  laravel(`/api/v1/admin/orders/${id}/status`, { method: 'PATCH', body: { status } })

/** Number of orders (optionally with one status), read from the pagination metadata. */
export async function countOrders(status) {
  const { meta } = await listOrders({ page: 1, perPage: 1, status })
  return meta?.total ?? 0
}
