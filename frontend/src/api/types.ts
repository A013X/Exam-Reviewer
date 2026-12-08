// Types mirror the JSON returned by the Symfony API.

export type ExamSummary = {
  id: string
  title: string
  subject: string
  questionCount: number
  totalMarks: number
  createdAt: string
}

export type Question = {
  number: number
  prompt: string
  correctAnswer: string
  marks: number
}

export type Exam = ExamSummary & { questions: Question[] }

/** Answers keyed by question number, e.g. { "1": "Paris" } */
export type Answers = Record<string, string>

export type ExamResult = {
  submissionId: string
  studentId: string
  studentName: string | null
  className: string | null
  score: number
  maxScore: number
  percentage: number
  answers: Answers
  correctByQuestion: Record<string, boolean>
  submittedAt: string
}

export type ExamResults = {
  examId: string
  className: string | null
  statistics: {
    submissions: number
    averagePercentage: number | null
    highestPercentage: number | null
    lowestPercentage: number | null
    correctRateByQuestion: Record<string, number>
    hardestQuestion: number | null
  }
  results: ExamResult[]
}

export type Student = {
  id: string
  name: string
  className: string
}

export type StudentResults = Student & {
  averagePercentage: number | null
  results: {
    examId: string
    examTitle: string | null
    subject: string | null
    score: number
    maxScore: number
    percentage: number
    submittedAt: string
  }[]
}

export type Submission = {
  id: string
  score: number
  maxScore: number
  percentage: number
  correctByQuestion: Record<string, boolean>
}

export type NewQuestion = Omit<Question, 'number'>
