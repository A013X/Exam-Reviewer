import { useState, type ChangeEvent, type FormEvent } from 'react'
import { api } from '../api/client'
import type { Answers, Exam, Student, Submission } from '../api/types'
import { ErrorMessage, Percentage } from './Feedback'

type Props = {
  exam: Exam
  students: Student[]
  onMarked: () => void
}

/**
 * The teacher picks a student and types their answers, or uploads a photo of
 * the paper so the AI fills the answers in. The teacher always reviews them
 * before pressing "Mark".
 */
export default function MarkStudentForm({ exam, students, onMarked }: Props) {
  const [studentId, setStudentId] = useState('')
  const [answers, setAnswers] = useState<Answers>({})
  const [readingPhoto, setReadingPhoto] = useState(false)
  const [photoNote, setPhotoNote] = useState<string | null>(null)
  const [error, setError] = useState<string | null>(null)
  const [lastResult, setLastResult] = useState<Submission | null>(null)

  async function handlePhoto(event: ChangeEvent<HTMLInputElement>) {
    const file = event.target.files?.[0]
    if (!file) return
    setReadingPhoto(true)
    setError(null)
    setPhotoNote(null)
    try {
      const result = await api.extractAnswers(exam.id, file)
      setAnswers((current) => ({ ...current, ...result.answers }))
      setPhotoNote(
        `Found ${Object.keys(result.answers).length} answer(s). Please check them before marking.`,
      )
    } catch (e) {
      setError((e as Error).message)
    } finally {
      setReadingPhoto(false)
      event.target.value = ''
    }
  }

  async function handleSubmit(event: FormEvent) {
    event.preventDefault()
    setError(null)
    try {
      setLastResult(await api.submitAnswers(exam.id, studentId, answers))
      setStudentId('')
      setAnswers({})
      setPhotoNote(null)
      onMarked()
    } catch (e) {
      setError((e as Error).message)
    }
  }

  return (
    <form className="card" onSubmit={handleSubmit} aria-label="Mark a student">
      <h2>Mark a student</h2>

      {students.length === 0 ? (
        <p className="muted">Every student already has a result. Add students on the Students page.</p>
      ) : (
        <>
          <label>
            Student
            <select value={studentId} onChange={(e) => setStudentId(e.target.value)} required>
              <option value="">Choose a student…</option>
              {students.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name} ({s.className})
                </option>
              ))}
            </select>
          </label>

          <label className="upload">
            {readingPhoto ? 'Reading photo…' : 'Fill in from a photo (AI)'}
            <input
              type="file"
              accept="image/jpeg,image/png,image/webp,image/gif"
              onChange={handlePhoto}
              disabled={readingPhoto}
            />
          </label>
          {photoNote && <p className="note">{photoNote}</p>}

          {exam.questions.map((q) => (
            <label key={q.number}>
              {q.number}. {q.prompt}
              <input
                aria-label={`Answer ${q.number}`}
                value={answers[q.number] ?? ''}
                onChange={(e) => setAnswers({ ...answers, [q.number]: e.target.value })}
              />
            </label>
          ))}

          <div className="actions">
            <button type="submit">Mark</button>
          </div>
        </>
      )}

      <ErrorMessage message={error} />

      {lastResult && (
        <p className="success" role="status">
          Marked: {lastResult.score} / {lastResult.maxScore} <Percentage value={lastResult.percentage} />
        </p>
      )}
    </form>
  )
}
