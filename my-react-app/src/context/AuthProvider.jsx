import { useCallback, useEffect, useMemo, useState } from 'react'
import { login as apiLogin, logout as apiLogout, me } from '../api/auth.js'
import { onUnauthorized, tokenStore } from '../api/http.js'
import { AuthContext } from './auth-context.js'

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(() => Boolean(tokenStore.get()))

  // The admin's token was rejected (expired / revoked): drop the session, ProtectedRoute redirects to /login.
  useEffect(() => {
    onUnauthorized(() => {
      tokenStore.clear()
      setUser(null)
    })
  }, [])

  // Restore the session after a page reload.
  useEffect(() => {
    if (!tokenStore.get()) return undefined
    let cancelled = false

    me()
      .then(({ data }) => {
        if (cancelled) return
        // الإصلاح: الباك يرجع { user: {...} } من /auth/me، بينما كان الكود يقرأ data.role مباشرة
        // فيجدها undefined فيمسح التوكن ويرجعك إلى /login عند كل تحديث للصفحة.
        const account = data?.user ?? data
        if (account?.role === 'admin') setUser(account)
        else tokenStore.clear()
      })
      .catch((error) => {
        // نمسح التوكن فقط إذا رفضه الخادم فعلاً (401)، وليس عند انقطاع الشبكة أو خطأ 500 مؤقت.
        if (error?.status === 401) tokenStore.clear()
      })
      .finally(() => {
        if (!cancelled) setLoading(false)
      })

    return () => {
      cancelled = true
    }
  }, [])

  const login = useCallback(async (phone, password) => {
    const { data } = await apiLogin(phone, password)
    if (data.user.role !== 'admin') {
      throw new Error('This console is for administrators only. Customers use the mobile app.')
    }
    // الباك يرجع التوكن داخل access_token (وليس token)
    tokenStore.set(data.access_token.access_token)
    setUser(data.user)
  }, [])

  const logout = useCallback(async () => {
    try {
      await apiLogout()
    } catch {
      // the token is dropped locally either way
    }
    tokenStore.clear()
    setUser(null)
  }, [])

  const value = useMemo(() => ({ user, loading, login, logout }), [user, loading, login, logout])

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
