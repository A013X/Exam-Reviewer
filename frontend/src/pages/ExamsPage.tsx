import { Link } from 'react-router'
import { api } from '../api/client'
import { useApi } from '../api/useApi'
import { ErrorMessage, Loading } from '../components/Feedback'

export default function ExamsPage() {
  const { data: exams, error, loading } = useApi(api.listExams, [])

  return (
    <section>
      <div className="page-header">
        <h1>Exams</h1>
        <Link className="button" to="/exams/new">
          New exam
        </Link>
      </div>

      {loading && <Loading />}
      <ErrorMessage message={error} />

      {exams && exams.length === 0 && <p className="muted">No exams yet. Create the first one.</p>}

      {exams && exams.length > 0 && (
        <table>
          <thead>
            <tr>
              <th>Title</th>
              <th>Subject</th>
              <th>Questions</th>
              <th>Marks</th>
            </tr>
          </thead>
          <tbody>
            {exams.map((exam) => (
              <tr key={exam.id}>
                <td>
                  <Link to={`/exams/${exam.id}`}>{exam.title}</Link>
                </td>
                <td>{exam.subject}</td>
                <td>{exam.questionCount}</td>
                <td>{exam.totalMarks}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </section>
  )
}
