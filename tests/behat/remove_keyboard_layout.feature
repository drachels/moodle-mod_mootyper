@mod @mod_mootyper
Feature: Admin cannot delete a keyboard layout that MooTyper activities use
  In order to keep MooTyper activities working
  As an admin
  I need layout deletion to be refused and to see which activities use the layout

  Background:
    Given the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "activities" exist:
      | activity | name             | intro         | course | idnumber |
      | mootyper | Layout user      | Uses a layout | C1     | mt1      |
    And the mootyper "Layout user" uses a new layout record "Behat(NoFilesV5)" without files
    And I am on the "Layout user" "mootyper activity" page logged in as "admin"

  Scenario: Deleting a layout in use is refused until the activity is switched to another layout
    When I navigate to "Manage MooTyper Layouts" in current page administration
    And I click on "Delete - Behat(NoFilesV5)" "link"
    Then I should see "The keyboard layout Behat(NoFilesV5) was not deleted."
    And I should see "Course 1: Layout user"
    When I click on "Course 1: Layout user" "link"
    And I set the field "Keyboard layout" to "English(USV5)"
    And I press "Save and display"
    And I navigate to "Manage MooTyper Layouts" in current page administration
    And I click on "Delete - Behat(NoFilesV5)" "link"
    Then I should not see "was not deleted"
    And I should not see "Behat(NoFilesV5)"
