Feature: Analysing results
  As a teacher
  I want to see how my classes did
  So that I know what to go over again

  Background:
    Given there is an exam "Times tables" in "Maths" with these questions:
      | prompt | answer | marks |
      | 2 x 3  | 6      | 1     |
      | 7 x 8  | 56     | 1     |
    And the student "Ana García" is in class "Year 9A"
    And the student "Tom Smith" is in class "Year 9A"
    And the student "Lucía Pérez" is in class "Year 9B"
    And "Ana García" answered "Times tables" with:
      | question | answer |
      | 1        | 6      |
      | 2        | 56     |
    And "Tom Smith" answered "Times tables" with:
      | question | answer |
      | 1        | 6      |
      | 2        | 54     |
    And "Lucía Pérez" answered "Times tables" with:
      | question | answer |
      | 1        | 5      |
      | 2        | 54     |

  Scenario: Statistics for the whole year group
    When I look at the results of "Times tables"
    Then there should be 3 results
    And the class average should be 50%
    And the hardest question should be number 2

  Scenario: Statistics for one class
    When I look at the results of "Times tables" for class "Year 9A"
    Then there should be 2 results
    And the class average should be 75%

  Scenario: A student's results across exams
    When I look at the results of the student "Tom Smith"
    Then the student average should be 50%
