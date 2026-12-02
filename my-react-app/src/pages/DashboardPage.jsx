import { useMemo } from 'react'
import { Link } from 'react-router-dom'
import { getStock } from '../api/inventory.js'
import { countOrders, listOrders } from '../api/orders.js'
import { fetchAllAdminProducts, listAdminProducts } from '../api/products.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import Spinner from '../components/Spinner.jsx'
import StatusBadge from '../components/StatusBadge.jsx'
import { useAsync } from '../hooks/useAsync.js'
import { LOW_STOCK_THRESHOLD, dateTime, money } from '../utils/format.js'
import { STATUSES } from '../utils/orderStatus.js'

async function loadDashboard() {
  const [totalOrders, counts, recent, products, active, stock] = await Promise.all([
    countOrders(),
    Promise.all(STATUSES.map((status) => countOrders(status))),
    listOrders({ page: 1, perPage: 8 }),
    fetchAllAdminProducts(),
    listAdminProducts({ perPage: 1, status: 'active' }),
    // Spring being down must not break the whole dashboard.
    getStock().then((rows) => ({ rows })).catch((error) => ({ error })),
  ])

  return {
    totalOrders,
    byStatus: Object.fromEntries(STATUSES.map((status, index) => [status, counts[index]])),
    recent: recent.data,
    products,
    activeProducts: active.meta?.total ?? 0,
    stock,
  }
}

function StatCard({ label, value, hint, tone }) {
  return (
    <div className={`card stat${tone ? ` stat-${tone}` : ''}`}>
      <span className="muted">{label}</span>
      <strong>{value}</strong>
      {hint && <span className="muted small">{hint}</span>}
    </div>
  )
}

export default function DashboardPage() {
  const { data, error, loading, reload } = useAsync(loadDashboard, [])

  const lowStock = useMemo(() => {
    if (!data?.stock.rows) return []
    const names = new Map(data.products.map((product) => [product.id, product]))
    return data.stock.rows
      .filter((row) => row.quantity <= LOW_STOCK_THRESHOLD)
      .map((row) => ({ ...row, product: names.get(row.productId) }))
      .sort((a, b) => a.quantity - b.quantity)
  }, [data])

  const notStocked = useMemo(() => {
    if (!data?.stock.rows) return []
    const stocked = new Set(data.stock.rows.map((row) => row.productId))
    return data.products.filter((product) => product.is_active && !stocked.has(product.id))
  }, [data])

  if (loading && !data) return <Spinner />
  if (error && !data) return <ErrorBanner error={error} onRetry={reload} />
  if (!data) return null

  const max = Math.max(1, ...Object.values(data.byStatus))

  return (
    <>
      <div className="page-head">
        <h1>Dashboard</h1>
        <button className="btn" onClick={reload} disabled={loading}>
          {loading ? 'Refreshing…' : 'Refresh'}
        </button>
      </div>

      {data.stock.error && (
        <div className="alert alert-warn">
          <div>
            <strong>Inventory service unreachable.</strong> Stock figures are unavailable ({data.stock.error.message}).
          </div>
        </div>
      )}

      <div className="grid stats">
        <StatCard label="Total orders" value={data.totalOrders} />
        <StatCard label="Pending (needs action)" value={data.byStatus.pending} tone={data.byStatus.pending ? 'warn' : ''} />
        <StatCard
          label="Active products"
          value={data.activeProducts}
          hint={`${data.products.length} in the catalogue`}
        />
        <StatCard
          label="Low / out of stock"
          value={data.stock.rows ? lowStock.length : '—'}
          hint={`${LOW_STOCK_THRESHOLD} units or fewer`}
          tone={lowStock.length ? 'danger' : ''}
        />
      </div>

      <div className="grid two">
        <section className="card">
          <h2>Orders by status</h2>
          <div className="bars">
            {STATUSES.map((status) => (
              <div className="bar-row" key={status}>
                <StatusBadge status={status} />
                <div className="bar-track">
                  <div className={`bar bar-${status}`} style={{ width: `${(data.byStatus[status] / max) * 100}%` }} />
                </div>
                <span className="bar-value">{data.byStatus[status]}</span>
              </div>
            ))}
          </div>
        </section>

        <section className="card">
          <h2>Stock alerts</h2>
          {!data.stock.rows ? (
            <p className="muted">Unavailable while the inventory service is down.</p>
          ) : lowStock.length === 0 && notStocked.length === 0 ? (
            <p className="muted">Everything is stocked above {LOW_STOCK_THRESHOLD} units.</p>
          ) : (
            <ul className="plain-list">
              {lowStock.map((row) => (
                <li key={row.productId}>
                  <span>{row.product ? row.product.name : `Product #${row.productId}`}</span>
                  <span className={`badge ${row.quantity <= 0 ? 'badge-stock-out' : 'badge-stock-low'}`}>
                    {row.quantity} left
                  </span>
                </li>
              ))}
              {notStocked.map((product) => (
                <li key={`n${product.id}`}>
                  <span>{product.name}</span>
                  <span className="badge badge-stock-unknown">No stock row</span>
                </li>
              ))}
            </ul>
          )}
          <Link className="small" to="/inventory">
            Manage inventory →
          </Link>
        </section>
      </div>

      <section className="card">
        <div className="row between">
          <h2>Recent orders</h2>
          <Link className="small" to="/orders">
            All orders →
          </Link>
        </div>
        {data.recent.length === 0 ? (
          <p className="muted">No orders yet.</p>
        ) : (
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <th>Customer</th>
                  <th>Total</th>
                  <th>Status</th>
                  <th>Placed</th>
                </tr>
              </thead>
              <tbody>
                {data.recent.map((order) => (
                  <tr key={order.id}>
                    <td>
                      <Link to={`/orders/${order.order_number}`}>#{order.id}</Link>
                    </td>
                    <td>{order.customer?.name ?? '—'}</td>
                    <td>{money(order.total_amount)}</td>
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
      </section>
    </>
  )
}
