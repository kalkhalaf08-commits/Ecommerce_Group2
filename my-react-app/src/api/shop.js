import { customerLaravel } from './http.js'

// Customer endpoints: exactly the ones in the mobile Postman collection (no admin calls here).

export const register = (name, phone, password, email) =>
  customerLaravel('/api/v1/auth/register', { method: 'POST', body: { name, phone, password, email }, token: null })

import { deviceToken } from '../lib/device.js'

// الباك يسجّل الدخول برقم الهاتف (09xxxxxxxx) مع fcm_token
export const login = (phone, password) =>
  customerLaravel('/api/v1/auth/login', { method: 'POST', body: { phone, password, fcm_token: deviceToken() }, token: null })

export const me = () => customerLaravel('/api/v1/auth/me')

export const logout = () => customerLaravel('/api/v1/auth/logout', { method: 'POST' })

// Public catalogue (no token).
export const listProducts = ({ page = 1, perPage = 12, search = '' } = {}) =>
  customerLaravel('/api/v1/products', { query: { page, per_page: perPage, search }, token: null })

export const getProduct = (id) => customerLaravel(`/api/v1/products/${id}`, { token: null })

/** Laravel -> gRPC CheckQuantity -> Spring */
export const checkAvailability = (id, quantity = 1) =>
  customerLaravel(`/api/v1/products/${id}/availability`, { query: { quantity }, token: null })

/** Place an order: items = [{ product_id, quantity }]. Answers 202 Accepted. */
export const placeOrder = (items) => customerLaravel('/api/v1/orders', { method: 'POST', body: { items } })

export const listMyOrders = ({ page = 1, perPage = 10, status } = {}) =>
  customerLaravel('/api/v1/orders', { query: { page, per_page: perPage, status } })

export const getMyOrder = (id) => customerLaravel(`/api/v1/orders/${id}`)

export const listNotifications = ({ page = 1, perPage = 15 } = {}) =>
  customerLaravel('/api/v1/notifications', { query: { page, per_page: perPage } })
