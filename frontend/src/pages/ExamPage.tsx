import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { api } from '../api/client'
import { useApi } from '../api/useApi'
import { ErrorMessage, Loading, Percentage } from '../components/Feedback'
import MarkStudentForm from '../components/MarkStudentForm'
import QuestionChart from '../components/QuestionChart'

export default function ExamPage() {
  const { id = '' } = useParams()
  const [className, setClassName] = useState('')

  const exam = useApi(() => api.getExam(id), [id])
  const students = useApi(api.listStudents, [])
  const results = useApi(() => api.getExamResults(id, className), [id, className])

  if (exam.loading) return <Loading />
  if (!exam.data) return <ErrorMessage message={exam.error} />

  const classes = [...new Set((students.data ?? []).map((s) => s.className))].sort()
  const markedIds = new Set(results.data?.results.map((r) => r.studentId))
  const stats = results.data?.statistics

  return (
    <section>
      <p className="muted">
        <Link to="/">Exams</Link> / {exam.data.subject}
      </p>
      <h1>{exam.data.title}</h1>

      <div className="grid">
        <div className="card">
          <h2>Questions</h2>
          <ol className="questions">
            {exam.data.questions.map((q) => (
              <li key={q.number}>
                {q.prompt} <span className="muted">→ {q.correctAnswer}</span>{' '}
                <span className="muted">
                  ({q.marks} mark{q.marks > 1 ? 's' : ''})
                </span>
              </li>
            ))}
          </ol>
        </div>

        <MarkStudentForm
          exam={exam.data}
          students={(students.data ?? []).filter((s) => !markedIds.has(s.id))}
          onMarked={results.reload}
        />
      </div>

      <div className="page-header">
        <h2>Results</h2>
        <label className="inline">
          Class
          <select value={className} onChange={(e) => setClassName(e.target.value)}>
            <option value="">All classes</option>
            {classes.map((c) => (
              <option key={c}>{c}</option>
            ))}
          </select>
        </label>
      </div>

      <ErrorMessage message={results.error} />

      {stats && (
        <>
          <div className="stats" data-testid="statistics">
            <div>
              <span className="label">Submissions</span>
              <strong>{stats.submissions}</strong>
            </div>
            <div>
              <span className="label">Average</span>
              <Percentage value={stats.averagePercentage} />
            </div>
            <div>
              <span className="label">Highest</span>
              <Percentage value={stats.highestPercentage} />
            </div>
            <div>
              <span className="label">Lowest</span>
              <Percentage value={stats.lowestPercentage} />
            </div>
          </div>

          {stats.submissions > 0 && (
            <div className="card">
              <h3>Students who got each question right</h3>
              <QuestionChart
                questions={exam.data.questions}
                correctRate={stats.correctRateByQuestion}
                hardest={stats.hardestQuestion}
              />
            </div>
          )}
        </>
      )}

      {results.data && results.data.results.length > 0 && (
        <table>
          <thead>
            <tr>
              <th>Student</th>
              <th>Class</th>
              <th>Score</th>
              <th>%</th>
              {exam.data.questions.map((q) => (
                <th key={q.number} title={q.prompt}>
                  Q{q.number}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {results.data.results.map((r) => (
              <tr key={r.submissionId}>
                <td>
                  <Link to={`/students/${r.studentId}`}>{r.studentName}</Link>
                </td>
                <td>{r.className}</td>
                <td>
                  {r.score} / {r.maxScore}
                </td>
                <td>
                  <Percentage value={r.percentage} />
                </td>
                {exam.data!.questions.map((q) => (
                  <td
                    key={q.number}
                    className={r.correctByQuestion[q.number] ? 'correct' : 'wrong'}
                    title={r.correctByQuestion[q.number] ? 'Correct' : `Expected: ${q.correctAnswer}`}
                  >
                    {r.answers[q.number] || '—'}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </section>
  )
}
