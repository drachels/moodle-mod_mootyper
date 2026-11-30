@mod @mod_mootyper @javascript
Feature: Dictation display and Whole MooTyper grading
  In order to type from dictation and receive the correct grade
  As a student
  I need untyped text hidden, a visible cursor and the configured whole grade

  Background:
    Given the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "activities" exist:
      | activity | name                    | course | section | idnumber | lesson | isexam | layout |
      | mootyper | MooTyper dictation test | C1     | 1       | MTD      | 1      | 0      | 1      |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Student   | One      | student1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C1     | student |
    And I log in as "student1"
    And I am on the "MooTyper dictation test" "mootyper activity" page
    And the current mootyper uses layout "English(USV5)" with a tiny lesson "Dictation lesson" containing "abcdefghijklmnopqrst"

  Scenario Outline: Dictation hides future text but shows the cursor and typed results
    Given the current mootyper uses dictation in "<mode>" mode with background "<background>"
    When I am on the "MooTyper dictation test" "mootyper activity" page
    Then the mootyper text background should be "<computed>"
    And mootyper character 0 should be cursor
    And mootyper character 1 should be hidden
    When I type "a" in mootyper using simulated input
    Then mootyper character 0 should be correct
    And mootyper character 1 should be cursor
    And mootyper character 2 should be hidden
    When I type "x" in mootyper using simulated input
    Then mootyper character 1 should be incorrect
    And mootyper character 2 should be cursor
    And mootyper character 3 should be hidden

    Examples:
      | mode     | background | computed           |
      | Practice | khaki      | rgb(240, 230, 140) |
      | Lesson   | #FFFDC1    | rgb(255, 253, 193) |
      | Exam     | khaki      | rgb(240, 230, 140) |

  Scenario: Ordinary exercises still show their text
    When I am on the "MooTyper dictation test" "mootyper activity" page
    Then mootyper character 0 should be visible
    And mootyper character 1 should be visible

  Scenario: Japanese dictation does not reveal ruby or expected-character hints
    Given the current mootyper uses layout "Japanese(JPV7)" with a tiny lesson "Japanese dictation" containing "<ruby>漢<rt>かん</rt></ruby>"
    And the current mootyper uses dictation in "Lesson" mode with background "khaki"
    When I am on the "MooTyper dictation test" "mootyper activity" page
    Then "#texttoenterhint" "css_element" should not exist
    And "#expectedcharhint" "css_element" should not exist
    And mootyper character 0 should be cursor

  Scenario Outline: A completed Exam uses the whole-grade maximum when ratings are disabled
    Given the current mootyper uses dictation in "Exam" mode with background "#FFFDC1"
    And the current mootyper whole grade maximum is "<maximum>"
    When I am on the "MooTyper dictation test" "mootyper activity" page
    And I type "abcdefghijklmnopqrst" in mootyper using simulated input
    Then "Continue" "button" should be visible
    When I click on "Continue" "button"
    Then I should see "Exam completed."
    And "student1" should have a whole mootyper grade of "<maximum>"
    When I follow "View my grades"
    Then I should see "<grade>"
    And I should see "Your combined result is 100.00%."

    Examples:
      | maximum | grade |
      | 100     | 100.0 |
      | 50      | 50.0  |
