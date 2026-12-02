import { useState } from 'react'
import { listNotifications } from '../api/shop.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import Pagination from '../components/Pagination.jsx'
import Spinner from '../components/Spinner.jsx'
import { useAsync } from '../hooks/useAsync.js'
import { dateTime } from '../utils/format.js'

const TONE = { sent: 'badge-stock-ok', failed: 'badge-stock-out', pending: 'badge-stock-low' }

export default function NotificationsPage() {
  const [page, setPage] = useState(1)
  const notifications = useAsync(() => listNotifications({ page }), [page])
  const rows = notifications.data?.data ?? []

  return (
    <>
      <div className="page-head">
        <h1>Notifications</h1>
        <button className="btn" onClick={notifications.reload} disabled={notifications.loading}>
          Refresh
        </button>
      </div>

      <ErrorBanner error={notifications.error} onRetry={notifications.reload} />

      <div className="card">
        {notifications.loading && !notifications.data ? (
          <Spinner />
        ) : rows.length === 0 ? (
          <p className="muted">
            No notifications yet. They appear after the queue worker processes an order (with QUEUE_CONNECTION=sync
            they are immediate).
          </p>
        ) : (
          <ul className="plain-list">
            {rows.map((notification) => (
              <li key={notification.id}>
                <span>
                  <strong>{notification.type.replaceAll('_', ' ')}</strong>
                  <span className="muted small"> · {notification.channel} · {dateTime(notification.created_at)}</span>
                </span>
                <span className={`badge ${TONE[notification.status] ?? ''}`}>{notification.status}</span>
              </li>
            ))}
          </ul>
        )}
        <Pagination meta={notifications.data?.meta} onPage={setPage} />
      </div>
    </>
  )
}
