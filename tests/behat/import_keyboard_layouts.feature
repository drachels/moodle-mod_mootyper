@mod @mod_mootyper
Feature: Admin chooses which bundled keyboard layouts to install
  In order to keep only the keyboard layouts that suit my site
  As an admin
  I need keyboard layouts to be installed only when I select them (MooTyper_713, MooTyper_994)

  Scenario: Only the starter layout is installed, and other layouts are installed from Site administration
    Given I log in as "admin"
    When I navigate to "Plugins > Activity modules > MooTyper > Import lesson / KB layout" in site administration
    Then I should see "French(SwissV5)"
    And "//input[@name='layouts[]' and @value='English(USV5)']" "xpath_element" should not exist
    And I set the field "French(SwissV5)" to "1"
    And I set the field "German(V5)" to "1"
    And I press "Import selected"
    And I should see "Installed 0 lesson(s) and 2 keyboard layout(s), and updated 0 lesson(s)."
    And "//input[@name='layouts[]' and @value='French(SwissV5)']" "xpath_element" should not exist
    And "//input[@name='layouts[]' and @value='German(V5)']" "xpath_element" should not exist
    And "//input[@name='layouts[]' and @value='German(V5)-icons']" "xpath_element" should exist

  Scenario: A layout deleted on this site is listed separately
    Given the mootyper layout "Czech(V5)" was removed on this site
    And I log in as "admin"
    When I navigate to "Plugins > Activity modules > MooTyper > Import lesson / KB layout" in site administration
    Then "//table[@id='mootyper-import-removedlayouts']//input[@value='Czech(V5)']" "xpath_element" should exist
    And "//table[@id='mootyper-import-newlayouts']//input[@value='Czech(V5)']" "xpath_element" should not exist

  @javascript
  Scenario: Select all shown selects only the layouts that match the language prefix filter
    Given I log in as "admin"
    When I navigate to "Plugins > Activity modules > MooTyper > Import lesson / KB layout" in site administration
    And I set the field "Show only names starting with language prefix" to "swiss"
    Then I should not see "French(SwissV5)"
    And I set the field "Show only names starting with language prefix" to "french, ger"
    And I should see "French(SwissV5)"
    And I should see "German(V5)"
    And I should not see "Czech(V5)"
    And I set the field "Show only names starting with language prefix" to "french"
    And I should see "French(SwissV5)"
    And I should not see "German(V5)"
    And I set the field "mootyper-import-newlayouts-selectall" to "1"
    And I set the field "Show only names starting with language prefix" to ""
    And the field "German(V5)" matches value "0"
    And the field "FrenchWKeypad(FRV6)" matches value "1"
    And I press "Import selected"
    And I should see "Installed 0 lesson(s) and 4 keyboard layout(s), and updated 0 lesson(s)."

  Scenario: A teacher creates a mootyper activity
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
    # Teacher 1 adds mootyper activity.
    And I add a "mootyper" activity to course "Course 1" section "1" and I fill the form with:
      | Name | mootyper name |
      | Description | A mootyper for testing |
    And I am on the "mootyper name" "mootyper activity" page
    Then I should see "Mode = "
    And I should see "Lesson name = "
    And I log out

