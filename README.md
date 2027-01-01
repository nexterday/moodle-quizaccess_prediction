# Grade prediction

> [!NOTE]
> The idea is small: whoever guesses a result first looks at the real one with more interest, and may notice where the two differ.
> There is no confirmed science behind this plugin, and it does not promise better grades. It is made for fun.

A rule for the Moodle quiz. Before an attempt starts, students say which result they aim for and which one they expect.
After the results are out they see how close the guess was.

The guess never changes the grade, and nobody has to give one: "I would rather not say" opens the quiz as well.

Work in progress. Moodle 5.0 to 5.3, PHP 8.2 to 8.4.

## Installation

Copy the folder to `mod/quiz/accessrule/prediction` (from Moodle 5.1 on `public/mod/quiz/accessrule/prediction`) and open
*Site administration > Notifications*. Then choose a setting under *Extra restrictions on attempts* in a quiz.

## Licence

What to try by hand: [test plan](docs/TEST_PLAN.md).

GNU GPL v3 or later. Copyright 2027 Nexterday. Use at your own risk.
