@mod @mod_mootyper @javascript
Feature: MooTyper unique-script layout input harness
  In order to validate keyboard layouts for mostly unique alphabets
  As a teacher and student
  I need reusable Behat scenarios that verify key highlighting and typing progression with tiny lessons

  Background:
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

  Scenario Outline: Unique-script single-character harness validates highlighting and progression
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    And I add a "MooTyper" to section "1" using the activity chooser
    And I set the following fields to these values:
      | Name        | <activityname>              |
      | Description | Behat harness for <layout> |
    And I click on "Save and display" "button"
    And the current mootyper uses layout "<layout>" with a tiny lesson "<lessonname>" containing "<texttotype>"
    And I log out

    When I am on the "<activityname>" "mootyper activity" page logged in as "student1"
    And I click on "#tb1" "css_element"
    Then the mootyper key "<expectedkey>" should be highlighted as next
    When I type "<texttotype>" in mootyper using simulated input
    Then mootyper progress should be complete

    Examples:
      | activityname              | layout             | lessonname             | texttotype | expectedkey |
      | MooTyper Cherokee Harness | Cherokee(CWYV5)    | Behat Cherokee tiny    | Ꭰ          | jkeya       |
      | MooTyper Hebrew Harness   | Hebrew(V5)dual     | Behat Hebrew tiny      | ש          | jkeyA       |
      | MooTyper Arabic Harness   | Arabic(ARV5)dual   | Behat Arabic tiny      | ش          | jkeyA       |
      | MooTyper Hindi Harness    | Hindi(HIV5)        | Behat Hindi tiny       | ओ          | jkeya       |
      | MooTyper Thai Harness     | Thai(THV5)         | Behat Thai tiny        | ก          | jkeyd       |
      | MooTyper Russian Harness  | Russian(RUV5)      | Behat Russian tiny     | ф          | jkeyф       |
      | MooTyper Tamil Harness    | Tamil(V5)e         | Behat Tamil tiny       | அ          | jkeya       |
      | MooTyper Telugu Harness   | Telugu(TEV5)       | Behat Telugu tiny      | క          | jkeyk       |
      | MooTyper Maori Harness    | Maori(MRIV5)       | Behat Maori tiny       | ā          | jkeya       |

  Scenario Outline: German dead-key accented vowels can be typed (MooTyper_1466, #115)
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    And I add a "MooTyper" to section "1" using the activity chooser
    And I set the following fields to these values:
      | Name        | <activityname>              |
      | Description | Behat harness for <layout> |
    And I click on "Save and display" "button"
    And the current mootyper uses layout "<layout>" with a tiny lesson "<lessonname>" containing "ê é è À ú ò"
    And I log out

    When I am on the "<activityname>" "mootyper activity" page logged in as "student1"
    And I click on "#tb1" "css_element"
    Then the mootyper key "jkeypow" should be highlighted as next
    When I type "ê é è À ú ò" in mootyper using simulated input
    Then mootyper progress should be complete

    Examples:
      | activityname                | layout                  | lessonname          |
      | MooTyper German Harness     | German(V5)              | Behat German tiny   |
      | MooTyper German Icons       | German(V5)-icons        | Behat German icons  |
      | MooTyper German Keypad      | GermanWKeypad(V6)-icons | Behat German keypad |
      | MooTyper Swiss German       | German(SwissV5)         | Behat Swiss German  |

  Scenario: Swiss French imports and highlights direct accents, Shift, AltGr and dead keys (MooTyper_1584)
    Given the following "activities" exist:
      | activity | name            | course |
      | mootyper | Swiss French    | C1     |
    And I am on the "Swiss French" "mootyper activity" page logged in as "admin"
    And I navigate to "Import lesson / KB layout" in current page administration
    And I set the field "French(SwissV5)" to "1"
    And I press "Import selected"
    And I should see "Installed 0 lesson(s) and 1 keyboard layout(s), and updated 0 lesson(s)."

    And I am on the "Swiss French" "mootyper activity" page
    And the current mootyper uses layout "French(SwissV5)" with a tiny lesson "Behat Swiss French" containing "éöèüàä[ÉÊ¦|"
    And I log out

    When I am on the "Swiss French" "mootyper activity" page logged in as "student1"
    Then I should see "French(SwissV5) Keyboard Layout"
    And the mootyper key "jkeyé" should be highlighted as next
    And "#jkeyshiftl.next4, #jkeyshiftr.next4" "css_element" should not exist
    When I type "é" in mootyper using simulated input
    Then the mootyper key "jkeyé" should be highlighted as next
    And the mootyper key "jkeyshiftl" should be highlighted as next
    When I type "ö" in mootyper using simulated input
    Then the mootyper key "jkeyè" should be highlighted as next
    And "#jkeyshiftl.next4, #jkeyshiftr.next4" "css_element" should not exist
    When I type "èüàä" in mootyper using simulated input
    Then the mootyper key "jkeyè" should be highlighted as next
    And the mootyper key "jkeyaltgr" should be highlighted as next
    When I type "[" in mootyper using simulated input
    Then the mootyper key "jkeyapostrophe" should be highlighted as next
    And the mootyper key "jkeye" should be highlighted as next
    And the mootyper key "jkeyshiftr" should be highlighted as next
    When I type "É" in mootyper using simulated input
    Then the mootyper key "jkeypow" should be highlighted as next
    And "#jkeyaltgr.next2" "css_element" should not exist
    When I type "Ê" in mootyper using simulated input
    Then the mootyper key "jkey1" should be highlighted as next
    And the mootyper key "jkeyaltgr" should be highlighted as next
    When I type "¦" in mootyper using simulated input
    Then the mootyper key "jkey7" should be highlighted as next
    And the mootyper key "jkeyaltgr" should be highlighted as next
    When I type "|" in mootyper using simulated input
    Then mootyper should finish with 11 hits and 0 mistakes

  Scenario: English(USV7) imports and highlights the key and the opposite-hand Shift
    Given the following "activities" exist:
      | activity | name       | course |
      | mootyper | US English | C1     |
    And I am on the "US English" "mootyper activity" page logged in as "admin"
    And I navigate to "Import lesson / KB layout" in current page administration
    And I set the field "English(USV7)" to "1"
    And I press "Import selected"
    And I should see "Installed 0 lesson(s) and 1 keyboard layout(s), and updated 0 lesson(s)."

    And I am on the "US English" "mootyper activity" page
    And the current mootyper uses layout "English(USV7)" with a tiny lesson "Behat US English" containing "aP^|~; "
    And I log out

    When I am on the "US English" "mootyper activity" page logged in as "student1"
    Then I should see "English(USV7) Keyboard Layout"
    And the mootyper key "jkeya" should be highlighted as next
    And "#jkeyshiftl.next4, #jkeyshiftr.next4" "css_element" should not exist
    When I type "a" in mootyper using simulated input
    Then the mootyper key "jkeyp" should be highlighted as next
    And the mootyper key "jkeyshiftl" should be highlighted as next
    And "#jkeya.finger4" "css_element" should exist
    When I type "P" in mootyper using simulated input
    Then the mootyper key "jkey6" should be highlighted as next
    And the mootyper key "jkeyshiftl" should be highlighted as next
    When I type "^" in mootyper using simulated input
    Then the mootyper key "jkeybackslash" should be highlighted as next
    And the mootyper key "jkeyshiftl" should be highlighted as next
    When I type "|" in mootyper using simulated input
    Then the mootyper key "jkeybackquote" should be highlighted as next
    And the mootyper key "jkeyshiftr" should be highlighted as next
    And "#jkeyshiftl.next4" "css_element" should not exist
    When I type "~" in mootyper using simulated input
    Then the mootyper key "jkeysemicolon" should be highlighted as next
    And "#jkeyshiftl.next4, #jkeyshiftr.next4" "css_element" should not exist
    When I type ";" in mootyper using simulated input
    Then the mootyper key "jkeyspace" should be highlighted as next
    When I type " " in mootyper using simulated input
    Then mootyper should finish with 7 hits and 0 mistakes

  Scenario: EnglishWKeypad(USV8) highlights both the main key and the keypad key
    Given the following "activities" exist:
      | activity | name      | course |
      | mootyper | US Keypad | C1     |
    And I am on the "US Keypad" "mootyper activity" page logged in as "admin"
    And I navigate to "Import lesson / KB layout" in current page administration
    And I set the field "EnglishWKeypad(USV8)" to "1"
    And I press "Import selected"
    And I should see "Installed 0 lesson(s) and 1 keyboard layout(s), and updated 0 lesson(s)."

    And I am on the "US Keypad" "mootyper activity" page
    And the current mootyper uses layout "EnglishWKeypad(USV8)" with a tiny lesson "Behat US Keypad" containing "a5*+."
    And I log out

    When I am on the "US Keypad" "mootyper activity" page logged in as "student1"
    Then I should see "EnglishWKeypad(USV8) Keyboard Layout"
    And the mootyper key "jkeya" should be highlighted as next
    When I type "a" in mootyper using simulated input
    Then the mootyper key "jkey5" should be highlighted as next
    And the mootyper key "jkey5p" should be highlighted as next
    When I type "5" in mootyper using simulated input
    Then the mootyper key "jkey8" should be highlighted as next
    And the mootyper key "jkeyasteriskp" should be highlighted as next
    And the mootyper key "jkeyshiftl" should be highlighted as next
    And "#jkey5p.finger2" "css_element" should exist
    When I type "*" in mootyper using simulated input
    Then the mootyper key "jkeyequals" should be highlighted as next
    And the mootyper key "jkeyplusp" should be highlighted as next
    When I type "+" in mootyper using simulated input
    Then the mootyper key "jkeyperiod" should be highlighted as next
    And the mootyper key "jkeyperiodp" should be highlighted as next
    And "#jkeyplusp.finger4" "css_element" should exist
    When I type "." in mootyper using simulated input
    Then mootyper should finish with 5 hits and 0 mistakes

  Scenario Outline: Latin American Spanish highlights the accent key and accepts accented vowels (MooTyper_1468)
    Given the following "activities" exist:
      | activity | name           | course |
      | mootyper | <activityname> | C1     |
    And I am on the "<activityname>" "mootyper activity" page logged in as "teacher1"
    And the current mootyper uses layout "<layout>" with a tiny lesson "<lessonname>" containing "áéíóú ÁÉÍÓÚ üÜ"
    And I log out

    When I am on the "<activityname>" "mootyper activity" page logged in as "student1"
    Then the mootyper key "jkeylefttick" should be highlighted as next
    When I type "áéíóú ÁÉÍÓÚ üÜ" in mootyper using simulated input
    Then mootyper progress should be complete

    Examples:
      | activityname                | layout                        | lessonname         |
      | Latin American Spanish       | EspanolLatinAmerica(V5)       | Behat LatAm V5     |
      | Latin American Spanish Pad   | EspanolLatinAmericaWKeypad(V6) | Behat LatAm Keypad |

  Scenario: Czech dead keys highlight the accent and let the student complete the exercise (MooTyper_587)
    Given the following "activities" exist:
      | activity | name            | course |
      | mootyper | Czech Key Test  | C1     |
    And I am on the "Czech Key Test" "mootyper activity" page logged in as "teacher1"
    And the current mootyper uses layout "Czech(V5)" with a tiny lesson "Behat Czech tiny" containing "ďŮ áčéěíňóřšťúůýž ÁČĎÉĚÍŇÓŘŠŤÚÝŽ"
    And I log out

    When I am on the "Czech Key Test" "mootyper activity" page logged in as "student1"
    Then the mootyper key "jkeyaccent" should be highlighted as next
    And the mootyper key "jkeyd" should be highlighted as next
    And the mootyper key "jkeyshiftl" should be highlighted as next
    When I type "ď" in mootyper using simulated input
    Then the mootyper key "jkeyscolon" should be highlighted as next
    And the mootyper key "jkeyu" should be highlighted as next
    When I type "Ů áčéěíňóřšťúůýž ÁČĎÉĚÍŇÓŘŠŤÚÝŽ" in mootyper using simulated input
    Then mootyper progress should be complete

  Scenario: Uyghur highlights Shift on the number row and accepts Linux punctuation (MooTyper_688)
    Given the following "activities" exist:
      | activity | name            | course |
      | mootyper | Uyghur Key Test | C1     |
    And I am on the "Uyghur Key Test" "mootyper activity" page logged in as "teacher1"
    And the current mootyper uses layout "Uyghur(UG_LTV5)" with a tiny lesson "Behat Uyghur tiny" containing "`1234567890-=\n~!@#$%^&*)(—+›‹"
    And I log out

    When I am on the "Uyghur Key Test" "mootyper activity" page logged in as "student1"
    And I type "`1234567890-=" in mootyper using simulated input
    Then the mootyper key "jkeyenter" should be highlighted as next
    When I press the enter key
    Then the mootyper key "jkeyshiftr" should be highlighted as next
    When I type "~!@#$%^&*)(" in mootyper using simulated input
    Then the mootyper key "jkey-" should be highlighted as next
    And the mootyper key "jkeyshiftl" should be highlighted as next
    When I type "—+›‹" in mootyper using simulated input
    Then mootyper progress should be complete

  Scenario: Vietnamese VNI highlights the correct modifiers and tone keys (MooTyper_689)
    Given the following "activities" exist:
      | activity | name         | course |
      | mootyper | VNI Key Test | C1     |
    And I am on the "VNI Key Test" "mootyper activity" page logged in as "teacher1"
    And the current mootyper uses layout "Vietnamese(VNIV5)" with a tiny lesson "Behat VNI tiny" containing "a5Ô ăắệỮ"
    And I log out

    When I am on the "VNI Key Test" "mootyper activity" page logged in as "student1"
    Then the mootyper key "jkeya" should be highlighted as next
    And "#jkeyshiftl.next4, #jkeyshiftr.next4, #jkeyaltgr.nextSpace" "css_element" should not exist
    When I type "a" in mootyper using simulated input
    Then the mootyper key "jkey5" should be highlighted as next
    And the mootyper key "jkeyaltgr" should be highlighted as next
    And "#jkeyshiftl.next4, #jkeyshiftr.next4" "css_element" should not exist
    When I type "5" in mootyper using simulated input
    Then the mootyper key "jkeyshiftr" should be highlighted as next
    When I type "Ô " in mootyper using simulated input
    Then the mootyper key "jkey1" should be highlighted as next
    When I type "1"
    Then "#jkey8.next2" "css_element" should not exist
    When I type "ă" in mootyper using simulated input
    Then the mootyper key "jkey1" should be highlighted as next
    And the mootyper key "jkey8" should be highlighted as next
    When I type "ắ" in mootyper using simulated input
    Then "#jkey8.next2" "css_element" should not exist
    And the mootyper key "jkey3" should be highlighted as next
    And the mootyper key "jkey9" should be highlighted as next
    When I type "ệỮ" in mootyper using simulated input
    Then mootyper progress should be complete

  Scenario: Raw Vietnamese Telex scores the final letter and requires the correct case (MooTyper_1335)
    Given the following "activities" exist:
      | activity | name            | course |
      | mootyper | Telex Keys Test | C1     |
    And I am on the "Telex Keys Test" "mootyper activity" page logged in as "teacher1"
    And the current mootyper uses layout "Vietnamese(VNTelexV5)" with a tiny lesson "Behat Telex keys" containing "Việt Ấ"
    And I log out

    When I am on the "Telex Keys Test" "mootyper activity" page logged in as "student1"
    And I click on "#tb1" "css_element"
    And I type "Vieejt "
    Then the mootyper key "jkeya" should be highlighted as next
    And the mootyper key "jkeyshiftr" should be highlighted as next
    When I type "Aaf"
    Then "#crka5.txtRed.txtBlue" "css_element" should exist
    When I type "aas"
    Then "#crka5.txtRed.txtBlue" "css_element" should exist
    When I type "Aas"
    Then mootyper should finish with 7 hits and 1 mistakes
    And "#crka5.txtGreen:not(.txtBlue)" "css_element" should exist

  Scenario: Vietnamese Telex counts a wrong IME commit but not its preview or trailing keyup (MooTyper_1335)
    Given the following "activities" exist:
      | activity | name           | course |
      | mootyper | Telex IME Test | C1     |
    And I am on the "Telex IME Test" "mootyper activity" page logged in as "teacher1"
    And the current mootyper uses layout "Vietnamese(VNTelexV5)" with a tiny lesson "Behat Telex IME" containing "ắê"
    And I log out

    When I am on the "Telex IME Test" "mootyper activity" page logged in as "student1"
    And I compose "ằ" from "ă" with key "f" in mootyper
    Then "#crka0.txtRed.txtBlue" "css_element" should exist
    When I compose "ắ" from "ă" with key "e" in mootyper
    Then "#crka0.txtGreen:not(.txtBlue)" "css_element" should exist
    And "#crka1.txtBlue:not(.txtRed)" "css_element" should exist
    When I type "ee"
    Then mootyper should finish with 3 hits and 1 mistakes

  Scenario: Amharic sequence-aware harness validates highlighting and progression
    Given I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    And I add a "MooTyper" to section "1" using the activity chooser
    And I set the following fields to these values:
      | Name        | MooTyper Amharic Harness       |
      | Description | Behat harness for Amharic ETV7 |
    And I click on "Save and display" "button"
    And the current mootyper uses layout "Amharic(ETV7)" with a tiny lesson "Behat Amharic tiny" containing "ሀ"
    And I log out

    When I am on the "MooTyper Amharic Harness" "mootyper activity" page logged in as "student1"
    And I click on "#tb1" "css_element"
    Then the mootyper key "jkeyh" should be highlighted as next
    When I type "ሀ" in mootyper using simulated input
    Then mootyper progress should be complete

  Scenario: Amharic mistake details wrap without widening the typing area (MooTyper_1387)
    Given the following "activities" exist:
      | activity | name                  | course |
      | mootyper | Amharic Mistakes Test | C1     |
    And I am on the "Amharic Mistakes Test" "mootyper activity" page logged in as "teacher1"
    And the current mootyper uses layout "Amharic(ETV7)" with a tiny lesson "Behat Amharic mistakes" containing "ሀሁሂሃሄህሆለሉሊላሌልሎመሙሚማሜምሞረሩሪራሬርሮሰሱሲሳሴስሶ1" in continuous mode
    And I log out

    When I am on the "Amharic Mistakes Test" "mootyper activity" page logged in as "student1"
    And I remember the width of the mootyper typing area
    And I type "xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" in mootyper using simulated input
    Then I should see "'ሀ'=1" in the "#jsDetailMistake" "css_element"
    And I should see "'ሶ'=1" in the "#jsDetailMistake" "css_element"
    And mootyper mistake details should wrap without widening the typing area
    When I type "1" in mootyper using simulated input
    Then mootyper should finish with 71 hits and 35 mistakes

  Scenario: Edit form lesson switch refreshes exercise list
    Given the bundled mootyper lesson "Lesson 01" is installed
    And the bundled mootyper lesson "Lesson 02" is installed
    And I log in as "teacher1"
    And I am on "Course 1" course homepage with editing mode on
    And I add a "MooTyper" to section "1" using the activity chooser
    And I set the following fields to these values:
      | Name        | MooTyper Lesson Refresh Test             |
      | Description | Verify lesson switch refreshes exercises |
      | isexam      | Practice                                 |
      | Lesson name | Lesson 01                                |
    And I click on "Save and display" "button"
    And I navigate to "Settings" in current page administration
    Then the field "Lesson name" matches value "Lesson 01"
    When I change the mootyper lesson field to "Lesson 02" using javascript
    Then the mootyper exercise info should contain "5 Home row words"
    And the mootyper exercise info should not contain "5 Home row workout"
