import { useEffect, useState } from 'react'

type State<T> = { data: T | null; error: string | null; loading: boolean }

/**
 * Loads data when the component mounts (or when `deps` change) and exposes
 * `reload` so a page can refresh after saving something.
 */
export function useApi<T>(load: () => Promise<T>, deps: unknown[]) {
  const [state, setState] = useState<State<T>>({ data: null, error: null, loading: true })
  const [version, setVersion] = useState(0)

  useEffect(() => {
    let cancelled = false // ignore answers that arrive after the page changed
    load()
      .then((data) => !cancelled && setState({ data, error: null, loading: false }))
      .catch((e: Error) => !cancelled && setState({ data: null, error: e.message, loading: false }))
    return () => {
      cancelled = true
    }
  }, [...deps, version]) // eslint-disable-line react-hooks/exhaustive-deps

  return { ...state, reload: () => setVersion((v) => v + 1) }
}
