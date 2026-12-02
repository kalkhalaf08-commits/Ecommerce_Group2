import { useEffect, useState } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import { ApiError } from '../api/http.js'
import { useCustomerAuth } from '../hooks/useCustomerAuth.js'

const DEV = import.meta.env.DEV

export default function CustomerLoginPage() {
  const { user, loading, login } = useCustomerAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const target = location.state?.from || '/shop'

  const [phone, setPhone] = useState(DEV ? '0985804221' : '')
  const [password, setPassword] = useState(DEV ? '12345678' : '')
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const [blockedFor, setBlockedFor] = useState(0)

  useEffect(() => {
    if (blockedFor <= 0) return undefined
    const timer = setTimeout(() => setBlockedFor((seconds) => seconds - 1), 1000)
    return () => clearTimeout(timer)
  }, [blockedFor])

  if (!loading && user) return <Navigate to={target} replace />

  async function onSubmit(event) {
    event.preventDefault()
    setBusy(true)
    setError(null)
    try {
      await login(phone.trim(), password)
      navigate(target, { replace: true })
    } catch (e) {
      setError(e)
      if (e instanceof ApiError && e.status === 429 && e.retryAfter) setBlockedFor(e.retryAfter)
    } finally {
      setBusy(false)
    }
  }

  return (
    <form className="card auth-card" onSubmit={onSubmit}>
      <h1>Sign in</h1>

      {error && (
        <div className="alert alert-error" role="alert">
          <div>
            <strong>{error.problem?.title || 'Sign-in failed'}</strong>
            <div>{error.message}</div>
            {blockedFor > 0 && <div className="small">Try again in {blockedFor}s.</div>}
          </div>
        </div>
      )}

      <label className="field">
        <span>Phone number</span>
        <input type="tel" value={phone} onChange={(e) => setPhone(e.target.value)} placeholder="09xxxxxxxx" required autoFocus />
      </label>
      <label className="field">
        <span>Password</span>
        <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} required />
      </label>

      <button className="btn btn-primary btn-block" disabled={busy || blockedFor > 0}>
        {busy ? 'Signing in…' : blockedFor > 0 ? `Blocked (${blockedFor}s)` : 'Sign in'}
      </button>

      <p className="muted small">
        No account? <Link to="/shop/register">Register</Link>
        {DEV && ' · Dev defaults: customer@shop.test / Customer@12345'}
      </p>
    </form>
  )
}
