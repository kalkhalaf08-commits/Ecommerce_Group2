import { useEffect, useState } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import { ApiError } from '../api/http.js'
import { useAuth } from '../hooks/useAuth.js'

// Convenience for local testing only: never pre-filled in a production build.
const DEV = import.meta.env.DEV

export default function LoginPage() {
  const { user, loading, login } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()

  const [phone, setPhone] = useState(DEV ? '0985804229' : '')
  const [password, setPassword] = useState(DEV ? '12345678' : '')
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)
  const [blockedFor, setBlockedFor] = useState(0)

  // Countdown shown after the server blocks us for too many failed logins (HTTP 429).
  useEffect(() => {
    if (blockedFor <= 0) return undefined
    const timer = setTimeout(() => setBlockedFor((seconds) => seconds - 1), 1000)
    return () => clearTimeout(timer)
  }, [blockedFor])

  if (!loading && user) return <Navigate to={location.state?.from || '/'} replace />

  async function onSubmit(event) {
    event.preventDefault()
    setBusy(true)
    setError(null)
    try {
      await login(phone.trim(), password)
      navigate(location.state?.from || '/', { replace: true })
    } catch (e) {
      setError(e)
      if (e instanceof ApiError && e.status === 429 && e.retryAfter) setBlockedFor(e.retryAfter)
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="login-page">
      <form className="card login-card" onSubmit={onSubmit}>
        <div className="brand brand-lg">
          <span className="brand-mark">S</span>
          <div>
            <h1>Shop Admin</h1>
            <p className="muted">Sign in with an administrator account</p>
          </div>
        </div>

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

        {DEV && <p className="muted small">Dev defaults: 0985804229 / 12345678 (from the seeder).</p>}
        <p className="muted small">
          Customer? <Link to="/shop">Open the shop</Link>
        </p>
      </form>
    </div>
  )
}
