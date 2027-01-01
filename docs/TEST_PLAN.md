# Test plan

For people who want to try the rule by hand, take over testing or trace a fault. The boxes stay empty here: tick them in your own copy.

| Tester | Date | Plugin | Moodle, PHP, database | Browsers and devices |
|:--|:--|:--|:--|:--|
| | | | | |

## Test site

Moodle 5.0 to 5.3, PHP 8.2 to 8.4, PostgreSQL or MariaDB. Use a site without real people. You need a course with a teacher and two students, and a quiz
with two true/false questions, one mark each, maximum grade 20, several attempts allowed.

## Automatic tests

From the folder of Moodle, after the set-up of PHPUnit that moodledev.io describes:

```
vendor/bin/phpunit --testsuite quizaccess_prediction_testsuite
vendor/bin/phpunit --filter test_attempt_prepared_before_the_opening --testsuite quizaccess_prediction_testsuite
```

A pass ends with `OK` and names no skipped test.

## Before the attempt

- [ ] TP-01 As a teacher, open the settings of the quiz, *Extra restrictions on attempts*, and choose *Learn to plan*. Save and open again: it is kept.
- [ ] TP-02 As a student, press *Attempt quiz*. The form asks for goal and expected result.
- [ ] TP-03 Send it empty. The form says what to do, and no attempt has begun.
- [ ] TP-04 Enter 101, then "good", then 1,000. Each is refused with the limits of the scale. 72.5 and 72,5 are both taken.
- [ ] TP-05 Tick *I would rather not say*. The quiz opens.
- [ ] TP-06 Leave the attempt and press *Continue your attempt*. Nothing is asked again.
- [ ] TP-07 Add a password to the quiz. A wrong password with a good guess starts nothing; the right one starts the attempt with the guess.
- [ ] TP-08 Let Moodle prepare attempts before the opening (setting *precreateperiod* of the quiz, then the task *Pre-create quiz attempts*). When the quiz
  opens, the student is asked all the same.
- [ ] TP-09 As a teacher, preview the quiz and leave the fields empty. The preview starts.
- [ ] TP-10 Set the maximum grade to 0. Nothing is asked.

## Deleting

- [ ] TP-20 Delete one attempt in the quiz report, reset the course with *Delete all quiz attempts*, and delete a quiz. The table
  `quizaccess_prediction_entry` keeps nothing that belonged to them.
- [ ] TP-21 Under *Privacy and policies*, request the data of a student. The export holds the answers of this person and of nobody else.
- [ ] TP-22 Process a deletion request for one student. The answers of the others stay.

## Web services

- [ ] TP-30 Call `mod_quiz_start_attempt` without `preflightdata`: refused. With `prediction_goal` and `prediction_expected`: the attempt starts.
- [ ] TP-31 Open the quiz in the Moodle app. It says that the quiz has a rule the app does not know and offers the browser.
