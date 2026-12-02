import { Link, useParams } from 'react-router-dom'
import { getMyOrder } from '../api/shop.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import OrderProgress from '../components/OrderProgress.jsx'
import Spinner from '../components/Spinner.jsx'
import StatusBadge from '../components/StatusBadge.jsx'
import { useAsync } from '../hooks/useAsync.js'
import { useOrderStatusLive } from '../hooks/useOrderStatusLive.js'
import { displayStatus } from '../utils/orderStatus.js'
import { dateTime, money } from '../utils/format.js'

export default function MyOrderPage() {
  const { id } = useParams()
  const order = useAsync(() => getMyOrder(id).then((response) => response.data), [id])

  // Requirement 4: عند تغيير الحالة من الأدمن يصل حدث عبر WebSocket، فنعيد تحميل الطلب فوراً.
  useOrderStatusLive(order.data?.id, () => order.reload())

  if (order.loading && !order.data) return <Spinner />
  if (order.error && !order.data) {
    return (
      <>
        <ErrorBanner error={order.error} onRetry={order.reload} />
        <Link to="/shop/orders">← My orders</Link>
      </>
    )
  }

  const current = order.data
  if (!current) return null

  return (
    <>
      <div className="page-head">
        <div>
          <Link className="small" to="/shop/orders">
            ← My orders
          </Link>
          <h1>
            Order #{current.id} <StatusBadge status={current.status} /> <span className="muted small">{displayStatus(current.status)}</span>
          </h1>
          <span className="muted small">Placed {dateTime(current.created_at)}</span>
        </div>
        <button className="btn" onClick={order.reload} disabled={order.loading}>
          Refresh
        </button>
      </div>

      <section className="card">
        <OrderProgress status={current.status} />
      </section>

      <section className="card">
        <h2>Items</h2>
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Product</th>
                <th className="num">Unit price</th>
                <th className="num">Qty</th>
                <th className="num">Line total</th>
              </tr>
            </thead>
            <tbody>
              {current.items.map((item) => (
                <tr key={`${item.product_id}-${item.sku}`}>
                  <td>
                    {item.product_name}
                    <div className="muted small mono">{item.sku}</div>
                  </td>
                  <td className="num">{money(item.unit_price)}</td>
                  <td className="num">{item.quantity}</td>
                  <td className="num">{money(item.line_total)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <div className="cart-total">
          <span>Total</span>
          <strong>{money(current.total_amount)}</strong>
        </div>
      </section>
    </>
  )
}
