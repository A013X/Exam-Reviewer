import { useState, type FormEvent } from 'react'
import { Link } from 'react-router'
import { api } from '../api/client'
import { useApi } from '../api/useApi'
import { ErrorMessage, Loading } from '../components/Feedback'

export default function StudentsPage() {
  const { data: students, error, loading, reload } = useApi(api.listStudents, [])
  const [name, setName] = useState('')
  const [className, setClassName] = useState('')
  const [formError, setFormError] = useState<string | null>(null)

  async function handleSubmit(event: FormEvent) {
    event.preventDefault()
    setFormError(null)
    try {
      await api.registerStudent({ name, className })
      setName('')
      reload()
    } catch (e) {
      setFormError((e as Error).message)
    }
  }

  return (
    <section>
      <h1>Students</h1>

      <form className="card row" onSubmit={handleSubmit} aria-label="Add a student">
        <label className="grow">
          Name
          <input value={name} onChange={(e) => setName(e.target.value)} required />
        </label>
        <label>
          Class
          <input
            value={className}
            onChange={(e) => setClassName(e.target.value)}
            placeholder="Year 9A"
            required
          />
        </label>
        <button type="submit">Add student</button>
        <ErrorMessage message={formError} />
      </form>

      {loading && <Loading />}
      <ErrorMessage message={error} />

      {students && students.length > 0 && (
        <table>
          <thead>
            <tr>
              <th>Name</th>
              <th>Class</th>
            </tr>
          </thead>
          <tbody>
            {students.map((s) => (
              <tr key={s.id}>
                <td>
                  <Link to={`/students/${s.id}`}>{s.name}</Link>
                </td>
                <td>{s.className}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </section>
  )
}
