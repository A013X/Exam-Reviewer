import type { Question } from '../api/types'

type Props = {
  questions: Question[]
  correctRate: Record<string, number>
  hardest: number | null
}

/** Simple horizontal bar chart made with CSS: no chart library needed. */
export default function QuestionChart({ questions, correctRate, hardest }: Props) {
  return (
    <ul className="chart">
      {questions.map((q) => {
        const rate = correctRate[q.number] ?? 0
        return (
          <li key={q.number}>
            <span className="chart-label" title={q.prompt}>
              Q{q.number}
              {q.number === hardest && <span className="tag">hardest</span>}
            </span>
            <span className="chart-track">
              <span className="chart-bar" style={{ width: `${rate}%` }} />
            </span>
            <span className="chart-value">{rate}%</span>
          </li>
        )
      })}
    </ul>
  )
}
