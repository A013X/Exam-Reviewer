import type {
  Answers,
  Exam,
  ExamResults,
  ExamSummary,
  NewQuestion,
  Student,
  StudentResults,
  Submission,
} from './types'

/** Error returned by the API, with the message the backend wrote for the user. */
export class ApiError extends Error {
  readonly status: number
  readonly violations: Record<string, string>

  constructor(status: number, message: string, violations: Record<string, string> = {}) {
    super(message)
    this.status = status
    this.violations = violations
  }
}

async function request<T>(path: string, init?: RequestInit): Promise<T> {
  const response = await fetch(`/api${path}`, init)
  const body = await response.json().catch(() => null)

  if (!response.ok) {
    throw new ApiError(response.status, body?.error ?? 'Something went wrong.', body?.violations)
  }

  return body as T
}

function postJson<T>(path: string, data: unknown): Promise<T> {
  return request<T>(path, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  })
}

export const api = {
  listExams: () => request<ExamSummary[]>('/exams'),
  getExam: (id: string) => request<Exam>(`/exams/${id}`),
  createExam: (exam: { title: string; subject: string; questions: NewQuestion[] }) =>
    postJson<{ id: string }>('/exams', exam),
  getExamResults: (id: string, className?: string) =>
    request<ExamResults>(
      `/exams/${id}/results${className ? `?className=${encodeURIComponent(className)}` : ''}`,
    ),
  submitAnswers: (examId: string, studentId: string, answers: Answers) =>
    postJson<Submission>(`/exams/${examId}/submissions`, { studentId, answers }),
  extractAnswers: (examId: string, photo: File) => {
    const form = new FormData()
    form.append('photo', photo)
    return request<{ answers: Answers }>(`/exams/${examId}/extract-answers`, {
      method: 'POST',
      body: form,
    })
  },

  listStudents: () => request<Student[]>('/students'),
  registerStudent: (student: { name: string; className: string }) =>
    postJson<{ id: string }>('/students', student),
  getStudentResults: (id: string) => request<StudentResults>(`/students/${id}/results`),
}
