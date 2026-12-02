@mod @mod_mootyper @javascript
Feature: Teacher can setup mootyper
  In order to complete mootyper lessons
  As a teacher
  I need to set up a mootyper activity

  Scenario: A teacher creates a mootyper activity
    # Teacher 1 adds mootyper activity.
    Given the following "courses" exist:
      | fullname | shortname | category | groupmode |
      | Course 1 | C1 | 0 | 1 |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | teacher1 | Teacher | 1 | teacher1@example.com |
      | student1 | Student | 1 | student1@example.com |
    And the following "course enrolments" exist:
      | user | course | role |
      | teacher1 | C1 | editingteacher |
      | student1 | C1 | student |
    And the bundled mootyper lesson "Lesson 01" is installed
    And I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    And I add a "mootyper" activity to course "Course 1" section "1" and I fill the form with:
      | Name                       | MooTyper Name          |
      | Description                | A mootyper for testing |
      | isexam                     | Practice               |
      | Lesson name                | Lesson 01              |
      | Required precision         | 95                     |
      | Continuous typing          | Yes                    |
      | Count mistyped spaces      | Yes                    |
      | Show keyboard              | Yes                    |
      | Keyboard layout            | English(USV5)          |
    And I am on the "MooTyper Name" "mootyper activity" page
    And I should see "Mode = Practice"
    And I should see "Lesson name = Lesson 01"
    And I should see "Required precision (95%)"
    And the current mootyper exercise snumber should be 1
    When I click on "#tb1" "css_element"
    And I type "fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj fjfj" in mootyper using simulated input
    Then mootyper progress should be complete
    And "Continue" "button" should be visible
    When I click on "Continue" "button"
    Then the current mootyper exercise snumber should be 2
    Then I log out
