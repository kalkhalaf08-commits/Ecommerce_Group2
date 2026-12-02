import { useState } from 'react'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import { useCustomerAuth } from '../hooks/useCustomerAuth.js'

/** Label wraps only the caption + input, so the accessible name stays "Password" (hint and errors sit outside). */
function Field({ label, hint, errors, ...input }) {
  return (
    <div className="field-group">
      <label className="field">
        <span>{label}</span>
        <input {...input} />
      </label>
      {hint && <small className="muted">{hint}</small>}
      {errors && <small className="field-error">{errors.join(' ')}</small>}
    </div>
  )
}

export default function CustomerRegisterPage() {
  const { user, loading, register } = useCustomerAuth()
  const navigate = useNavigate()
  const location = useLocation()
  const target = location.state?.from || '/shop'

  const [form, setForm] = useState({ name: '', phone: '', password: '', email: '' })
  const [error, setError] = useState(null)
  const [busy, setBusy] = useState(false)

  if (!loading && user) return <Navigate to={target} replace />

  const set = (field) => (event) => setForm((current) => ({ ...current, [field]: event.target.value }))

  async function onSubmit(event) {
    event.preventDefault()
    setBusy(true)
    setError(null)
    try {
      await register(form.name.trim(), form.phone.trim(), form.password, form.email.trim())
      navigate(target, { replace: true })
    } catch (e) {
      setError(e)
    } finally {
      setBusy(false)
    }
  }

  const fieldErrors = error?.fieldErrors ?? {}

  return (
    <form className="card auth-card" onSubmit={onSubmit}>
      <h1>Create account</h1>

      {error && !Object.keys(fieldErrors).length && (
        <div className="alert alert-error" role="alert">
          <div>{error.message}</div>
        </div>
      )}

      <Field label="Name" value={form.name} onChange={set('name')} errors={fieldErrors.name} required autoFocus />
      <Field label="Phone number" type="tel" value={form.phone} onChange={set('phone')} errors={fieldErrors.phone} required />
      <Field label="Email" type="email" value={form.email} onChange={set('email')} errors={fieldErrors.email} required />
      <Field
        label="Password"
        type="password"
        value={form.password}
        onChange={set('password')}
        hint="At least 8 characters, with letters and numbers."
        errors={fieldErrors.password}
        required
        minLength={8}
      />

      <button className="btn btn-primary btn-block" disabled={busy}>
        {busy ? 'Creating…' : 'Register'}
      </button>

      <p className="muted small">
        Already registered? <Link to="/shop/login">Sign in</Link>
      </p>
    </form>
  )
}
