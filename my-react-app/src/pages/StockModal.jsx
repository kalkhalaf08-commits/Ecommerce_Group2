import { useState } from 'react'
import { setStock } from '../api/inventory.js'
import ErrorBanner from '../components/ErrorBanner.jsx'
import Modal from '../components/Modal.jsx'
import { useToast } from '../hooks/useToast.js'

/** Sets the available quantity of one product in the inventory service. */
export default function StockModal({ product, current, onClose, onSaved }) {
  const toast = useToast()
  const [quantity, setQuantity] = useState(current ?? 0)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState(null)

  async function onSubmit(event) {
    event.preventDefault()
    setBusy(true)
    setError(null)
    try {
      await setStock(product.id, Number(quantity))
      toast.success(`Stock of “${product.name}” set to ${quantity}.`)
      onSaved()
    } catch (e) {
      setError(e)
    } finally {
      setBusy(false)
    }
  }

  return (
    <Modal
      title={`Set stock · ${product.name}`}
      onClose={busy ? () => {} : onClose}
      footer={
        <>
          <button className="btn" type="button" onClick={onClose} disabled={busy}>
            Cancel
          </button>
          <button className="btn btn-primary" type="submit" form="stock-form" disabled={busy}>
            {busy ? 'Saving…' : 'Save stock'}
          </button>
        </>
      }
    >
      <form id="stock-form" onSubmit={onSubmit} className="stack">
        <ErrorBanner error={error} />
        <p className="muted">
          Currently available: <strong>{current ?? 'not stocked'}</strong>. This sets the available quantity in the
          inventory service (Spring Boot).
        </p>
        <label className="field">
          <span>Available quantity</span>
          <input
            type="number"
            min="0"
            step="1"
            value={quantity}
            onChange={(event) => setQuantity(event.target.value)}
            required
            autoFocus
          />
        </label>
      </form>
    </Modal>
  )
}
