import { FLOW } from '../utils/orderStatus.js'

export default function OrderProgress({ status }) {
  if (status === 'cancelled') {
    return (
      <div className="progress">
        <span className="badge badge-cancelled">cancelled</span>
        <span className="muted small">This order was cancelled.</span>
      </div>
    )
  }

  const reached = FLOW.indexOf(status)
  return (
    <ol className="progress">
      {FLOW.map((step, index) => (
        <li key={step} className={index < reached ? 'done' : index === reached ? 'current' : ''}>
          <span className="progress-dot">{index < reached ? '✓' : index + 1}</span>
          {step}
        </li>
      ))}
    </ol>
  )
}
