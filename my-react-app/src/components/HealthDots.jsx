import { useEffect, useState } from 'react'
import { ping } from '../api/http.js'

const CHECKS = [
  { key: 'laravel', label: 'Laravel', target: 'laravel', path: '/up' },
  { key: 'spring', label: 'Spring', target: 'spring', path: '/health' },
]

/** Two small indicators in the top bar, refreshed every 20 seconds. */
export default function HealthDots() {
  const [state, setState] = useState({})

  useEffect(() => {
    let cancelled = false

    const run = async () => {
      const results = await Promise.all(CHECKS.map((check) => ping(check.target, check.path)))
      if (cancelled) return
      setState(Object.fromEntries(CHECKS.map((check, index) => [check.key, results[index]])))
    }

    run()
    const timer = setInterval(run, 20000)
    return () => {
      cancelled = true
      clearInterval(timer)
    }
  }, [])

  return (
    <div className="health">
      {CHECKS.map((check) => {
        const result = state[check.key]
        const css = !result ? 'checking' : result.ok ? 'up' : 'down'
        const title = !result ? 'checking…' : result.ok ? `up · ${result.ms} ms` : 'unreachable'
        return (
          <span key={check.key} className="health-item" title={`${check.label}: ${title}`}>
            <i className={`dot dot-${css}`} />
            {check.label}
          </span>
        )
      })}
    </div>
  )
}
