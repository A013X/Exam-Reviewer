# Exam Reviewer

A small assessment platform for schools: teachers create exams, mark their
students' answers (typed in, or read from a photo of the paper with AI) and
see how each class did, question by question.

I built it as a portfolio project to practise the stack used by teams that
build education software: **Symfony with hexagonal architecture and DDD,
PostgreSQL, React with TypeScript, and automated tests at every level**.

![CI](https://github.com/A013X/Exam-Reviewer/actions/workflows/ci.yml/badge.svg)

## Features

- **Exams**: create an exam with questions, correct answers and marks.
- **Students**: register students in classes (for example "Year 9A").
- **Automatic marking**: answers are compared with the correct ones, ignoring
  capital letters and extra spaces. A student can only be marked once per exam.
- **AI-assisted entry**: upload a photo of an exam paper and Claude reads the
  student's handwritten answers. They are only a suggestion: the teacher checks
  and corrects them before marking.
- **Analytics**: average, highest and lowest score per exam, filtered by class,
  the percentage of students who got each question right, and the hardest
  question. Each student has a page with all their results.

## Tech stack

| Layer      | Technology                                                        |
|------------|-------------------------------------------------------------------|
| Back end   | PHP 8.3+, Symfony 7.4 LTS, Doctrine DBAL, Doctrine Migrations     |
| Database   | PostgreSQL 16 (JSONB columns for questions and answers)           |
| Front end  | React 19, TypeScript, Vite, React Router                          |
| AI         | Claude API (vision + structured outputs) via the official PHP SDK |
| Tests      | PHPUnit, Behat, Playwright                                        |
| Tooling    | Docker Compose, GitHub Actions                                    |

## Architecture in one picture

```
            ┌──────────────── Infrastructure (adapters) ────────────────┐
 HTTP  ───▶ │ Controllers ─┐                         ┌─ DBAL repositories │ ───▶ PostgreSQL
 CLI   ───▶ │ Seed command ┤   ┌─── Application ───┐ │                    │
            │              └──▶│ Use cases, queries │─┤─ Claude extractor  │ ───▶ Claude API
            │                  │   ┌── Domain ──┐   │ │                    │
            │                  │   │ Exam       │   │ └────────────────────┘
            │                  │   │ Student    │   │
            │                  │   │ Submission │   │
            │                  │   └────────────┘   │
            │                  └────────────────────┘
            └────────────────────────────────────────────────────────────┘
          Dependencies always point inwards: the domain knows nothing about
          Symfony, HTTP, SQL or AI.
```

The reasons behind each decision are in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

```
backend/src/Assessment/
├── Domain/           # Business rules: Exam, Question, Student, Submission, ExamStatistics
│                     # + repository interfaces (ports)
├── Application/      # Use cases: CreateExam, RegisterStudent, SubmitAnswers, ExtractAnswers
│                     # + read-side queries and the AnswerExtractor port
└── Infrastructure/   # Adapters: HTTP controllers, PostgreSQL repositories, Claude, CLI
frontend/src/         # React app: pages, components and a typed API client
```

## Running it

### With Docker

```bash
docker compose up --build
docker compose exec backend php bin/console app:seed-demo   # optional demo data
```

Then open <http://localhost:5173>. The API is on <http://localhost:8000/api/exams>.
The code is copied into the images, so after changing it run `docker compose up --build` again.

To enable reading answers from photos, create a `.env` file next to
`compose.yaml` with `ANTHROPIC_API_KEY=...` before starting. Without a key the
rest of the app works normally and the photo option explains that it is off.

### Without Docker

You need PHP 8.3+ (with `pdo_pgsql`), Composer, Node 22 and PostgreSQL 16.

```bash
# Back end
cd backend
composer install
# Point DATABASE_URL to your PostgreSQL in backend/.env.local, then:
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php bin/console app:seed-demo
php -S 127.0.0.1:8000 -t public

# Front end (in another terminal)
cd frontend
npm install
npm run dev
```

## Tests

```bash
cd backend
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate --env=test -n
vendor/bin/phpunit   # unit tests: domain rules and use cases, no database
vendor/bin/behat     # feature scenarios against the real API and database

cd ../frontend
npx playwright install chromium
npm run test:e2e     # a real browser goes through the whole teacher journey
```

| Level         | Tool       | What it checks                                                   |
|---------------|------------|------------------------------------------------------------------|
| Unit          | PHPUnit    | Marking rules, validation, statistics, use cases (in-memory)     |
| Acceptance    | Behat      | API behaviour written as teacher scenarios, with PostgreSQL     |
| End to end    | Playwright | Create exam → add student → read photo → mark → see statistics   |

All three run on every push with GitHub Actions. The AI is replaced by a fake
in tests, so they are fast, free and deterministic.

## API

| Method | Path                               | Description                                   |
|--------|------------------------------------|-----------------------------------------------|
| GET    | `/api/exams`                       | List exams                                    |
| POST   | `/api/exams`                       | Create an exam                                |
| GET    | `/api/exams/{id}`                  | Exam with its questions                       |
| GET    | `/api/exams/{id}/results`          | Results and statistics (`?className=Year 9A`) |
| POST   | `/api/exams/{id}/submissions`      | Mark a student's answers                      |
| POST   | `/api/exams/{id}/extract-answers`  | Read answers from a photo (`photo` field)     |
| GET    | `/api/students`                    | List students                                 |
| POST   | `/api/students`                    | Register a student                            |
| GET    | `/api/students/{id}/results`       | A student's results                           |

Example:

```bash
curl -X POST localhost:8000/api/exams -H 'Content-Type: application/json' -d '{
  "title": "European capitals", "subject": "Geography",
  "questions": [{"prompt": "Capital of France?", "correctAnswer": "Paris", "marks": 1}]
}'
```

Errors always come back as JSON: `404` when something does not exist, `409`
when a student already has a result, `422` when a rule is broken.

## What I would do next

- Authentication, so each teacher only sees their own classes.
- Questions with more than one accepted answer, and partial marks.
- Let the teacher override a mark by hand, keeping a history of changes.
- Process photos in the background with Symfony Messenger, so a whole class
  can be uploaded at once.
- Move statistics to SQL if exams ever have thousands of submissions.
