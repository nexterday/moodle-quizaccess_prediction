@mod @mod_quiz @quizaccess @quizaccess_prediction @javascript
Feature: See how a class judges itself and let somebody start without a guess
  In order to plan the next lesson
  As a teacher
  I see figures of the class, and I can take the questions away for one person

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | mara     | Mara      | Keller   |
      | jonas    | Jonas     | Ng       |
      | vera     | Vera      | Brandt   |
    And the following "courses" exist:
      | fullname      | shortname |
      | Electronics 1 | ELEC      |
    And the following "course enrolments" exist:
      | user  | course | role           |
      | mara  | ELEC   | student        |
      | jonas | ELEC   | student        |
      | vera  | ELEC   | editingteacher |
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
  Scenario: A teacher takes the questions away for one person
    Given I am on the "Filters and resonance" "mod_quiz > View" page logged in as "vera"
    When I follow "Guesses of the class"
    Then I should see "Figures appear as soon as 5 people have handed in a guess"
    And I should see "Nobody has shared a note."
    And the page should meet accessibility standards
    When I follow "Start without a guess"
    And I set the field "Reason" to "Agreed by phone"
    And I press "Add"
    Then I should see "Choose a person or a group, not both."
    When I open the autocomplete suggestions list
    And I click on "Mara Keller (mara@example.com)" item in the autocomplete list
    And I press "Add"
    Then I should see "Agreed by phone"
    When I am on the "Filters and resonance" "mod_quiz > View" page logged in as "mara"
    And I press "Attempt quiz"
    Then I should see "A low-pass lets slow signals by."
    When I am on the "Filters and resonance" "mod_quiz > View" page logged in as "jonas"
    And I press "Attempt quiz"
    Then I should see "can save all answers in a file without names" in the "Start attempt" "dialogue"
