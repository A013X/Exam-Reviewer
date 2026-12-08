import { NavLink, Route, Routes } from 'react-router'
import ExamPage from './pages/ExamPage'
import ExamsPage from './pages/ExamsPage'
import NewExamPage from './pages/NewExamPage'
import StudentPage from './pages/StudentPage'
import StudentsPage from './pages/StudentsPage'

export default function App() {
  return (
    <>
      <header className="topbar">
        <span className="brand">Exam Reviewer</span>
        <nav>
          <NavLink to="/" end>
            Exams
          </NavLink>
          <NavLink to="/students">Students</NavLink>
        </nav>
      </header>
      <main>
        <Routes>
          <Route path="/" element={<ExamsPage />} />
          <Route path="/exams/new" element={<NewExamPage />} />
          <Route path="/exams/:id" element={<ExamPage />} />
          <Route path="/students" element={<StudentsPage />} />
          <Route path="/students/:id" element={<StudentPage />} />
        </Routes>
      </main>
    </>
  )
}
