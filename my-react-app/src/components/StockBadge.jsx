import { stockLevel } from '../utils/format.js'

const LABEL = { out: 'Out of stock', low: 'Low', ok: 'In stock', unknown: 'Not stocked' }

export default function StockBadge({ quantity }) {
  const level = stockLevel(quantity)
  return (
    <span className={`badge badge-stock-${level}`}>
      {quantity === null || quantity === undefined ? LABEL.unknown : `${quantity} · ${LABEL[level]}`}
    </span>
  )
}
