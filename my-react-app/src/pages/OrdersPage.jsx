import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { listOrders } from '../api/orders.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import Pagination from '../components/Pagination.jsx'
import Spinner from '../components/Spinner.jsx'
import StatusBadge from '../components/StatusBadge.jsx'
import { useAsync } from '../hooks/useAsync.js'
import { useAdminOrderFeed } from '../hooks/useAdminOrderFeed.js'
import { dateTime, money } from '../utils/format.js'
import { STATUSES } from '../utils/orderStatus.js'

export default function OrdersPage() {
  const navigate = useNavigate()
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(15)
  const [status, setStatus] = useState('')

  const orders = useAsync(() => listOrders({ page, perPage, status }), [page, perPage, status])
  const rows = orders.data?.data ?? []

  // Requirement 4: عند وصول طلب جديد عبر WebSocket نعيد تحميل القائمة من الخادم،
  // فيظهر الطلب في الجدول فوراً دون أن يعيد المدير تحميل الصفحة.
  useAdminOrderFeed(() => orders.reload())

  return (
    <>
      <div className="page-head">
        <h1>Orders</h1>
        <button className="btn" onClick={orders.reload} disabled={orders.loading}>
          {orders.loading ? 'Refreshing…' : 'Refresh'}
        </button>
      </div>

      <div className="card toolbar">
        <div className="chips">
          {['', ...STATUSES].map((value) => (
            <button
              key={value || 'all'}
              className={`chip${status === value ? ' chip-active' : ''}`}
              onClick={() => {
                setStatus(value)
                setPage(1)
              }}
            >
              {value || 'all'}
            </button>
          ))}
        </div>
        <select
          value={perPage}
          onChange={(event) => {
            setPerPage(Number(event.target.value))
            setPage(1)
          }}
        >
          {[15, 30, 50, 100].map((size) => (
            <option key={size} value={size}>
              {size} / page
            </option>
          ))}
        </select>
      </div>

      <ErrorBanner error={orders.error} onRetry={orders.reload} />

      <div className="card">
        {orders.loading && !orders.data ? (
          <Spinner />
        ) : rows.length === 0 ? (
          <p className="muted">No orders{status ? ` with status “${status}”` : ''}.</p>
        ) : (
          <div className="table-wrap">
            <table className="clickable">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Customer</th>
                  <th className="num">Items</th>
                  <th className="num">Total</th>
                  <th>Status</th>
                  <th>Placed</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((order) => (
                  <tr key={order.id} onClick={() => navigate(`/orders/${order.order_number}`)}>
                    <td>
                      <strong>#{order.id}</strong>
                    </td>
                    <td>
                      {order.customer?.name ?? '—'}
                      <div className="muted small">{order.customer?.email}</div>
                    </td>
                    <td className="num">{order.items.reduce((sum, item) => sum + item.quantity, 0)}</td>
                    <td className="num">{money(order.total_amount)}</td>
                    <td>
                      <StatusBadge status={order.status} />
                    </td>
                    <td className="muted">{dateTime(order.created_at)}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        <Pagination meta={orders.data?.meta} onPage={setPage} />
      </div>
    </>
  )
}
