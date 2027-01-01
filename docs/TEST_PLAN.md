# Test plan

For people who want to try the rule by hand, take over testing or trace a fault. The boxes stay empty here: tick them in your own copy.

| Tester | Date | Plugin | Moodle, PHP, database | Browsers and devices |
|:--|:--|:--|:--|:--|
| | | | | |

## Test site

Moodle 5.0 to 5.3, PHP 8.2 to 8.4, PostgreSQL or MariaDB. Use a site without real people. You need a course with a teacher and two students, and a quiz
with two true/false questions, one mark each, maximum grade 20, several attempts allowed.

Or let the script make a course. It deletes and creates the course with the given short name. The script is in the repository, not in the zip of a release. From the folder of the plugin inside of Moodle:

```
php tests/trial/seed.php --password=<choose one> --students=30
```

You get "Electronics 1: circuits & signals" with eight quizzes of ten questions in two sections, the staff `teacher` and `assistant`, and the students
`e001`, `e002` and so on. Some names are long, written from right to left or look like code: that is intended.

## Automatic tests

From the folder of Moodle, after the set-up of PHPUnit that moodledev.io describes:

```
vendor/bin/phpunit --testsuite quizaccess_prediction_testsuite
vendor/bin/phpunit --filter test_attempt_prepared_before_the_opening --testsuite quizaccess_prediction_testsuite
```

A pass ends with `OK` and names no skipped test. The browser tests run with the tag `@quizaccess_prediction`.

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

- [ ] TP-11 Drag both handles of the ruler. The fields follow. Type into a field: the handle follows. Before the first touch the handle is empty.
- [ ] TP-12 The same with the keyboard only: arrow keys move a handle, Enter chooses the place it stands on.
- [ ] TP-13 The same on a phone, in dark mode and in a language that is read from right to left. Nothing is cut off.
- [ ] TP-14 Switch JavaScript off. Two fields and the boxes are enough to start.
- [ ] TP-15 Words as scale: five words on the ruler and in the menu.
- [ ] TP-16 Marks as scale in a quiz with maximum grade 7.25: the handle reaches 7.25.
- [ ] TP-17 A quiz with two sections, one without a heading: it is called by its number. A section without marks is not asked.
- [ ] TP-18 Open the start form, let the session end (log out in another tab), then send the form. The login page opens and nothing is stored.
- [ ] TP-19 Open the start form as a student. Change the preset as a teacher. Send the form: it comes back with the new questions, and no attempt has
  begun. If the teacher has switched the rule off meanwhile, the attempt starts.

## After the attempt

- [ ] TP-50 In a quiz with *Everything*: hand in. Before the review, one question asks for the result again. Answer: the review opens.
- [ ] TP-51 Hand in again and press *I would rather not say*. The question does not come back.
- [ ] TP-52 Hand in, open the gradebook in another tab before answering, then reload. The question is gone, because the result has been seen.
- [ ] TP-53 Open *Compare your guess with your result* from the start page of the quiz and from the review. Goal, guess and result stand on one ruler, and
  the difference is a sentence that fits the figures.
- [ ] TP-54 Take *Marks* out of the review options of the quiz. The page shows the guess and says that the result is not shown yet, without a reason.
- [ ] TP-55 Show the marks again, but hide the grade item in the gradebook. Same as before.
- [ ] TP-56 Change a mark by hand or regrade. The page shows the new result at once.
- [ ] TP-57 Write a note with one of the beginnings, choose *Before my next attempt at this quiz*, and start again. The note stands above the ruler.
- [ ] TP-58 Choose another quiz of the course for the note. It comes back there and not here.
- [ ] TP-59 Type `<script>alert(1)</script>` and `p<0.05` as a note. Both are shown as typed.
- [ ] TP-60 Empty the note and save. It is gone.
- [ ] TP-61 Open the address of the page with the number of an attempt of somebody else, as a student and as a teacher. Both are refused.

## Own history

- [ ] TP-70 Open *My guesses in this course* from the quiz. All attempts with a guess are there, newest first, each with its ruler.
- [ ] TP-71 From three results on, one sentence says how often the result was better, lower or the same.
- [ ] TP-72 Hide one of the quizzes as teacher. Its name, guess and result are gone for the student, the own note stays.
- [ ] TP-73 *Only my notes* shows all notes of the course, also in the print preview of the browser.
- [ ] TP-74 Hide the marks of one quiz. Its guess stays, without result and without a sentence, and the sum at the top leaves it out.

## Figures of the class

- [ ] TP-80 Open *Guesses of the class* with 4 marked guesses: no figures, and the reason. With 5: averages. With 10: also how the class judged itself and prepared.
- [ ] TP-81 With 12 guesses the page says "From 10 people". The next one changes nothing until there are 15.
- [ ] TP-82 With separate groups: an assistant sees the own group only. Somebody in no group is refused.
- [ ] TP-83 A group of 5 in a class of 9 shows no figures, because the page for all would give away the other 4.
- [ ] TP-84 A student opens the address of the page: refused.
- [ ] TP-85 Switch to *Only the student*. The figures are gone. Switch back: answers given meanwhile are not counted, because these people were told that nobody sees them.
- [ ] TP-86 Share a note as a student. It stands in the list of the teacher with the name. Take the tick away: it is gone.
- [ ] TP-87 *Save answers without names*: no name, no time, results as ranges, few results left empty, another order each time.
- [ ] TP-88 Report builder: a report from *Grade predictions without names* lists only answers from quizzes that allow the file.

## Start without a guess

- [ ] TP-90 Exempt one person with a reason. The quiz starts without questions for this person and with them for the others.
- [ ] TP-91 The same for a group. Somebody who joins the group later is exempted as well.
- [ ] TP-92 Remove the exemption. The questions are back before the next attempt.
- [ ] TP-93 With separate groups, an assistant can choose only people of the own group.

## Settings

- [ ] TP-40 Choose *Learn to plan*, then *Own settings*: the fields start with the values of the preset.
- [ ] TP-41 Change one way to prepare after somebody has ticked it. The data export of this person still shows the old text.
- [ ] TP-42 While a student is in an attempt, open the settings. They say how many people have an open attempt.
- [ ] TP-43 As an administrator, add a preset, use it in a quiz and delete it. The quiz keeps its settings, also after saving its form again.
- [ ] TP-44 Switch a part off for the site. No quiz asks for it. Switch it on again: the quizzes ask as before.
- [ ] TP-45 Switch *Own settings in a quiz* off. A teacher can only choose presets; a quiz with own settings keeps them.
- [ ] TP-46 Take the right `quizaccess/prediction:manage` from a teacher. The setting is gone from the form and stays as it was after saving.
- [ ] TP-47 Take away every part under *Parts on offer* for the whole site. Quizzes that use the rule start without a question. Put the parts back: they ask again.

## Deleting

- [ ] TP-20 Delete one attempt in the quiz report, reset the course with *Delete all quiz attempts*, and delete a quiz. The table
  `quizaccess_prediction_entry` keeps nothing that belonged to them.
- [ ] TP-21 Under *Privacy and policies*, request the data of a student. The export holds the answers of this person and of nobody else.
- [ ] TP-22 Process a deletion request for one student. The answers of the others stay.
- [ ] TP-23 The same for a teacher who has entered an exemption: the exemption stays, without the name of the teacher.

## Copies

- [ ] TP-25 Duplicate a quiz in its course. The copy asks the same questions, and nobody has answered in it.
- [ ] TP-26 Back up the course with users and restore it as a new one. Guesses, sections, preparation, notes and exemptions are there. A note that waited for
  another quiz waits for the copy of that quiz.
- [ ] TP-27 Back up without users. Settings are there; people, reasons and guesses are not.
- [ ] TP-28 Back up with users and *Anonymize information*. Search `quiz.xml` in the file for the text of a note and of a reason: neither is in it.
- [ ] TP-29 Restore on another site a quiz that used a preset of the first site. The quiz has *Own settings* with the same values.

## Web services

- [ ] TP-30 Call `mod_quiz_start_attempt` without `preflightdata`: refused. With `prediction_goal` and `prediction_expected`: the attempt starts.
- [ ] TP-31 Open the quiz in the Moodle app. It says that the quiz has a rule the app does not know and offers the browser.
- [ ] TP-32 Send the start form three times at the same moment, as an impatient person does with the button. One attempt exists, with one guess.

## Real test

A whole term with a full lecture hall. Run it before a release on a site without real people.

**Data.** `php tests/trial/seed.php --password=<choose one> --students=120 --taken=6`. Six of the eight quizzes are then finished by everybody, with
guesses, preparation and notes. The last two are left for the trial.

**Steps**

1. Let all 120 students take *Practice final* through the web pages, ten at a time: log in, guess, answer, hand in, second guess, comparison, a note,
   own history. Every twentieth person would rather not say.
2. As `teacher`, open the figures of the class and save the file. People who did not want to say are in neither.
3. Change *Week 12: amplifiers* through all three presets, then through own settings with one part after the other switched off. After each change, one
   student takes the quiz from start to end.
4. Go through the roles: students on staff pages, an assistant without a group and with one, a comparison that belongs to somebody else.
5. Hide the marks in the quiz, then in the gradebook, then mark an attempt by hand.
6. Let Moodle prepare the attempts of a quiz before it opens. Then everybody starts within a minute.
7. Back up the course on the command line and restore it twice. Reset one copy, delete a quiz in it.
8. Switch the performance information of Moodle on and compare the number of database queries for a group of 15, for 60 and for 120 people.

**Passed when** no page shows an error or a notice, each guess belongs to the attempt of its person, the copies hold the same numbers as the original,
and the number of queries does not grow with the class.

### Measured figures

Version 1.0.0, 1 January 2027, Moodle 5.3 with PHP 8.3 and PostgreSQL, all on one laptop that was busy with other work at the same time.

| What | Figure |
|:--|:--|
| 117 students take a quiz from login to history, ten at a time | 92 seconds, 2301 requests, median 0.35 s, 95 of 100 within 0.8 s |
| 119 students start prepared attempts, twelve at a time | 42 seconds, 955 requests, median 0.44 s, 95 of 100 within 1.2 s |
| Figures of the class for 15, 60 and 120 people | 62, 61 and 60 queries |
| Own history with seven results | 129 queries |
| Start page of the quiz with the rule and without it | 60 and 56 queries |
| Backup restored twice | 877 guesses, 188 notes, 490 guesses for sections, the same in each copy |
