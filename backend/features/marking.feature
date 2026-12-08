Feature: Marking exams
  In order to save time marking
  As a teacher
  I want the platform to mark my students' answers for me

  Background:
    Given there is an exam "European capitals" in "Geography" with these questions:
      | prompt               | answer | marks |
      | Capital of France?   | Paris  | 1     |
      | Capital of Spain?    | Madrid | 1     |
      | Capital of Portugal? | Lisbon | 2     |
    And the student "Ana García" is in class "Year 9A"

  Scenario: Answers are marked automatically
    When I enter the answers of "Ana García" for "European capitals":
      | question | answer |
      | 1        | paris  |
      | 2        | Rome   |
      | 3        | Lisbon |
    Then "Ana García" should have scored 3 out of 4

  Scenario: A student cannot get two results for the same exam
    Given "Ana García" answered "European capitals" with:
      | question | answer |
      | 1        | Paris  |
    When I enter the answers of "Ana García" for "European capitals":
      | question | answer |
      | 1        | Paris  |
      | 2        | Madrid |
    Then the response status should be 409
    And the error should say "Ana García already has a result"

  Scenario: Answers to questions that are not in the exam are rejected
    When I enter the answers of "Ana García" for "European capitals":
      | question | answer |
      | 4        | Berlin |
    Then the response status should be 422
    And the error should say "has no question 4"
