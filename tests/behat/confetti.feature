@qtype @qtype_jigsaw @local_confetti @javascript
Feature: Confetti for a finished jigsaw
  These scenarios need the Confetti plugin (local_confetti).

  As a student
  In order to feel good about finishing a puzzle
  I want to see confetti when I put every piece in place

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
      | activity | name   | course | preferredbehaviour |
      | quiz     | Quiz 1 | C1     | interactive        |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | Quiz 1    | Test questions |

  Scenario Outline: Confetti is thrown when the puzzle is finished, if the question has it
    Given the following "questions" exist:
      | questioncategory | qtype  | name   | template     | numrows | numcols | confetti   |
      | Test questions   | jigsaw | Jigsaw | threebythree | 2       | 2       | <confetti> |
    And quiz "Quiz 1" contains the following questions:
      | question | page |
      | Jigsaw   | 1    |
    And I am on the "Quiz 1" "mod_quiz > View" page logged in as "student"
    And I press "Attempt quiz"
    When I move piece "1" in question "1" to row "1" column "1" using the keyboard
    And I move piece "2" in question "1" to row "1" column "2" using the keyboard
    And I move piece "3" in question "1" to row "2" column "1" using the keyboard
    And I move piece "4" in question "1" to row "2" column "2" using the keyboard
    And I press "Check"
    Then piece "4" in question "1" should be marked correct
    And "body > canvas" "css_element" <exists>

    Examples:
      | confetti | exists           |
      | snow     | should exist     |
      |          | should not exist |

  Scenario: A teacher picks the confetti for a question and previews it
    Given the following "questions" exist:
      | questioncategory | qtype  | name   | template     |
      | Test questions   | jigsaw | Jigsaw | threebythree |
    And I am on the "Jigsaw" "core_question > edit" page logged in as "admin"
    Then the field "Throw confetti" matches value "No confetti"
    And "Confetti text" "field" should not be visible
    When I set the field "Throw confetti" to "Text"
    Then "Confetti text" "field" should be visible
    When I set the field "Confetti text" to "Ho ho ho"
    And I press "Show Preview"
    Then "body > canvas" "css_element" should exist
    When I set the field "Throw confetti" to "No confetti"
    Then "Show Preview" "button" should not be visible
    When I set the field "Throw confetti" to "Snow"
    And I press "id_submitbutton"
    And I choose "Edit question" action for "Jigsaw" in the question bank
    Then the field "Throw confetti" matches value "Snow"
