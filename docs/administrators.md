# For administrators

## Install, update, remove

Copy the folder to `mod/quiz/accessrule/prediction`, from Moodle 5.1 on to `public/mod/quiz/accessrule/prediction`, and open *Site administration > Notifications*. Moodle 5.0 to 5.3 and PHP 8.2 to 8.4 are supported. Tested with PostgreSQL and MariaDB.

Nothing changes in existing quizzes until somebody switches the rule on. Uninstalling deletes all guesses and notes; quizzes, attempts and marks stay as they are.

There are no scheduled tasks, no outside services and no files.

## Settings of the site

*Site administration > Plugins > Activity modules > Quiz > Grade prediction*

- **Setting for new quizzes**: what a new quiz starts with. Off at first.
- **Parts on offer**: a part that is switched off is not asked in any quiz, also not where it was chosen before. Switched on again, the quizzes ask as they did.
- **Own settings in a quiz**: if it is off, teachers choose from the presets only. Quizzes that have own settings keep them.
- **Presets for the grade prediction**: your own entries for the list, up to 30. A quiz copies the values when it is saved. Later changes of the preset do not reach it.

## Rights

| Right | Who has it at first | For |
| --- | --- | --- |
| `quizaccess/prediction:manage` | Editing teacher, manager | The setting in a quiz. Without it the field is missing, and saving the quiz keeps what was there |
| `quizaccess/prediction:viewreport` | Teacher, editing teacher, manager | Figures of the class and shared notes. `mod/quiz:viewreports` is needed as well |
| `quizaccess/prediction:exempt` | Teacher, editing teacher, manager | People and groups who start without being asked |

With separate groups, staff without `moodle/site:accessallgroups` are limited to their own groups. Students need nothing except `mod/quiz:attempt`.

## Privacy

Stored for each attempt: goal, guess, second guess, ticked ways to prepare, guesses for sections, the note, whether it is shared, what the person was told about who sees it, and when. Results are not copied; they are read from the quiz when a page is opened. Stored for an exemption: person or group, reason, who entered it, when.

- The data goes with the attempt: deleting an attempt, resetting the course or deleting the quiz removes it.
- Data requests export and delete everything about a person. If somebody who entered exemptions is deleted, the exemptions stay without that name.
- A backup with user data contains all of it. In an anonymised backup, notes and reasons are left out, because people write names into them.
- Events in the log: answered, exemption given or removed, figures viewed, figures downloaded. Goal, guess and note are not in the log.

The source *Grade predictions without names* in the report builder covers the whole site. It contains goal and guesses, but no names, times or results, and only answers whose authors were told about the file.

## Web services and the app

`mod_quiz_start_attempt` works with the rule. Send the fields as `preflightdata`, for example `prediction_goal` and `prediction_expected` as text, or `prediction_skip` with the value 1. Without them the service answers with the message a person would see. The Moodle app does not know the fields and offers to open the quiz in the browser.

## When something looks wrong

| What people say | Look here |
| --- | --- |
| "The quiz does not ask me" | Is the maximum grade 0? Is it asked only before the first attempt? Is the person or group under *Start without a guess*? Is the part switched off for the site? |
| "My result is missing" | The review options of the quiz for the present time, and whether the grade item is hidden in the gradebook |
| "There are no figures" | At least five marked attempts with a guess are needed. The oldest attempt may still wait for a mark. The answers may come from a time when only students could see them |
| "The second question did not come" | More than 30 minutes have passed, or the person has seen the result |

To switch the rule off everywhere at once, take away all *Parts on offer*. Nothing is deleted.
