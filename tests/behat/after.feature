@mod @mod_quiz @quizaccess @quizaccess_prediction @javascript
Feature: Compare the guess with the result
  In order to judge myself better next time
  As a student
  I see my guess next to my result and write a note to myself

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | mara     | Mara      | Keller   |
    And the following "courses" exist:
      | fullname      | shortname |
      | Electronics 1 | ELEC      |
    And the following "course enrolments" exist:
      | user | course | role    |
      | mara | ELEC   | student |
    And the following "activities" exist:
      | activity | name                  | course | idnumber | prediction_preset | grade |
      | quiz     | Filters and resonance | ELEC   | filters  | research          | 20    |
    And the following "question categories" exist:
      | contextlevel    | reference | name      |
      | Activity module | filters   | Exercises |
    And the following "questions" exist:
      | questioncategory | qtype     | name   | questiontext                     |
      | Exercises        | truefalse | Filter | A low-pass lets slow signals by. |
    And quiz "Filters and resonance" contains the following questions:
      | question | page |
      | Filter   | 1    |

  @accessibility
  Scenario: From the first guess to the note before the next attempt
    Given I am on the "Filters and resonance" "mod_quiz > View" page logged in as "mara"
    And I press "Attempt quiz"
    And I set the field "I aim for (percent)" to "90"
    And I set the field "I expect (percent)" to "70"
    And I click on "Start attempt" "button" in the "Start attempt" "dialogue"
    And I click on "True" "radio" in the "A low-pass lets slow signals by." "question"
    And I follow "Finish attempt ..."
    And I press "Submit all and finish"
    And I click on "Submit all and finish" "button" in the "Submit all your answers and finish?" "dialogue"
    Then I should see "Before you see the result"
    When I set the field "I expect (percent)" to "95"
    And I press "Save and go on"
    Then I should see "A low-pass lets slow signals by."
    When I follow "Compare your guess with your result"
    Then I should see "30 points better than you expected"
    And I should see "10 points above your goal"
    And I should see "95%"
    And the page should meet accessibility standards
    When I press "Next time I will"
    Then the field "Note to myself" matches value "Next time I will "
    When I set the field "Note to myself" to "Next time I will draw the circuit first, p<0.05"
    And I press "Save the note"
    Then I should see "Your note is saved."
    When I follow "Back to the quiz"
    And I press "Re-attempt quiz"
    Then I should see "draw the circuit first, p<0.05" in the "Start attempt" "dialogue"
