@mod @mod_quiz @quizaccess @quizaccess_prediction
Feature: Guess the own result before a quiz
  In order to judge my own preparation
  As a student
  I say which result I expect before the quiz starts

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | vera     | Vera      | Brandt   |
      | mara     | Mara      | Keller   |
    And the following "courses" exist:
      | fullname      | shortname |
      | Electronics 1 | ELEC      |
    And the following "course enrolments" exist:
      | user | course | role           |
      | vera | ELEC   | editingteacher |
      | mara | ELEC   | student        |
    And the following "activities" exist:
      | activity | name                  | course | idnumber | prediction_preset |
      | quiz     | Filters and resonance | ELEC   | filters  | plan              |
    And the following "question categories" exist:
      | contextlevel    | reference | name      |
      | Activity module | filters   | Exercises |
    And the following "questions" exist:
      | questioncategory | qtype     | name   | questiontext                     |
      | Exercises        | truefalse | Filter | A low-pass lets slow signals by. |
    And quiz "Filters and resonance" contains the following questions:
      | question | page |
      | Filter   | 1    |

  Scenario: Without JavaScript, goal and expected result are two fields
    Given I am on the "Filters and resonance" "mod_quiz > View" page logged in as "mara"
    When I press "Attempt quiz"
    And I press "Start attempt"
    Then I should see "Enter a number, or tick"
    When I set the field "I aim for (percent)" to "85"
    And I set the field "I expect (percent)" to "70"
    And I set the field "Solved exercises" to "1"
    And I press "Start attempt"
    Then I should see "A low-pass lets slow signals by."

  @javascript
  Scenario: The ruler and the fields follow each other
    Given I am on the "Filters and resonance" "mod_quiz > View" page logged in as "mara"
    When I press "Attempt quiz"
    Then the "aria-valuetext" attribute of "[data-for='prediction_goal']" "css_element" should contain "not chosen yet"
    When I set the field "I aim for (percent)" to "85"
    Then the "aria-valuetext" attribute of "[data-for='prediction_goal']" "css_element" should contain "85%"
    When I click on "[data-for='prediction_expected']" "css_element"
    Then the field "I expect (percent)" matches value "50"
    When I press the left key
    Then the field "I expect (percent)" matches value "49"
    And the "aria-valuetext" attribute of "[data-for='prediction_expected']" "css_element" should contain "49%"
    When I click on "Start attempt" "button" in the "Start attempt" "dialogue"
    Then I should see "A low-pass lets slow signals by."

  @javascript
  Scenario: Somebody would rather not say
    Given I am on the "Filters and resonance" "mod_quiz > View" page logged in as "mara"
    When I press "Attempt quiz"
    And I set the field "I would rather not say" to "1"
    Then the "I aim for (percent)" "field" should be disabled
    When I click on "Start attempt" "button" in the "Start attempt" "dialogue"
    Then I should see "A low-pass lets slow signals by."

  @javascript
  Scenario: A teacher starts from a preset and changes one part
    Given I am on the "Filters and resonance" "quiz activity editing" page logged in as "vera"
    And I expand all fieldsets
    Then I should not see "Ways to prepare"
    When I set the field "Grade prediction" to "Own settings"
    Then the field "Goal" matches value "1"
    And I should see "Ways to prepare"
    When I set the field "Goal" to "0"
    And I set the field "Ways to prepare" to multiline:
      """
      Lab protocol
      Solved exercises
      """
    And I press "Save and display"
    And I press "Preview quiz"
    Then I should see "Lab protocol" in the "Start attempt" "dialogue"
    And I should not see "I aim for" in the "Start attempt" "dialogue"

  @javascript
  Scenario: The site offers its own preset
    Given I log in as "admin"
    And I navigate to "Plugins > Activity modules > Quiz > Grade prediction: presets" in site administration
    When I follow "Add a preset"
    And I set the field "Name" to "First year & lab"
    And I press "Save changes"
    Then I should see "First year & lab"
    When I press "Delete"
    And I click on "Delete" "button" in the "Delete" "dialogue"
    Then I should see "The preset is deleted."
    And I should not see "First year & lab"
