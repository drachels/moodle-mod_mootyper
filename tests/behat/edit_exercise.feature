@mod @mod_mootyper
Feature: Teacher can edit mootyper exercise
  In order to edit mootyper exercises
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

  @javascript
  Scenario: A teacher edits an exercise and reopens its dictation editor
    Given I add a "mootyper" activity to course "Course 1" section "1" and I fill the form with:
      | Name | mootyper name |
    And I am on the "mootyper name" "mootyper activity" page
    When I navigate to "Add new lesson with exercise" in current page administration
    And I set the field "lessonname" to "Editable lesson"
    And I set the field "texttotype" to "abc"
    And I press "Confirm"
    And I click on "Edit" "link"
    Then the field "texttotype" matches value "abc"
    And "dictationdata" "field" should exist
    When I set the field "texttotype" to "abcd"
    And I set the field "dictationdata" to "Spoken instructions."
    And I press "Confirm"
    And I click on "Edit" "link"
    Then the field "texttotype" matches value "abcd"
    And the field "dictationdata" matches value "Spoken instructions."

  Scenario Outline: A teacher deletes selected content from a lesson not configured in the activity
    Given I add a "mootyper" activity to course "Course 1" section "1" and I fill the form with:
      | Name | mootyper name |
    And I am on the "mootyper name" "mootyper activity" page
    When I navigate to "Add new lesson with exercise" in current page administration
    And I set the field "lessonname" to "Fallback lesson"
    And I set the field "texttotype" to "Keep this exercise"
    And I press "Confirm"
    And I am on the "mootyper name" "mootyper activity" page
    And I navigate to "Add new lesson with exercise" in current page administration
    And I set the field "lessonname" to "Deletion test lesson"
    And I set the field "texttotype" to "Delete this exercise"
    And I press "Confirm"
    And I open the mootyper exercises for lesson "Deletion test lesson" from "mootyper name"
    Then I should see "Delete this exercise"
    When I click on "<selector>" "css_element"
    Then I should not see "Delete this exercise"
    And I should not see "Invalid access"

    Examples:
      | selector                                 |
      | a[href*='lsnexrem.php'][href*='re=']       |
      | a[href*='lsnexrem.php'][href*='rl=']       |

  Scenario: A teacher moves an exercise up and down
    Given I add a "mootyper" activity to course "Course 1" section "1" and I fill the form with:
      | Name | mootyper name |
    And I am on the "mootyper name" "mootyper activity" page
    And the mootyper "mootyper name" has a lesson "Reorder test" editable by "teacher1" with two exercises
    When I open the mootyper exercises for lesson "Reorder test" from "mootyper name"
    Then I should see "This lesson is not used by any activity yet. Moving exercises is safe."
    And "Move 1 First up" "button" should not exist
    And "Move 2 Second down" "button" should not exist
    When I press "Move 2 Second up"
    Then "Move 1 Second down" "button" should appear before "Move 2 First up" "button"
    And I should see "bravo"
    And I should see "alpha"
    When I press "Move 1 Second down"
    Then "Move 1 First down" "button" should appear before "Move 2 Second up" "button"

  Scenario: A teacher cannot move exercises in another teacher's restricted lesson
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher2 | Teacher   | 2        | teacher2@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher2 | C1     | editingteacher |
    And I add a "mootyper" activity to course "Course 1" section "1" and I fill the form with:
      | Name | mootyper name |
    And the mootyper "mootyper name" has a lesson "Reorder test" editable by "teacher1" with two exercises
    And I log out
    And I log in as "teacher2"
    When I open the mootyper exercises for lesson "Reorder test" from "mootyper name"
    Then "Move 1 First down" "button" should not exist
    And "Move 2 Second up" "button" should not exist
    And a forged move of lesson "Reorder test" from "mootyper name" is refused
