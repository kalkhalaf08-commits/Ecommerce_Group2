import { useMemo, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { getStock } from '../api/inventory.js'
import { getOrder, updateOrderStatus } from '../api/orders.js'
import ConfirmDialog from '../components/ConfirmDialog.jsx'
import ErrorBanner from '../components/ErrorBanner.jsx'
import OrderProgress from '../components/OrderProgress.jsx'
import Spinner from '../components/Spinner.jsx'
import StatusBadge from '../components/StatusBadge.jsx'
import { useAsync } from '../hooks/useAsync.js'
import { useToast } from '../hooks/useToast.js'
import { dateTime, money } from '../utils/format.js'
import { ACTION_LABEL, TRANSITIONS } from '../utils/orderStatus.js'

export default function OrderDetailPage() {
  const { id } = useParams()
  const toast = useToast()

  const order = useAsync(() => getOrder(id).then((response) => response.data), [id])
  const stock = useAsync(() => getStock().then((rows) => ({ rows })).catch(() => ({ rows: null })), [])

  const [target, setTarget] = useState(null)
  const [busy, setBusy] = useState(false)
  const [actionError, setActionError] = useState(null)

  const stockById = useMemo(
    () => (stock.data?.rows ? new Map(stock.data.rows.map((row) => [row.productId, row.quantity])) : null),
    [stock.data],
  )

  async function applyStatus() {
    setBusy(true)
    setActionError(null)
    try {
      await updateOrderStatus(id, target)
      toast.success(`Order #${id} is now ${target}.`)
      setTarget(null)
      order.reload()
      stock.reload()
    } catch (e) {
      setActionError(e)
    } finally {
      setBusy(false)
    }
  }

  if (order.loading && !order.data) return <Spinner />

  if (order.error && !order.data) {
    return (
      <>
        <ErrorBanner error={order.error} onRetry={order.reload} />
        <Link to="/orders">← Back to orders</Link>
      </>
    )
  }

  const current = order.data
  if (!current) return null
  const next = TRANSITIONS[current.status] ?? []

  return (
    <>
      <div className="page-head">
        <div>
          <Link className="small" to="/orders">
            ← Orders
          </Link>
          <h1>
            Order #{current.id} <StatusBadge status={current.status} />
          </h1>
        </div>
        <button className="btn" onClick={order.reload} disabled={order.loading}>
          Refresh
        </button>
      </div>

      <section className="card">
        <OrderProgress status={current.status} />
      </section>

      <div className="grid two">
        <section className="card">
          <h2>Customer</h2>
          <dl className="details">
            <dt>Name</dt>
            <dd>{current.customer?.name ?? '—'}</dd>
            <dt>Email</dt>
            <dd>{current.customer?.email ?? '—'}</dd>
            <dt>Customer ID</dt>
            <dd>{current.customer?.id ?? '—'}</dd>
          </dl>
        </section>

        <section className="card">
          <h2>Order</h2>
          <dl className="details">
            <dt>Total</dt>
            <dd>
              <strong>{money(current.total_amount)}</strong>
            </dd>
            <dt>Placed</dt>
            <dd>{dateTime(current.created_at)}</dd>
            <dt>Last update</dt>
            <dd>{dateTime(current.updated_at)}</dd>
          </dl>
        </section>
      </div>

      <section className="card">
        <h2>Items</h2>
        <div className="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Product</th>
                <th>SKU</th>
                <th className="num">Unit price</th>
                <th className="num">Qty</th>
                <th className="num">Line total</th>
                <th className="num">Stock now</th>
              </tr>
            </thead>
            <tbody>
              {current.items.map((item) => (
                <tr key={`${item.product_id}-${item.sku}`}>
                  <td>
                    {item.product_name}
                    <div className="muted small">#{item.product_id}</div>
                  </td>
                  <td className="mono">{item.sku}</td>
                  <td className="num">{money(item.unit_price)}</td>
                  <td className="num">{item.quantity}</td>
                  <td className="num">{money(item.line_total)}</td>
                  <td className="num">{stockById ? (stockById.get(item.product_id) ?? '—') : '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </section>

      <section className="card">
        <h2>Actions</h2>
        {next.length === 0 ? (
          <p className="muted">This order is {current.status}; no further changes are possible.</p>
        ) : (
          <div className="row gap wrap">
            {next.map((status) => (
              <button
                key={status}
                className={`btn ${status === 'cancelled' ? 'btn-danger' : 'btn-primary'}`}
                onClick={() => {
                  setActionError(null)
                  setTarget(status)
                }}
              >
                {ACTION_LABEL[status]}
              </button>
            ))}
          </div>
        )}
      </section>

      {target && (
        <ConfirmDialog
          title={ACTION_LABEL[target]}
          confirmLabel={ACTION_LABEL[target]}
          danger={target === 'cancelled'}
          busy={busy}
          onConfirm={applyStatus}
          onCancel={() => setTarget(null)}
        >
          <div className="stack">
            <ErrorBanner error={actionError} />
            <p>
              Change order <strong>#{current.id}</strong> from <StatusBadge status={current.status} /> to{' '}
              <StatusBadge status={target} />?
            </p>
            {target === 'cancelled' && (
              <p className="alert alert-warn">
                Cancelling sends <strong>ReleaseQuantity</strong> over gRPC: the reserved items go back to stock. If the
                inventory service is unreachable the order stays unchanged.
              </p>
            )}
          </div>
        </ConfirmDialog>
      )}
    </>
  )
}
