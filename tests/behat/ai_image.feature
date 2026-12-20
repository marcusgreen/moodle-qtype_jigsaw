@qtype @qtype_jigsaw @javascript
Feature: Generating the picture with AI in the jigsaw question form
  As a site administrator
  In order to choose whether teachers can generate jigsaw pictures with AI
  I need the AI row to appear only when it is turned on, and to see why it is missing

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
    And the following "activities" exist:
      | activity | name   | course |
      | quiz     | Quiz 1 | C1     |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | Quiz 1    | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype  | name   | template     |
      | Test questions   | jigsaw | Jigsaw | threebythree |

  Scenario: Nothing is shown unless AI pictures are turned on for jigsaw questions
    Given the following config values are set as admin:
      | config          | value | plugin            |
      | aigenerateimage | 1     | local_imageeditor |
    When I am on the "Jigsaw" "core_question > edit" page logged in as "admin"
    Then I should not see "Generate the picture with AI"
    And "#id_aigenerate" "css_element" should not exist

  Scenario: With no AI provider, only admins are told why there is no AI row
    Given the following config values are set as admin:
      | config          | value | plugin            |
      | aiimage         | 1     | qtype_jigsaw      |
      | aigenerateimage | 1     | local_imageeditor |
    When I am on the "Jigsaw" "core_question > edit" page logged in as "admin"
    Then I should see "no AI provider is enabled for image generation"
    And I should see "Only site administrators see this."
    And "#id_aigenerate" "css_element" should not exist
    And I log out
    When I am on the "Jigsaw" "core_question > edit" page logged in as "teacher"
    Then I should not see "no AI provider is enabled for image generation"
    And I should not see "Generate the picture with AI"

  Scenario: Admins are told when the image editor does not allow AI images
    Given the following config values are set as admin:
      | config  | value | plugin       |
      | aiimage | 1     | qtype_jigsaw |
    When I am on the "Jigsaw" "core_question > edit" page logged in as "admin"
    Then I should see "generating images is turned off in the"
    And "#id_aigenerate" "css_element" should not exist
