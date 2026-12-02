@mod @mod_mootyper @javascript
Feature: Development mootyper smoke test
  In order to complete mootyper entries
  As a teacher or student
  I need to make mootyper entries

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "activities" exist:
      | activity  | name                 | intro                      | course | section | idnumber |
      | mootyper  | Mootyper for testing | This mootyper introduction. | C1     | 1       | D001     |
    And the following "users" exist:
      | username | firstname | lastname | email            |
      | teacher1 | Terri     | Teacher  | teacher1@asd.com |
      | student1 | Owen      | Money    | student1@asd.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the bundled mootyper lesson "Lesson 01" is installed

  Scenario: A teacher sets up a mootyper exam
    When I am on the "Mootyper for testing" "mootyper activity" page logged in as "teacher1"
    Then I should see "Mootyper for testing"
    And I should see "This mootyper introduction."
    And I follow "Setup"
    # Mode and lesson changes reload the setup page, so wait for each reload.
    # Target the select directly; the field name "mode" also matches the "Edit mode" switch.
    And I set the field with xpath "//select[@id='mode']" to "Exam"
    And "exercise" "field" should exist
    And I set the field "lesson" to "Lesson 01"
    And "//select[@name='exercise']/option[contains(., 'Home row workout')]" "xpath_element" should exist
    And I set the field "timelimit" to "3"
    And I set the field "requiredgoal" to "95"
    And I set the field "requiredwpm" to "25"
    And I set the field "textalign" to "left"
    And I set the field "continuoustype" to "1"
    And I set the field "countmistypedspaces" to "1"
    And I set the field "countmistakes" to "1"
    And I set the field "showkeyboard" to "1"
    And I set the field "layout" to "English(USV5)"
    And I press "Confirm"
    And I should see "Mode = Exam"
    And I should see "Lesson name = Lesson 01"
    And I should see "Time limit (3:00)"
    And I should see "Required precision (95%)"
    And I should see "Required WPM (25)"
    And the current mootyper exercise snumber should be 1
    When I click on "#tb1" "css_element"
    And I type "fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj" in mootyper using simulated input
    Then mootyper progress should be complete
    When I click on "Continue" "button"
    Then I should see "Exam completed."
