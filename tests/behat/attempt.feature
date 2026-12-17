@qtype @qtype_jigsaw @javascript
Feature: Attempt and review jigsaw questions
  As a student
  In order to answer jigsaw questions
  I need to put the pieces in place with the keyboard or the mouse and see how I did

  Background:
    Given the following "users" exist:
      | username |
      | student  |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name   | course |
      | quiz     | Quiz 1 | C1     |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | Quiz 1    | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype  | name     | template     |
      | Test questions   | jigsaw | Jigsaw A | threebythree |
      | Test questions   | jigsaw | Jigsaw B | threebythree |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Jigsaw A | 1    |
      | Jigsaw B | 1    |

  @accessibility
  Scenario: Place pieces with the keyboard and by clicking a cell, in two questions on one page
    Given I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    When I move piece "5" in question "1" to row "2" column "2" using the keyboard
    And I focus on piece "9" in question "2"
    And I click on row "3" column "3" of the board in question "2"
    Then piece "5" in question "1" should be in place
    And piece "9" in question "2" should be in place
    And piece "5" in question "2" should not be in place
    And piece "9" in question "1" should not be in place
    And the "(//div[contains(@class, 'que') and contains(@class, 'jigsaw')])[1]//div[contains(@class, 'jigsaw-question')]" "xpath_element" should meet accessibility standards with "best-practice" extra tests

  Scenario: A piece in the wrong cell does not snap, and Reset puts the pieces back
    Given I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    When I move piece "1" in question "1" to row "3" column "3" using the keyboard
    Then piece "1" in question "1" should not be in place
    And I move piece "1" in question "1" to row "1" column "1" using the keyboard
    And piece "1" in question "1" should be in place
    And I click on "Reset" "button" in the "(//div[contains(@class, 'que') and contains(@class, 'jigsaw')])[1]" "xpath_element"
    And piece "1" in question "1" should not be in place

  Scenario: Pieces stay where they were left, and review marks each piece
    Given I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    And I move piece "5" in question "1" to row "2" column "2" using the keyboard
    And I move piece "1" in question "1" to row "2" column "3" using the keyboard
    When I follow "Finish attempt ..."
    And I press "Return to attempt"
    Then piece "5" in question "1" should be in place
    And I follow "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    And piece "5" in question "1" should be marked correct
    And piece "1" in question "1" should be marked incorrect
    And I should see "1 of 9 pieces placed correctly" in the "(//div[contains(@class, 'que') and contains(@class, 'jigsaw')])[1]" "xpath_element"
    And "(//div[contains(@class, 'que') and contains(@class, 'jigsaw')])[1]//*[@data-action='reset']" "xpath_element" should not exist
