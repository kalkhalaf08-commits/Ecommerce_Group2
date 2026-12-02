import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { getProduct } from '../api/shop.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import Spinner from '../components/Spinner.jsx'
import { useAsync } from '../hooks/useAsync.js'
import { useCart } from '../hooks/useCart.js'
import { useToast } from '../hooks/useToast.js'
import { MAX_LINE_QUANTITY } from '../context/CartProvider.jsx'
import { money } from '../utils/format.js'
import AvailabilityCheck from './AvailabilityCheck.jsx'

export default function ShopProductPage() {
  const { id } = useParams()
  const toast = useToast()
  const cart = useCart()
  const [quantity, setQuantity] = useState(1)

  const product = useAsync(() => getProduct(id).then((response) => response.data), [id])

  if (product.loading && !product.data) return <Spinner />
  if (product.error && !product.data) {
    return (
      <>
        <ErrorBanner error={product.error} onRetry={product.reload} />
        <Link to="/shop">← Back to products</Link>
      </>
    )
  }

  const item = product.data
  if (!item) return null
  const safeQuantity = Math.max(1, Math.min(MAX_LINE_QUANTITY, Number(quantity) || 1))

  return (
    <>
      <Link className="small" to="/shop">
        ← Products
      </Link>
      <div className="card product-detail">
        <div className="product-thumb product-thumb-lg" aria-hidden="true">
          {item.name.charAt(0)}
        </div>
        <div className="stack">
          <h1>{item.name}</h1>
          <span className="mono muted">{item.sku}</span>
          <p>{item.description || 'No description.'}</p>
          <div className="price price-lg">{money(item.price)}</div>

          <div className="row gap wrap">
            <label className="field qty-field">
              <span>Quantity</span>
              <input
                type="number"
                min="1"
                max={MAX_LINE_QUANTITY}
                value={quantity}
                onChange={(event) => setQuantity(event.target.value)}
              />
            </label>
            <button
              className="btn btn-primary"
              onClick={() => {
                cart.add(item, safeQuantity)
                toast.success(`${safeQuantity} × “${item.name}” added to the cart.`)
              }}
            >
              Add to cart
            </button>
          </div>

          <AvailabilityCheck productId={item.id} quantity={safeQuantity} />
        </div>
      </div>
    </>
  )
}
