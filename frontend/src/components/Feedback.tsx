export function Loading() {
  return <p className="muted">Loading…</p>
}

export function ErrorMessage({ message }: { message: string | null }) {
  if (!message) return null
  return (
    <p className="error" role="alert">
      {message}
    </p>
  )
}

export function Percentage({ value }: { value: number | null }) {
  if (value === null) return <span className="muted">–</span>
  const level = value >= 70 ? 'good' : value >= 40 ? 'ok' : 'low'
  return <span className={`badge ${level}`}>{value}%</span>
}
