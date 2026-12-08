Feature: Reading answers from a photo
  As a teacher
  I want to upload a photo of an exam paper
  So that I do not have to type every answer

  Scenario: The answers found are suggested, not saved
    Given there is an exam "Quiz" in "English" with these questions:
      | prompt          | answer | marks |
      | First question  | A      | 1     |
      | Second question | B      | 1     |
    When I upload a photo of the exam "Quiz"
    Then the response status should be 200
    And the response should contain:
      """
      {"answers": {"1": "A", "2": "A"}}
      """
    When I look at the results of "Quiz"
    Then there should be 0 results
