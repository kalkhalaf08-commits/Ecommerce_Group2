import { useState } from 'react'
import { Link } from 'react-router-dom'
import { listProducts } from '../api/shop.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import Pagination from '../components/Pagination.jsx'
import Spinner from '../components/Spinner.jsx'
import { useAsync } from '../hooks/useAsync.js'
import { useCart } from '../hooks/useCart.js'
import { useDebouncedValue } from '../hooks/useDebouncedValue.js'
import { useToast } from '../hooks/useToast.js'
import { money } from '../utils/format.js'

export default function ShopProductsPage() {
  const toast = useToast()
  const cart = useCart()
  const [page, setPage] = useState(1)
  const [searchInput, setSearchInput] = useState('')
  const search = useDebouncedValue(searchInput)

  const products = useAsync(() => listProducts({ page, search }), [page, search])
  const rows = products.data?.data ?? []

  return (
    <>
      <div className="page-head">
        <h1>Products</h1>
        <input
          className="search shop-search"
          placeholder="Search products…"
          value={searchInput}
          onChange={(event) => {
            setSearchInput(event.target.value)
            setPage(1)
          }}
        />
      </div>

      <ErrorBanner error={products.error} onRetry={products.reload} />

      {products.loading && !products.data ? (
        <Spinner />
      ) : rows.length === 0 ? (
        <p className="muted">No products found.</p>
      ) : (
        <div className="product-grid">
          {rows.map((product) => (
            <article className="card product-card" key={product.id}>
              <div className="product-thumb" aria-hidden="true">
                {product.name.charAt(0)}
              </div>
              <h3>
                <Link to={`/shop/products/${product.id}`}>{product.name}</Link>
              </h3>
              <p className="muted small clamp-2">{product.description || 'No description.'}</p>
              <div className="row between">
                <span className="price">{money(product.price)}</span>
                <button
                  className="btn btn-sm btn-primary"
                  onClick={() => {
                    cart.add(product, 1)
                    toast.success(`“${product.name}” added to the cart.`)
                  }}
                >
                  Add to cart
                </button>
              </div>
            </article>
          ))}
        </div>
      )}

      <Pagination meta={products.data?.meta} onPage={setPage} />
    </>
  )
}
