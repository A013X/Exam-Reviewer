# Architecture decisions

Short notes on why the code looks the way it does. Each one is a trade-off,
not the only right answer.

## 1. Hexagonal architecture (ports and adapters)

The code is split into three layers, and dependencies only point inwards:

- **Domain**: the business rules. Plain PHP classes with no framework code.
- **Application**: one class per use case. It loads domain objects, asks them
  to do the work and saves them. It has no business rules of its own.
- **Infrastructure**: everything that talks to the outside world: HTTP
  controllers, SQL, the Claude API, console commands.

The domain declares the interfaces it needs (`ExamRepository`,
`StudentRepository`, `SubmissionRepository`) and the application declares
`AnswerExtractor`. These are the **ports**. Infrastructure provides the
**adapters** that implement them. The wiring is in `config/services.yaml`.

**Why:** the rules that matter most (how an exam is marked) can be tested in
milliseconds without a database, and an adapter can be replaced without
touching them. The unit tests use in-memory repositories, and the Behat and
Playwright tests use a fake `AnswerExtractor`, through the same ports.

**Cost:** more files and interfaces than a classic Symfony app. For a project
this size it is more than strictly needed, but it is the structure that pays
off as an application grows.

## 2. Aggregates

There are three aggregates, each saved on its own:

- **Exam** (root) with its **Questions** (value objects). The Exam marks a set
  of answers, so the marking rules live next to the data they use.
- **Student**.
- **Submission**: the answers a student gave in an exam, with the score already
  calculated. It references the Exam and the Student **by id**, never by holding
  the objects.

Objects can never be in an invalid state: constructors check the rules (an exam
needs at least one question, a question is worth at least one mark, question
numbers are unique...) and throw a `DomainException` if they are broken.

**Why is the score stored and not recalculated?** A result is a record of what
happened. If the exam were edited later, past results should not change silently.

## 3. A rule that crosses aggregates: one result per student and exam

A single `Submission` cannot know whether another one exists, so the check is
in the `SubmitAnswersHandler` use case. PostgreSQL also has a `UNIQUE (exam_id,
student_id)` constraint, which protects the rule if two requests arrive at the
same time.

## 4. Doctrine DBAL instead of the ORM

Repositories write plain SQL through Doctrine DBAL and map rows to domain
objects by hand.

**Why:** domain classes stay free of mapping annotations, every query is visible
and easy to explain, and PostgreSQL features (JSONB, `ON CONFLICT`) are used
directly. Questions are stored as JSONB inside the exam row because they are
always read and written with their exam.

**Cost:** more mapping code. With a bigger model, Doctrine ORM with XML mapping
(which also keeps entities clean) would save work, at the price of more "magic".

## 5. Commands and queries are separated (light CQRS)

Write operations go through use cases that return little (an id or the marked
submission). Screens read through `ExamQueries` and `StudentQueries`, which
return plain arrays shaped for the API.

**Why:** a screen can show more data without adding getters or rules to the
domain just for display.

## 6. Validation in two places, on purpose

- **Request DTOs** (`#[MapRequestPayload]` + Symfony Validator) check the shape
  of the input: required fields, types, lengths. They return `422` with one
  message per field, which the form shows to the user.
- **The domain** checks business rules, whatever the entry point (HTTP, console
  command or a test).

## 7. Errors

Controllers do not catch exceptions. `ExceptionToJsonSubscriber` turns them into
JSON in one place: `NotFound` → 404, `AlreadySubmitted` → 409, other domain
errors → 422, AI failures → 503.

## 8. AI: reading answers from a photo

`ExtractAnswersHandler` sends the photo and the list of questions to an
`AnswerExtractor`. The production adapter, `ClaudeAnswerExtractor`, uses the
official Anthropic PHP SDK with:

- **Vision**: the image is sent as base64 in the message.
- **Structured outputs**: a JSON schema forces the reply to be a list of
  `{questionNumber, answer}`, so there is no fragile text parsing.
- **Clear instructions**: copy what the student wrote, never correct it, and
  leave out blank or unreadable answers.

**Human in the loop:** the extracted answers are **not saved**. They pre-fill
the form and the teacher reviews them before pressing "Mark". Handwriting
recognition can be wrong, and a wrong mark for a child is worse than an extra
click.

If `ANTHROPIC_API_KEY` is not set, `NotConfiguredAnswerExtractor` is used and the
UI explains that the feature is off. Tests use `FakeAnswerExtractor`, so they
never call a paid API.

## 9. Identifiers

Ids are UUID v7, generated in the domain. An object is complete from the moment
it is created, before it is saved, and v7 UUIDs are ordered by time, which
keeps database indexes efficient.

## 10. Testing strategy

| Level      | Tool       | Speed  | Confidence it gives                                   |
|------------|------------|--------|-------------------------------------------------------|
| Unit       | PHPUnit    | ms     | Business rules and use cases are right                |
| Acceptance | Behat      | < 1 s  | The API does what a teacher needs, with a real DB      |
| End to end | Playwright | ~ 3 s  | The pieces work together in a real browser            |

Behat scenarios are written in the teacher's language ("Given there is an exam…
When I enter the answers of Ana…") so they also document the behaviour.

## 11. Front end

- A small typed API client (`src/api/client.ts`) is the only place that knows
  URLs. Types mirror the JSON returned by the API.
- A `useApi` hook handles loading, errors and reloads, and ignores answers that
  arrive after the user has left the page.
- No UI library: plain CSS, and a bar chart made with CSS widths. Fewer
  dependencies to explain and to update.
- In development, Vite forwards `/api` to Symfony, so there is no CORS setup.
