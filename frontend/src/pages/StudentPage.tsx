import { Link, useParams } from 'react-router'
import { api } from '../api/client'
import { useApi } from '../api/useApi'
import { ErrorMessage, Loading, Percentage } from '../components/Feedback'

export default function StudentPage() {
  const { id = '' } = useParams()
  const { data: student, error, loading } = useApi(() => api.getStudentResults(id), [id])

  if (loading) return <Loading />
  if (!student) return <ErrorMessage message={error} />

  return (
    <section>
      <p className="muted">
        <Link to="/students">Students</Link> / {student.className}
      </p>
      <h1>{student.name}</h1>
      <p>
        Average across exams: <Percentage value={student.averagePercentage} />
      </p>

      {student.results.length === 0 ? (
        <p className="muted">No results yet.</p>
      ) : (
        <table>
          <thead>
            <tr>
              <th>Exam</th>
              <th>Subject</th>
              <th>Score</th>
              <th>%</th>
            </tr>
          </thead>
          <tbody>
            {student.results.map((r) => (
              <tr key={r.examId}>
                <td>
                  <Link to={`/exams/${r.examId}`}>{r.examTitle}</Link>
                </td>
                <td>{r.subject}</td>
                <td>
                  {r.score} / {r.maxScore}
                </td>
                <td>
                  <Percentage value={r.percentage} />
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </section>
  )
}
