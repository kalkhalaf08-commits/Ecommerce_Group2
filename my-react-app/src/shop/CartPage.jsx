import { useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { placeOrder } from '../api/shop.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import { MAX_LINE_QUANTITY } from '../context/CartProvider.jsx'
import { useCart } from '../hooks/useCart.js'
import { useCustomerAuth } from '../hooks/useCustomerAuth.js'
import { money } from '../utils/format.js'

export default function CartPage() {
  const cart = useCart()
  const { user } = useCustomerAuth()
  const location = useLocation()

  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)
  const [placed, setPlaced] = useState(null)

  async function submit() {
    setBusy(true) 
    setError(null)
    try {
      const response = await placeOrder(cart.lines.map((line) => ({ product_id: line.id, quantity: line.quantity })))
      setPlaced({ id: response.data.id, order_number: response.data.order_number, message: response.message })
      cart.clear()
    } catch (e) {
      setError(e)
    } finally {
      setBusy(false)
    }
  }

  if (placed) {
    return (
      <div className="card center-card">
        <h2>Order #{placed.id} received ✔</h2>
        <p className="muted">{placed.message}</p>
        <div className="row gap">
          <Link className="btn btn-primary" to={`/shop/orders/${placed.order_number}`}>
            View order
          </Link>
          <Link className="btn" to="/shop">
            Keep shopping
          </Link>
        </div>
      </div>
    )
  }

  if (cart.lines.length === 0) {
    return (
      <div className="card center-card">
        <h2>Your cart is empty</h2>
        <Link className="btn btn-primary" to="/shop">
          Browse products
        </Link>
      </div>
    )
  }

  // 409: the inventory service told us how many units are really left for one product.
  const stockProblem = error?.status === 409 ? error.problem : null
  const stockLine = stockProblem ? cart.lines.find((line) => line.id === stockProblem.product_id) : null
  const remaining = stockProblem?.remaining_quantity

  return (
    <>
      <div className="page-head">
        <h1>Cart</h1>
        <button className="btn btn-sm" onClick={cart.clear} disabled={busy}>
          Empty cart
        </button>
      </div>

      {/* [إصلاح] نُظهر القاعدة للمستخدم مسبقاً بدل أن يكتشفها برفض الخادم */}
      <p className="muted small">Maximum {MAX_LINE_QUANTITY} units of each product per order.</p>

      <div className="card">
        {cart.lines.map((line) => (
          <div className="cart-row" key={line.id}>
            <div>
              <Link to={`/shop/products/${line.id}`}>
                <strong>{line.name}</strong>
              </Link>
              <div className="muted small mono">{line.sku}</div>
            </div>
            <span className="muted">{money(line.price)}</span>
            <input
              className="qty-input"
              type="number"
              min="1"
              max={MAX_LINE_QUANTITY}
              aria-label={`Quantity of ${line.name}`}
              value={line.quantity}
              onChange={(event) => cart.setQuantity(line.id, event.target.value)}
            />
            <strong className="num">{money(parseFloat(line.price) * line.quantity)}</strong>
            <button className="btn btn-sm btn-danger-ghost" onClick={() => cart.remove(line.id)}>
              Remove
            </button>
          </div>
        ))}

        <div className="cart-total">
          <span>Total</span>
          <strong>{money(cart.totalCents / 100)}</strong>
        </div>
      </div>

      {error && !stockProblem && <ErrorBanner error={error} />}

      {stockProblem && (
        <div className="alert alert-warn" role="alert">
          <div>
            <strong>{stockProblem.title}</strong>
            <div>{stockProblem.detail}</div>
            {stockLine && (
              <div className="row gap-sm" style={{ marginTop: 8 }}>
                {remaining > 0 ? (
                  <button
                    className="btn btn-sm btn-primary"
                    onClick={() => {
                      cart.setQuantity(stockLine.id, remaining)
                      setError(null)
                    }}
                  >
                    Set quantity to {remaining}
                  </button>
                ) : null}
                <button
                  className="btn btn-sm"
                  onClick={() => {
                    cart.remove(stockLine.id)
                    setError(null)
                  }}
                >
                  Remove “{stockLine.name}”
                </button>
              </div>
            )}
          </div>
        </div>
      )}

      <div className="row between">
        <Link to="/shop">← Continue shopping</Link>
        {user ? (
          <button className="btn btn-primary" onClick={submit} disabled={busy}>
            {busy ? 'Placing order…' : `Place order · ${money(cart.totalCents / 100)}`}
          </button>
        ) : (
          <Link className="btn btn-primary" to="/shop/login" state={{ from: location.pathname }}>
            Sign in to place order
          </Link>
        )}
      </div>
    </>
  )
}
