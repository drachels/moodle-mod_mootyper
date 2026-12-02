@mod @mod_mootyper @javascript
Feature: Teachers can draft exercise text with a Moodle AI provider
  In order to create typing exercises quickly
  As a teacher
  I need to ask the site AI provider for exercise text while keeping the plain text exercise field

  Background:
    Given the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Teacher   | 1        | teacher1@example.com |
      | teacher2 | Teacher   | 2        | teacher2@example.com |
    And the following "roles" exist:
      | name               | shortname | description        | archetype      |
      | Teacher without AI | noai      | Teacher without AI | editingteacher |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | teacher2 | C1     | noai           |
    And the following "permission overrides" exist:
      | capability              | permission | role | contextlevel | reference |
      | mod/mootyper:aigenerate | Prohibit   | noai | Course       | C1        |
    And the following "activities" exist:
      | activity | name      | course |
      | mootyper | AI typing | C1     |
    # Nothing listens on port 9, so every request fails quickly and predictably.
    And the following "core_ai > ai providers" exist:
      | provider          | name         | enabled | endpoint           |
      | aiprovider_ollama | Behat Ollama | 1       | http://127.0.0.1:9 |
    And I set the following action configuration for ai provider with name "Behat Ollama":
      | action        | enabled | model       | systeminstruction        |
      | generate_text | 1       | llama3.2:3b | Return plain text only. |
    And I am on the "AI typing" "mootyper activity" page logged in as "teacher1"

  Scenario: Teachers without the AI capability do not get the AI controls (MooTyper_1531)
    Given I log out
    When I am on the "AI typing" "mootyper activity" page logged in as "teacher2"
    And I navigate to "Add new lesson with exercise" in current page administration
    Then "texttotype" "field" should exist
    And "Generate with AI" "button" should not exist

  Scenario: Teacher accepts the AI policy and keeps their text when the provider fails (MooTyper_1531)
    When I navigate to "Add new lesson with exercise" in current page administration
    And I set the field "lessonname" to "AI lesson"
    And I set the field "texttotype" to "asdf"
    And I set the field "Describe the exercise for AI" to "Swiss mountains for beginners"
    And I click on "Generate with AI" "button"
    And I click on "Accept and continue" "button" in the ".modal-dialog" "css_element"
    And I click on "Generate with AI" "button" in the "Generate with AI" "dialogue"
    Then I should see "The AI provider could not generate exercise text."
    And the field "texttotype" matches value "asdf"
    # The edit page has the controls too, and the policy is not asked for again.
    When I press "Confirm"
    And I click on "Edit" "link"
    Then the field "texttotype" matches value "asdf"
    And I set the field "Describe the exercise for AI" to "Swiss mountains for beginners"
    And I click on "Generate with AI" "button"
    And I click on "Generate with AI" "button" in the "Generate with AI" "dialogue"
    Then I should see "The AI provider could not generate exercise text."
    And the field "texttotype" matches value "asdf"
    When I press "Confirm"
    Then I should see "asdf"
