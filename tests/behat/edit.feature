@qtype @qtype_jigsaw @_file_upload @javascript
Feature: Create and edit jigsaw questions
  As a teacher
  In order to set jigsaw puzzles
  I need to add a picture and choose how it is cut

  The image editor itself is tested in local_imageeditor.

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
    And I am on the "Course 1" "core_question > course question bank" page logged in as teacher
    And I press "Create a new question ..."
    And I set the field "Jigsaw" to "1"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"

  Scenario: Create a jigsaw question and edit it again
    Given I set the field "Question name" to "Jigsaw 001"
    And I set the field "Question text" to "Put the picture back together"
    And I upload "question/type/jigsaw/tests/fixtures/picture.jpg" to image editor "1"
    And I press "Save" in image editor "1"
    And image editor "1" should show an image
    And I set the field "Description of the picture" to "A test picture"
    And I set the field "numrows" to "2"
    And I set the field "numcols" to "4"
    And I set the field "Rotate pieces" to "1"
    When I click on "#id_submitbutton" "css_element"
    Then I should see "Jigsaw 001"
    And I choose "Edit question" action for "Jigsaw 001" in the question bank
    And image editor "1" should show an image
    And the following fields match these values:
      | Description of the picture | A test picture |
      | numrows                    | 2              |
      | numcols                    | 4              |
      | Rotate pieces              | 1              |

  Scenario: The picture, its description and a sensible size are needed
    Given I set the field "Question name" to "Jigsaw 002"
    And I set the field "Question text" to "Put the picture back together"
    And I set the field "Description of the picture" to "A test picture"
    And I set the field "numrows" to "7"
    And I set the field "numcols" to "7"
    When I click on "#id_submitbutton" "css_element"
    Then I should see "Add a picture to cut into pieces."
    And I should see "A puzzle can have at most 36 pieces."

  Scenario: The preview shows how the picture will be cut
    Then I should see "Add a picture to see how it will be cut."
    And the jigsaw preview should show "9" pieces
    And I upload "question/type/jigsaw/tests/fixtures/picture.jpg" to image editor "1"
    And I press "Save" in image editor "1"
    And "//div[@data-region='jigsaw-preview']//*[local-name()='image']" "xpath_element" should exist
    And I should not see "Add a picture to see how it will be cut."
    And I set the field "numrows" to "2"
    And I set the field "numcols" to "4"
    And the jigsaw preview should show "8" pieces
    And I change the jigsaw shapes
    And I set the field "numrows" to "7"
    And I set the field "numcols" to "7"
    And I should see "A puzzle can have at most 36 pieces." in the "//div[@data-region='jigsaw-preview']" "xpath_element"
