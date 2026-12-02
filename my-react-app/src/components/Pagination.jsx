export default function Pagination({ meta, onPage }) {
  if (!meta) return null

  const { current_page: page, last_page: last, total } = meta

  return (
    <div className="pagination">
      <span className="muted">
        {total} result{total === 1 ? '' : 's'}
        {last > 1 ? ` · page ${page} of ${last}` : ''}
      </span>
      {last > 1 && (
        <div className="row gap-sm">
          <button className="btn btn-sm" disabled={page <= 1} onClick={() => onPage(page - 1)}>
            ← Prev
          </button>
          <button className="btn btn-sm" disabled={page >= last} onClick={() => onPage(page + 1)}>
            Next →
          </button>
        </div>
      )}
    </div>
  )
}
