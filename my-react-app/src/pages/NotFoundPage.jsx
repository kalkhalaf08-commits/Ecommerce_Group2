import { Link } from 'react-router-dom'

export default function NotFoundPage() {
  return (
    <div className="card center-card">
      <h2>Page not found</h2>
      <p className="muted">That page does not exist.</p>
      <Link className="btn btn-primary" to="/">
        Back to dashboard
      </Link>
    </div>
  )
}
