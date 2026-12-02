import { useCallback, useEffect, useMemo, useState } from 'react'
import { login as apiLogin, logout as apiLogout, me, register as apiRegister } from '../api/shop.js'
import { customerTokenStore, onCustomerUnauthorized } from '../api/http.js'
import { CustomerAuthContext } from './customer-auth-context.js'

const ADMIN_MESSAGE = 'This is an administrator account. Use the admin console instead.'

export function CustomerAuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(() => Boolean(customerTokenStore.get()))

  // The customer's token was rejected (expired / revoked): drop the session.
  useEffect(() => {
    onCustomerUnauthorized(() => {
      customerTokenStore.clear()
      setUser(null)
    })
  }, [])

  // Restore the session after a page reload.
  useEffect(() => {
    if (!customerTokenStore.get()) return undefined
    let cancelled = false

    me()
      .then(({ data }) => {
        if (cancelled) return
        // الإصلاح: /auth/me يرجع { user: {...} } وليس المستخدم مباشرة.
        const account = data?.user ?? data
        if (account?.role === 'customer') setUser(account)
        else customerTokenStore.clear()
      })
      .catch((error) => {
        // نمسح التوكن فقط إذا رفضه الخادم فعلاً (401).
        if (error?.status === 401) customerTokenStore.clear()
      })
      .finally(() => {
        if (!cancelled) setLoading(false)
      })

    return () => {
      cancelled = true
    }
  }, [])

  const start = useCallback(({ user: account, token }) => {
    if (account.role !== 'customer') throw new Error(ADMIN_MESSAGE)
    customerTokenStore.set(token.access_token)
    setUser(account)
  }, [])

  const login = useCallback(async (phone, password) => {
    const { data } = await apiLogin(phone, password)
    // نفس شكل الباك: user + access_token (كائن يحوي access_token)
    return start({ user: data.user, token: data.access_token })
  }, [start])

  const register = useCallback(async (name, phone, password, email) => {
    await apiRegister(name, phone, password, email)
    // الباك يرجع رسالة نجاح فقط (بلا توكن)، فندخل بالحساب الجديد مباشرة.
    // إن كان التحقق مطلوباً ولم يُفعَّل الحساب، يرفض الباك الدخول برسالة واضحة.
    const { data } = await apiLogin(phone, password)
    return start({ user: data.user, token: data.access_token })
  }, [start])

  const logout = useCallback(async () => {
    try {
      await apiLogout()
    } catch {
      // the token is dropped locally either way
    }
    customerTokenStore.clear()
    setUser(null)
  }, [])

  const value = useMemo(() => ({ user, loading, login, register, logout }), [user, loading, login, register, logout])

  return <CustomerAuthContext.Provider value={value}>{children}</CustomerAuthContext.Provider>
}
