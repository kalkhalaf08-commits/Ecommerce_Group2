import { spring } from './http.js'

/** Spring Boot: [{ productId, quantity }] (quantity = units currently available). */
export const getStock = async () => (await spring('/api/stock')).data

/** Spring Boot: sets the available quantity (creates the stock row when missing). DEV/TEST endpoint. */
export const setStock = async (productId, quantity) =>
  (await spring(`/api/stock/${productId}`, { method: 'PUT', body: { quantity } })).data
