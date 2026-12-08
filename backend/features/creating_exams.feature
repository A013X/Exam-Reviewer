Feature: Creating exams
  As a teacher
  I want to create exams with their correct answers
  So that they can be marked later

  Scenario: Creating a valid exam
    When I create an exam "Times tables" in "Maths" with these questions:
      | prompt | answer | marks |
      | 2 x 3  | 6      | 1     |
      | 7 x 8  | 56     | 1     |
    Then the response status should be 201

  Scenario: Every question needs a correct answer and at least one mark
    When I create an exam "Times tables" in "Maths" with these questions:
      | prompt | answer | marks |
      | 2 x 3  |        | 0     |
    Then the response status should be 422
    And the error should say "The request is not valid"
