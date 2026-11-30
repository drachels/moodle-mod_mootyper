@mod @mod_mootyper
Feature: Teacher can import keyboard layouts into mootyper
  In order to import keyboard layouts
  As a teacher
  I need to set up a mootyper activity

  Background:
    Given the following "courses" exist:
      | fullname | shortname | category | groupmode |
      | Course 1 | C1 | 0 | 1 |
    And the following "users" exist:
      | username | firstname | lastname | email |
      | teacher1 | Teacher | 1 | teacher1@example.com |
    And the following "course enrolments" exist:
      | user | course | role |
      | teacher1 | C1 | editingteacher |
    And I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on

  Scenario: A teacher creates a mootyper activity
    # Teacher 1 adds mootyper activity.
    Given I add a "mootyper" activity to course "Course 1" section "1" and I fill the form with:
      | Name | mootyper name |
      | Description | A mootyper for testing |
    And I am on the "mootyper name" "mootyper activity" page
    Then I should see "Mode = "
    And I should see "Lesson name = "
    And I log out
