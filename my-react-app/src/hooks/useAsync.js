import { useCallback, useEffect, useState } from 'react'

/**
 * Runs an async loader whenever `deps` change. Keeps the previous data while reloading.
 * Returns { data, error, loading, reload }.
 */
export function useAsync(loader, deps) {
  const [state, setState] = useState({ data: null, error: null, loading: true })
  const [tick, setTick] = useState(0)

  useEffect(() => {
    let cancelled = false
    setState((current) => ({ ...current, loading: true, error: null }))

    loader()
      .then((data) => {
        if (!cancelled) setState({ data, error: null, loading: false })
      })
      .catch((error) => {
        if (!cancelled) setState((current) => ({ data: current.data, error, loading: false }))
      })

    return () => {
      cancelled = true
    }
    // `loader` is intentionally excluded: callers pass an inline function and list the real inputs in `deps`.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [...deps, tick])

  const reload = useCallback(() => setTick((value) => value + 1), [])

  return { ...state, reload }
}
