import { useMemo, useState } from 'react'
import { getStock, setStock } from '../api/inventory.js'
import { fetchAllAdminProducts } from '../api/products.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import Spinner from '../components/Spinner.jsx'
import StockBadge from '../components/StockBadge.jsx'
import { useAsync } from '../hooks/useAsync.js'
import { useToast } from '../hooks/useToast.js'

async function loadInventory() {
  const [products, stock] = await Promise.all([
    fetchAllAdminProducts(),
    getStock().then((rows) => ({ rows })).catch((error) => ({ error })),
  ])
  return { products, stock }
}

export default function InventoryPage() {
  const toast = useToast()
  const { data, error, loading, reload } = useAsync(loadInventory, [])

  const [search, setSearch] = useState('')
  const [onlyProblems, setOnlyProblems] = useState(false)
  const [drafts, setDrafts] = useState({})
  const [savingId, setSavingId] = useState(null)

  const rows = useMemo(() => {
    if (!data) return []
    const quantities = new Map((data.stock.rows ?? []).map((row) => [row.productId, row.quantity]))
    const known = new Set(data.products.map((product) => product.id))

    const list = data.products.map((product) => ({
      id: product.id,
      sku: product.sku,
      name: product.name,
      active: product.is_active,
      quantity: quantities.get(product.id) ?? null,
    }))

    // Stock rows whose product no longer exists in Laravel.
    for (const row of data.stock.rows ?? []) {
      if (!known.has(row.productId)) {
        list.push({ id: row.productId, sku: '—', name: '(not in the Laravel catalogue)', active: false, quantity: row.quantity, orphan: true })
      }
    }

    const term = search.trim().toLowerCase()
    return list.filter((row) => {
      if (term && !`${row.name} ${row.sku} ${row.id}`.toLowerCase().includes(term)) return false
      if (onlyProblems && !(row.quantity === null || row.quantity <= 10)) return false
      return true
    })
  }, [data, search, onlyProblems])

  async function save(row) {
    const raw = drafts[row.id]
    if (raw === undefined || raw === '') return
    setSavingId(row.id)
    try {
      await setStock(row.id, Number(raw))
      toast.success(`Stock of “${row.name}” set to ${raw}.`)
      setDrafts((current) => {
        const { [row.id]: removed, ...rest } = current
        void removed
        return rest
      })
      reload()
    } catch (e) {
      toast.error(e.message)
    } finally {
      setSavingId(null)
    }
  }

  if (loading && !data) return <Spinner />
  if (error && !data) return <ErrorBanner error={error} onRetry={reload} />
  if (!data) return null

  const springDown = Boolean(data.stock.error)

  return (
    <>
      <div className="page-head">
        <h1>Inventory</h1>
        <button className="btn" onClick={reload} disabled={loading}>
          {loading ? 'Refreshing…' : 'Refresh'}
        </button>
      </div>

      <p className="muted">
        Stock lives in the inventory service (Spring Boot, database <code>inventory_db</code>). Quantities shown are
        units <em>available</em> right now; units held by pending orders are already subtracted.
      </p>

      {springDown && (
        <div className="alert alert-error" role="alert">
          <div>
            <strong>Inventory service unreachable.</strong> {data.stock.error.message}
            <div className="muted small">Start it with mvnw.cmd spring-boot:run and check http://localhost:8080/health.</div>
          </div>
          <button className="btn btn-sm" onClick={reload}>
            Retry
          </button>
        </div>
      )}

      <div className="card toolbar">
        <input
          className="search"
          placeholder="Search product, SKU or id…"
          value={search}
          onChange={(event) => setSearch(event.target.value)}
        />
        <label className="check">
          <input type="checkbox" checked={onlyProblems} onChange={(event) => setOnlyProblems(event.target.checked)} />
          <span>Only low / out / not stocked</span>
        </label>
      </div>

      <div className="card">
        {rows.length === 0 ? (
          <p className="muted">Nothing to show.</p>
        ) : (
          <div className="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Product</th>
                  <th>SKU</th>
                  <th>Available</th>
                  <th>Set to</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => (
                  <tr key={row.id} className={row.active ? '' : 'row-muted'}>
                    <td>{row.id}</td>
                    <td>
                      {row.name}
                      {!row.active && !row.orphan && <span className="badge badge-inactive">inactive</span>}
                    </td>
                    <td className="mono">{row.sku}</td>
                    <td>{springDown ? '—' : <StockBadge quantity={row.quantity} />}</td>
                    <td>
                      <form
                        className="row gap-sm"
                        onSubmit={(event) => {
                          event.preventDefault()
                          save(row)
                        }}
                      >
                        <input
                          className="qty-input"
                          type="number"
                          min="0"
                          step="1"
                          placeholder={row.quantity ?? '0'}
                          disabled={springDown}
                          value={drafts[row.id] ?? ''}
                          onChange={(event) => setDrafts((current) => ({ ...current, [row.id]: event.target.value }))}
                        />
                        <button
                          className="btn btn-sm btn-primary"
                          disabled={springDown || savingId === row.id || (drafts[row.id] ?? '') === ''}
                        >
                          {savingId === row.id ? '…' : 'Save'}
                        </button>
                      </form>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </>
  )
}
