function hintFor(error) {
  if (error.network) {
    return 'The backend is not reachable. Start Laravel (php artisan serve) and, for stock, the Spring Boot service.'
  }
  switch (error.status) {
    case 503:
      return 'Laravel could not reach the inventory service (Spring Boot gRPC, port 9090).'
    case 504:
      return 'The inventory service did not answer in time.'
    case 500:
      return 'Server error. Check storage/logs/laravel.log (Laravel) or the Spring console.'
    case 403:
      return 'This account is not allowed to do that.'
    default:
      return null
  }
}

export default function ErrorBanner({ error, onRetry }) {
  if (!error) return null
  const hint = hintFor(error)

  return (
    <div className="alert alert-error" role="alert">
      <div>
        <strong>{error.problem?.title || (error.network ? 'Connection problem' : 'Request failed')}</strong>
        {error.status ? <span className="muted"> · HTTP {error.status}</span> : null}
        <div>{error.message}</div>
        {hint && <div className="muted small">{hint}</div>}
      </div>
      {onRetry && (
        <button className="btn btn-sm" onClick={onRetry}>
          Retry
        </button>
      )}
    </div>
  )
}
