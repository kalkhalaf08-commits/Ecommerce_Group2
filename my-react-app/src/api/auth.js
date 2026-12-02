import { laravel } from './http.js'

import { deviceToken } from '../lib/device.js'

// الباك يسجّل الدخول برقم الهاتف (09xxxxxxxx) مع fcm_token
export const login = (phone, password) =>
  laravel('/api/v1/auth/login', { method: 'POST', body: { phone, password, fcm_token: deviceToken() }, token: null })

export const me = () => laravel('/api/v1/auth/me')

export const logout = () => laravel('/api/v1/auth/logout', { method: 'POST' })
