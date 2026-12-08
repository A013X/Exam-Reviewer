import { useState, type FormEvent } from 'react'
import { useNavigate } from 'react-router'
import { ApiError, api } from '../api/client'
import type { NewQuestion } from '../api/types'
import { ErrorMessage } from '../components/Feedback'

const emptyQuestion: NewQuestion = { prompt: '', correctAnswer: '', marks: 1 }

export default function NewExamPage() {
  const navigate = useNavigate()
  const [title, setTitle] = useState('')
  const [subject, setSubject] = useState('')
  const [questions, setQuestions] = useState<NewQuestion[]>([{ ...emptyQuestion }])
  const [error, setError] = useState<string | null>(null)
  const [saving, setSaving] = useState(false)

  function updateQuestion(index: number, change: Partial<NewQuestion>) {
    setQuestions((qs) => qs.map((q, i) => (i === index ? { ...q, ...change } : q)))
  }

  async function handleSubmit(event: FormEvent) {
    event.preventDefault()
    setSaving(true)
    setError(null)
    try {
      const { id } = await api.createExam({ title, subject, questions })
      navigate(`/exams/${id}`)
    } catch (e) {
      const violations = e instanceof ApiError ? Object.values(e.violations) : []
      setError([(e as Error).message, ...violations].join(' '))
      setSaving(false)
    }
  }

  return (
    <section>
      <h1>New exam</h1>
      <form onSubmit={handleSubmit} className="card">
        <div className="row">
          <label>
            Title
            <input value={title} onChange={(e) => setTitle(e.target.value)} required />
          </label>
          <label>
            Subject
            <input value={subject} onChange={(e) => setSubject(e.target.value)} required />
          </label>
        </div>

        <h2>Questions</h2>
        {questions.map((question, index) => (
          <fieldset key={index} className="question-row">
            <legend>Question {index + 1}</legend>
            <label className="grow">
              Prompt
              <input
                aria-label={`Prompt ${index + 1}`}
                value={question.prompt}
                onChange={(e) => updateQuestion(index, { prompt: e.target.value })}
                required
              />
            </label>
            <label>
              Correct answer
              <input
                aria-label={`Correct answer ${index + 1}`}
                value={question.correctAnswer}
                onChange={(e) => updateQuestion(index, { correctAnswer: e.target.value })}
                required
              />
            </label>
            <label className="narrow">
              Marks
              <input
                aria-label={`Marks ${index + 1}`}
                type="number"
                min={1}
                value={question.marks}
                onChange={(e) => updateQuestion(index, { marks: Number(e.target.value) })}
              />
            </label>
            {questions.length > 1 && (
              <button
                type="button"
                className="link"
                onClick={() => setQuestions((qs) => qs.filter((_, i) => i !== index))}
              >
                Remove
              </button>
            )}
          </fieldset>
        ))}

        <button
          type="button"
          className="secondary"
          onClick={() => setQuestions((qs) => [...qs, { ...emptyQuestion }])}
        >
          Add question
        </button>

        <ErrorMessage message={error} />

        <div className="actions">
          <button type="submit" disabled={saving}>
            {saving ? 'Saving…' : 'Create exam'}
          </button>
        </div>
      </form>
    </section>
  )
}
