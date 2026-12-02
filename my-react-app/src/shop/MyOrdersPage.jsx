import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { listMyOrders } from '../api/shop.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import Pagination from '../components/Pagination.jsx'
import Spinner from '../components/Spinner.jsx'
import StatusBadge from '../components/StatusBadge.jsx'
import { useAsync } from '../hooks/useAsync.js'
import { dateTime, money } from '../utils/format.js'
import { STATUSES } from '../utils/orderStatus.js'

export default function MyOrdersPage() {
  const navigate = useNavigate()
  const [page, setPage] = useState(1)
  const [status, setStatus] = useState('')

  const orders = useAsync(() => listMyOrders({ page, status }), [page, status])
  const rows = orders.data?.data ?? []

  return (
    <>
      <div className="page-head">
        <h1>My orders</h1>
        <button className="btn" onClick={orders.reload} disabled={orders.loading}>
          Refresh
        </button>
      </div>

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

      <ErrorBanner error={orders.error} onRetry={orders.reload} />

      <div className="card">
        {orders.loading && !orders.data ? (
          <Spinner />
        ) : rows.length === 0 ? (
          <p className="muted">No orders{status ? ` with status “${status}”` : ' yet'}.</p>
        ) : (
          <div className="table-wrap">
            <table className="clickable">
              <thead>
                <tr>
                  <th>#</th>
                  <th className="num">Items</th>
                  <th className="num">Total</th>
                  <th>Status</th>
                  <th>Placed</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((order) => (
                  <tr key={order.id} onClick={() => navigate(`/shop/orders/${order.order_number}`)}>
                    <td>
                      <strong>#{order.id}</strong>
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
