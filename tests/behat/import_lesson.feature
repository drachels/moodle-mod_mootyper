@mod @mod_mootyper
Feature: Admin chooses which bundled lessons to install
  In order to keep only the lessons that suit my site
  As an admin
  I need lessons to be installed only when I select them (MooTyper_713, MooTyper_994)

  Background:
    Given the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name          | intro            | course | idnumber |
      | mootyper | Lesson import | Import a lesson  | C1     | mt1      |

  Scenario: Opening the page installs nothing, and only the selected lesson is installed
    Given I am on the "Lesson import" "mootyper activity" page logged in as "admin"
    When I navigate to "Import lesson / KB layout" in current page administration
    Then I should see "Nothing is installed or changed until you select items below"
    And I should see "FR_Lesson_01_qsdfjklm"
    And I should not see "EN_Lesson_01_asdfjkl;"
    And I press "Import selected"
    And I should see "Nothing was selected, so nothing was installed or changed."
    And I set the field "FR_Lesson_01_qsdfjklm" to "1"
    And I press "Import selected"
    And I should see "Installed 1 lesson(s) and 0 keyboard layout(s), and updated 0 lesson(s)."
    And I should not see "FR_Lesson_01_qsdfjklm"
    And I should see "EN_Lesson_02_ei"

  Scenario: A lesson deleted on this site is listed separately and never offered as new
    Given the mootyper lesson "EN_Lesson_02_ei" was removed on this site
    And I am on the "Lesson import" "mootyper activity" page logged in as "admin"
    When I navigate to "Import lesson / KB layout" in current page administration
    Then I should see "Previously removed (1)"
    And "EN_Lesson_02_ei" "checkbox" should exist in the "#mootyper-import-removedlessons" "css_element"
    And "EN_Lesson_02_ei" "checkbox" should not exist in the "#mootyper-import-newlessons" "css_element"
    And the field "EN_Lesson_02_ei" matches value "0"
    And I set the field "EN_Lesson_02_ei" to "1"
    And I press "Import selected"
    And I should see "Installed 1 lesson(s) and 0 keyboard layout(s), and updated 0 lesson(s)."
    And I should not see "Previously removed"

  Scenario: A teacher cannot use the import page
    Given I am on the "Lesson import" "mootyper activity" page logged in as "teacher1"
    Then "Import lesson / KB layout" "link" should not exist in current page administration
    When I open the mootyper import page from "Lesson import"
    Then I should see "You do not have permission to view the page you attempted to access!"
    And I should not see "Import selected"

  Scenario: A teacher creates a mootyper activity
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    # Teacher 1 adds mootyper activity.
    And I add a "mootyper" activity to course "Course 1" section "1" and I fill the form with:
      | Name | mootyper name |
      | Description | A mootyper for testing |
    And I am on the "mootyper name" "mootyper activity" page
    Then I should see "Mode = "
    And I should see "Lesson name = "
    And I log out

