import { useState } from 'react'
import { checkAvailability } from '../api/shop.js'
import ErrorBanner from '../components/ErrorBanner.jsx'

/** Asks Laravel (which asks Spring over gRPC) whether `quantity` units can be bought right now. */
export default function AvailabilityCheck({ productId, quantity }) {
  const [state, setState] = useState({ busy: false, result: null, error: null })

  async function check() {
    setState({ busy: true, result: null, error: null })
    try {
      const { data } = await checkAvailability(productId, quantity)
      setState({ busy: false, result: data, error: null })
    } catch (error) {
      setState({ busy: false, result: null, error })
    }
  }

  const { busy, result, error } = state

  return (
    <div className="stack">
      <div className="row gap">
        <button className="btn btn-sm" onClick={check} disabled={busy}>
          {busy ? 'Checking…' : 'Check availability'}
        </button>
        {result && (
          <span className={`badge ${result.sufficient ? 'badge-stock-ok' : 'badge-stock-out'}`}>
            {result.sufficient
              ? `${result.available_quantity} available`
              : `Only ${result.available_quantity} available`}
          </span>
        )}
      </div>
      <ErrorBanner error={error} />
    </div>
  )
}
