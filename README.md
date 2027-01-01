# Grade prediction

> [!NOTE]
> The idea is small: whoever guesses a result first looks at the real one with more interest, and may notice where the two differ.
> There is no confirmed science behind this plugin, and it does not promise better grades. It is made for fun.

Before a Moodle quiz, students say which result they aim for and which one they expect. Afterwards both stand next to the real one.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/overview-dark.svg"><img src="docs/images/overview-light.svg" width="100%" alt="Without the plugin a student sees a mark, 12 out of 20. With it, the same mark stands on a ruler next to the goal of 16 and the guess of 14 that the student entered before the quiz."></picture>

Students answer in the window that opens when they start a quiz: about ten seconds. Teachers switch it on with one field in the settings of the quiz. The guess never changes the mark.

## What happens when somebody does not want to guess?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-skip-dark.svg"><img src="docs/images/scene-skip-light.svg" width="100%" alt="The start form of a quiz shows an empty ruler and a box &quot;I would rather not say&quot;. The student ticks the box. The quiz opens like any other."></picture>

Nobody has to do anything. An attempt without a guess counts in no figure.

## What happens while the marks are not out?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-wait-dark.svg"><img src="docs/images/scene-wait-light.svg" width="100%" alt="A student has entered a goal and a guess. While the teacher is still marking, the page shows both and says that the result is not shown yet. Once the quiz shows the mark, it slides in between and the difference is named."></picture>

The teacher marks and opens the results as always. The page follows the review options of the quiz and the gradebook, and it reads the mark each time it is opened. After a regrade it is right at once.

## What happens to what people learn from it?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-note-dark.svg"><img src="docs/images/scene-note-light.svg" width="100%" alt="After a quiz a student writes: next time I will draw it first. Two weeks later, in the start form of the quiz that was chosen, the note stands above the ruler."></picture>

The student writes one sentence and chooses when to see it again: before the next attempt, before another quiz of the course, or only in the own list. Nobody else can read it, unless the student ticks a box to share that one note with the teachers.

## What do teachers get to see?

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/scene-class-dark.svg"><img src="docs/images/scene-class-light.svg" width="100%" alt="With four people the teacher sees no figures. With five people there are rounded averages. With nine people the page still shows the figures of the first five, until there are ten."></picture>

Figures for the class, never the guess of one person: how goal, guess and result compare on average, how many judged themselves well, and how people prepared. Students read before they type who sees what. The numbers in all pictures are examples.

## What it cannot do

- Nobody knows whether people get better at judging themselves with it. It has not been measured, and the plugin has not been used in real courses yet.
- A guess can be a joke. The figures take it as it is.
- Who has never seen the real result has nothing to compare. A quiz that never shows marks is the wrong place for it.
- The Moodle app cannot show the questions. It offers to open the quiz in the browser.
- A teacher who keeps moving people between groups and writes the figures down each time can still find out something about one person. The steps of five make that slow, not impossible.
- There are no extra marks for a good guess, on purpose: they would reward playing safe.

## Set it up

1. Copy the folder to `mod/quiz/accessrule/prediction` (from Moodle 5.1 on `public/mod/quiz/accessrule/prediction`) and open *Site administration > Notifications*.
2. Open the settings of a quiz and go to *Extra restrictions on attempts*.
3. Under *Grade prediction*, choose *One question: the expected result*. That is enough for a start.
4. Try *Learn to plan* when you want goal, preparation and a note as well.

Moodle 5.0 to 5.3, PHP 8.2 to 8.4. No other plugin, no outside service.

Version 1.0.0 passes 95 unit tests with 461 checks on Moodle 5.0 and 5.3, each on PostgreSQL and MariaDB, and 7 browser scenarios with 143 steps. In a trial course, 117 made-up students took a quiz from the guess to the comparison, ten at a time. That does not replace a trial on your own site.

## Where to read on

| You want to | Page |
| --- | --- |
| Use it in a course | [For teachers](docs/teachers.md) |
| Know what happens to your guess | [For students](docs/students.md) |
| Install it, set rights, answer privacy questions | [For administrators](docs/administrators.md) |
| Know why it works this way | [Design decisions](docs/design.md) |
| Repeat the tests | [Test plan](docs/TEST_PLAN.md) |
| Report a fault | [Support](SUPPORT.md) |

## Colophon

| | |
| --- | --- |
| Checks | [![Result of the latest checks](https://img.shields.io/github/actions/workflow/status/nexterday/moodle-quizaccess_prediction/ci.yml?branch=main&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_prediction/actions/workflows/ci.yml) |
| Release | [![Latest release](https://img.shields.io/github/v/release/nexterday/moodle-quizaccess_prediction?include_prereleases&style=flat-square&label=&color=57534c)](https://github.com/nexterday/moodle-quizaccess_prediction/releases), [changes](CHANGELOG.md) |
| Moodle | 5.0, 5.1, 5.2, 5.3 |
| Licence | [GPL 3.0 or later](LICENSE), copyright 2027 Nexterday. Use at your own risk. |
