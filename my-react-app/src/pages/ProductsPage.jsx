import { useMemo, useState } from 'react'
import { getStock } from '../api/inventory.js'
import { deleteProduct, listAdminProducts, updateProduct } from '../api/products.js'
import ConfirmDialog from '../components/ConfirmDialog.jsx'
import ErrorBanner from '../components/ErrorBanner.jsx'
import Pagination from '../components/Pagination.jsx'
import Spinner from '../components/Spinner.jsx'
import StockBadge from '../components/StockBadge.jsx'
import { useAsync } from '../hooks/useAsync.js'
import { useDebouncedValue } from '../hooks/useDebouncedValue.js'
import { useToast } from '../hooks/useToast.js'
import { money } from '../utils/format.js'
import ProductFormModal from './ProductFormModal.jsx'
import StockModal from './StockModal.jsx'

export default function ProductsPage() {
  const toast = useToast()

  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(10)
  const [searchInput, setSearchInput] = useState('')
  const search = useDebouncedValue(searchInput)
  const [status, setStatus] = useState('all')

  const [editing, setEditing] = useState(null) // null | 'new' | product
  const [stockFor, setStockFor] = useState(null)
  const [deleting, setDeleting] = useState(null)
  const [busy, setBusy] = useState(false)

  const products = useAsync(() => listAdminProducts({ page, perPage, search, status }), [page, perPage, search, status])
  const stock = useAsync(() => getStock().then((rows) => ({ rows })).catch((error) => ({ error })), [])

  const stockById = useMemo(
    () => new Map((stock.data?.rows ?? []).map((row) => [row.productId, row.quantity])),
    [stock.data],
  )
  const stockUnavailable = Boolean(stock.data?.error)

  const [busyId, setBusyId] = useState(null)

  async function toggleActive(product) {
    // قفل: لا نرسل تغييراً جديداً لمنتج لم ينتهِ تحديثه، فتبقى القيمة المرسلة صحيحة
    if (busyId !== null) return
    setBusyId(product.id)
    try {
      await updateProduct(product.id, { is_active: !product.is_active })
      toast.success(`“${product.name}” is now ${product.is_active ? 'inactive' : 'active'}.`)
      products.reload()
    } catch (e) {
      toast.error(e.message)
    } finally {
      setBusyId(null)
    }
  }

  async function confirmDelete() {
    setBusy(true)
    try {
      await deleteProduct(deleting.id)
      toast.success(`Product “${deleting.name}” deleted.`)
      setDeleting(null)
      if (products.data.data.length === 1 && page > 1) setPage(page - 1)
      else products.reload()
    } catch (e) {
      toast.error(e.message)
    } finally {
      setBusy(false)
    }
  }

  function onSaved() {
    setEditing(null)
    products.reload()
    stock.reload()
  }

  const rows = products.data?.data ?? []

  return (
    <>
      <div className="page-head">
        <h1>Products</h1>
        <button className="btn btn-primary" onClick={() => setEditing('new')}>
          + New product
        </button>
      </div>

      <div className="card toolbar">
        <input
          className="search"
          placeholder="Search by name or SKU…"
          value={searchInput}
          onChange={(event) => {
            setSearchInput(event.target.value)
            setPage(1)
          }}
        />
        <select
          value={status}
          onChange={(event) => {
            setStatus(event.target.value)
            setPage(1)
          }}
        >
          <option value="all">All products</option>
          <option value="active">Active only</option>
          <option value="inactive">Inactive only</option>
        </select>
        <select
          value={perPage}
          onChange={(event) => {
            setPerPage(Number(event.target.value))
            setPage(1)
          }}
        >
          {[10, 20, 50].map((size) => (
            <option key={size} value={size}>
              {size} / page
            </option>
          ))}
        </select>
      </div>

      {stockUnavailable && (
        <div className="alert alert-warn">
          <div>
            <strong>Stock column unavailable:</strong> the inventory service did not answer ({stock.data.error.message}).
          </div>
        </div>
      )}
      <ErrorBanner error={products.error} onRetry={products.reload} />

      <div className="card">
        {products.loading && !products.data ? (
          <Spinner />
        ) : rows.length === 0 ? (
          <p className="muted">No products match.</p>
        ) : (
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>SKU</th>
                  <th>Name</th>
                  <th className="num">Price</th>
                  <th>Stock</th>
                  <th>Active</th>
                  <th />
                </tr>
              </thead>
              <tbody>
                {rows.map((product) => (
                  <tr key={product.id} className={product.is_active ? '' : 'row-muted'}>
                    <td>{product.id}</td>
                    <td className="mono">{product.sku}</td>
                    <td>
                      <strong>{product.name}</strong>
                      {product.description && <div className="muted small clamp">{product.description}</div>}
                    </td>
                    <td className="num">{money(product.price)}</td>
                    <td>
                      {stockUnavailable ? '—' : <StockBadge quantity={stockById.get(product.id) ?? null} />}
                    </td>
                    <td>
                      <label className="switch" title="Toggle active">
                        <input type="checkbox" checked={product.is_active} disabled={busyId === product.id} onChange={() => toggleActive(product)} />
                        <span />
                      </label>
                    </td>
                    <td className="actions">
                      <button className="btn btn-sm" onClick={() => setEditing(product)}>
                        Edit
                      </button>
                      <button
                        className="btn btn-sm"
                        disabled={stockUnavailable}
                        onClick={() => setStockFor(product)}
                      >
                        Stock
                      </button>
                      <button className="btn btn-sm btn-danger-ghost" onClick={() => setDeleting(product)}>
                        Delete
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        <Pagination meta={products.data?.meta} onPage={setPage} />
      </div>

      {editing && (
        <ProductFormModal
          product={editing === 'new' ? null : editing}
          onClose={() => setEditing(null)}
          onSaved={onSaved}
        />
      )}

      {stockFor && (
        <StockModal
          product={stockFor}
          current={stockById.get(stockFor.id) ?? null}
          onClose={() => setStockFor(null)}
          onSaved={() => {
            setStockFor(null)
            stock.reload()
          }}
        />
      )}

      {deleting && (
        <ConfirmDialog
          title="Delete product"
          confirmLabel="Delete"
          danger
          busy={busy}
          onConfirm={confirmDelete}
          onCancel={() => setDeleting(null)}
        >
          <p>
            Delete <strong>{deleting.name}</strong> ({deleting.sku})? Existing orders keep their own copy of the
            product name and price. Consider deactivating it instead.
          </p>
        </ConfirmDialog>
      )}
    </>
  )
}
