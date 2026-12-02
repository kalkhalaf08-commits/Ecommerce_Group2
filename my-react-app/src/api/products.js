import { laravel } from './http.js'

/** Admin catalogue: includes inactive products. status: 'all' | 'active' | 'inactive' */
export const listAdminProducts = ({ page = 1, perPage = 15, search = '', status = 'all' } = {}) =>
  laravel('/api/v1/admin/products', {
    query: { page, per_page: perPage, search, status: status === 'all' ? undefined : status },
  })

/** Loads every page (100 per page) and returns a flat array of products. */
export async function fetchAllAdminProducts(maxPages = 10) {
  const all = []
  for (let page = 1; page <= maxPages; page += 1) {
    const { data, meta } = await listAdminProducts({ page, perPage: 100 })
    all.push(...data)
    if (!meta || page >= meta.last_page) break
  }
  return all
}

// الباك يحمي /api/v1/products بالتوكن (auth:api)، لذلك نرسل توكن الأدمن الحالي
export const listPublicProducts = ({ perPage = 100 } = {}) =>
  laravel('/api/v1/products', { query: { per_page: perPage } })

export const createProduct = (body) => laravel('/api/v1/admin/products', { method: 'POST', body })

export const updateProduct = (id, body) => laravel(`/api/v1/admin/products/${id}`, { method: 'PUT', body })

export const deleteProduct = (id) => laravel(`/api/v1/admin/products/${id}`, { method: 'DELETE' })

/** Laravel -> gRPC CheckQuantity -> Spring */
export const availability = (id, quantity = 1) =>
  laravel(`/api/v1/products/${id}/availability`, { query: { quantity } })
