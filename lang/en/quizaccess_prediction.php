<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Texts of Grade prediction.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['afterheading'] = 'How did it go?';
$string['afterintro'] = 'Before you see the result: what do you expect now?';
$string['aftersave'] = 'Save and go on';
$string['attempts'] = 'When to ask';
$string['attemptsall'] = 'Before every attempt';
$string['attemptsfirst'] = 'Only before the first attempt';
$string['attemptslater'] = 'Only from the second attempt on';
$string['audience'] = 'Who sees the answers';
$string['audience0'] = 'Only the student';
$string['audience1'] = 'The teachers see figures for the class';
$string['audience2'] = 'The same, and they can save all answers without names';
$string['averageafter'] = 'Expected right after';
$string['averageexpected'] = 'Expected before';
$string['averagegoal'] = 'Goal';
$string['averageresult'] = 'Result';
$string['backtoquiz'] = 'Back to the quiz';
$string['choices'] = 'Ways to prepare';
$string['choices_help'] = 'One in each line, up to six. Students can tick several. If you change a text, earlier answers keep the old one. Filters work here, so a line can hold two languages.';
$string['classabove'] = 'Result more than {$a} points better than the guess';
$string['classbelow'] = 'Result more than {$a} points lower than the guess';
$string['classclose'] = 'Within {$a} points of the guess';
$string['classgaps'] = 'How well the class judged itself';
$string['classprep'] = 'How the class prepared';
$string['classprepnote'] = 'The results say who did what, not why: better results can have many causes.';
$string['columnafter'] = 'Expected right after (percent)';
$string['columnexpected'] = 'Expected before (percent)';
$string['columngoal'] = 'Goal (percent)';
$string['columnresult'] = 'Result (percent, range)';
$string['columnsection'] = 'Expected in "{$a}" (percent)';
$string['compareattempt'] = 'Attempt {$a}';
$string['compareheading'] = 'Your guess and your result';
$string['comparelink'] = 'Compare your guess with your result';
$string['compareprep'] = 'How you prepared';
$string['comparesections'] = 'Part by part';
$string['compareskipped'] = 'You did not enter a guess for this attempt.';
$string['comparewaiting'] = 'The result is not shown yet. As soon as the quiz shows it to you, it stands here next to your guess.';
$string['defaultpreset'] = 'Setting for new quizzes';
$string['defaultpreset_desc'] = 'What a new quiz starts with. Teachers can change it in the quiz.';
$string['entityanswer'] = 'Grade prediction';
$string['errorchoices'] = 'Enter at least one and at most {$a} lines.';
$string['errorempty'] = 'Enter a number, or tick "I would rather not say".';
$string['errorexempt'] = 'Choose a person or a group, not both.';
$string['errorlong'] = 'A line can have {$a} characters at most.';
$string['errornoentry'] = 'There is no guess of yours for this attempt.';
$string['errornoparts'] = 'Choose at least one of goal, expected result and preparation.';
$string['errornoprep'] = 'Tick how you have prepared, or "I would rather not say".';
$string['errorrange'] = 'Enter a number between 0 and {$a}.';
$string['errorstarters'] = 'Enter {$a} lines at most.';
$string['eventexemptiongranted'] = 'Exemption from grade prediction given';
$string['eventexemptionremoved'] = 'Exemption from grade prediction removed';
$string['eventpredictionmade'] = 'Grade prediction answered';
$string['eventreportdownloaded'] = 'Grade predictions downloaded';
$string['eventreportviewed'] = 'Grade prediction figures viewed';
$string['exemptgroup'] = 'Group';
$string['exemptheading'] = 'Start without a guess';
$string['exemptintro'] = 'The people and groups in this list start the quiz without being asked. Others do not see that.';
$string['exemptnone'] = 'Nobody is in this list.';
$string['exemptperson'] = 'Person';
$string['exemptreason'] = 'Reason';
$string['exemptremove'] = 'Remove';
$string['exemptremoved'] = 'Removed. The questions come again before the next attempt.';
$string['exemptsave'] = 'Add';
$string['exemptsaved'] = 'Saved. This quiz now starts without questions for them.';
$string['expected'] = 'I expect';
$string['exportheading'] = 'Save answers without names';
$string['exportintro'] = 'One row for each person, in random order. Results are given as ranges, and ranges with fewer than {$a} people are left empty. Like the figures, the file grows in steps of {$a} people.';
$string['exportsave'] = 'Save as';
$string['figuresfew'] = 'Figures appear as soon as {$a} people have handed in a guess and their attempts are marked.';
$string['figuresfrom'] = 'From {$a->number} people. The figures grow in steps of {$a->min} people and are rounded, so nobody can be picked out.';
$string['figuresgroup'] = 'There are no figures for this group: it has fewer than {$a} marked guesses, or the figures would tell something about a few others.';
$string['figuresmore'] = 'How well the class judged itself and how it prepared appears from {$a} people on.';
$string['figuresoff'] = 'Figures for the class are switched off in this quiz.';
$string['gapabove'] = '{$a} better than you expected';
$string['gapbelow'] = '{$a} lower than you expected';
$string['gapsame'] = 'Just what you expected';
$string['gapwordabove'] = 'Better than you expected';
$string['gapwordbelow'] = 'Lower than you expected';
$string['gapwordsame'] = 'About what you expected';
$string['goal'] = 'I aim for';
$string['goalabove'] = '{$a} above your goal';
$string['goalbelow'] = '{$a} to your goal';
$string['goalsame'] = 'You reached your goal';
$string['goalwordabove'] = 'Above your goal';
$string['goalwordbelow'] = 'Your goal was higher';
$string['goalwordsame'] = 'You reached your goal';
$string['hiddenquiz'] = 'A quiz that is hidden now';
$string['historyall'] = 'Guesses and results';
$string['historyempty'] = 'You have not made a guess in this course yet.';
$string['historyheading'] = 'My guesses in this course';
$string['historynonotes'] = 'You have not written a note in this course yet.';
$string['historynotes'] = 'Only my notes';
$string['historysum'] = '{$a->all} results so far: {$a->list}.';
$string['legendafter'] = 'Right after the quiz you expected';
$string['legendexpected'] = 'You expected';
$string['legendgoal'] = 'You aimed for';
$string['legendresult'] = 'Your result';
$string['mark'] = '1 mark';
$string['marks'] = '{$a} marks';
$string['mingroup'] = 'Smallest number of people for a figure';
$string['nogroup'] = 'You are in no group of this quiz, so there is nobody whose figures you can see.';
$string['note'] = 'Note to myself';
$string['noteheading'] = 'What will you do differently?';
$string['notes'] = 'Notes of students';
$string['notesave'] = 'Save the note';
$string['notesaved'] = 'Your note is saved.';
$string['noteschoice'] = 'Private, and students can share single notes with you';
$string['notesprivate'] = 'Always private';
$string['notewho'] = 'Only you can read this note.';
$string['notewhochoice'] = 'Only you can read this note, unless you tick the box.';
$string['openattempts'] = 'People with an open attempt: {$a}. Changes hold for those who have not begun yet.';
$string['outof'] = '{$a->value} out of {$a->max}';
$string['ownsettings'] = 'Own settings in a quiz';
$string['ownsettings_desc'] = 'Teachers can set every part by themselves. If this is off, they choose one of the presets.';
$string['partafter'] = 'A second guess right after handing in, before the result is shown';
$string['partexpected'] = 'Expected result';
$string['partgoal'] = 'Goal';
$string['partprep'] = 'How students have prepared';
$string['partreflection'] = 'A note to oneself after the quiz';
$string['parts'] = 'What to ask';
$string['parts_help'] = '"Section by section" needs a quiz with at least two sections. Students then read their headings before the attempt begins.';
$string['partsections'] = 'Section by section: what they expect for each part of the quiz';
$string['percentvalue'] = '{$a}%';
$string['pluginname'] = 'Grade prediction';
$string['point'] = '1 point';
$string['points'] = '{$a} points';
$string['prediction:exempt'] = 'Let somebody start a quiz without a grade prediction';
$string['prediction:manage'] = 'Change the grade prediction of a quiz';
$string['prediction:viewreport'] = 'See the grade prediction figures of a class';
$string['prepd1'] = 'Read my notes or the textbook again';
$string['prepd2'] = 'Solved exercises';
$string['prepd3'] = 'Tried an old exam or a practice quiz';
$string['prepd4'] = 'Learned with others or explained it to somebody';
$string['prepd5'] = 'Watched a recording or a video';
$string['prepd6'] = 'Not yet';
$string['prepquestion'] = 'How did you prepare? Tick what fits.';
$string['prepresults'] = 'Result: {$a->with} with it, {$a->without} without';
$string['preset'] = 'Grade prediction';
$string['preset_help'] = 'Students say before the quiz which result they expect, and compare it with the real one afterwards. What they enter never changes the grade, and they can start without answering.';
$string['presetadd'] = 'Add a preset';
$string['presetdeleteconfirm'] = 'Delete this preset? Quizzes that were set up with it keep their settings.';
$string['presetdeleted'] = 'The preset is deleted.';
$string['presetedit'] = 'Edit a preset';
$string['presetgone'] = 'Preset that was deleted, settings kept';
$string['presetname'] = 'Name';
$string['presetoff'] = 'Off';
$string['presetone'] = 'One question: the expected result';
$string['presetown'] = 'Own settings';
$string['presetplan'] = 'Learn to plan: goal, expected result, preparation and a note';
$string['presetresearch'] = 'Everything, also section by section and a second guess';
$string['presets'] = 'Presets for the grade prediction';
$string['presetsintro'] = 'Teachers can choose these in the settings of a quiz. A quiz takes over the values when it is saved, so later changes here do not touch it.';
$string['presetsnone'] = 'There is no preset of this site yet. Those of the plugin are always there.';
$string['presetspage'] = 'Grade prediction: presets';
$string['privacy:metadata:afterdone'] = 'Whether the second question was answered.';
$string['privacy:metadata:attemptid'] = 'The attempt the answer belongs to.';
$string['privacy:metadata:audience'] = 'Who may use the answer, as the person was told when answering.';
$string['privacy:metadata:choice'] = 'One way of preparing the person has ticked.';
$string['privacy:metadata:entry'] = 'What a person has entered before an attempt.';
$string['privacy:metadata:entryid'] = 'The answer it belongs to.';
$string['privacy:metadata:exempt'] = 'People who start a quiz without being asked.';
$string['privacy:metadata:exemptgroupid'] = 'The group that is exempted.';
$string['privacy:metadata:exemptuserid'] = 'The person who is exempted.';
$string['privacy:metadata:expected'] = 'The result the person expects, in percent.';
$string['privacy:metadata:expectedafter'] = 'The result the person expected right after the quiz, in percent.';
$string['privacy:metadata:goal'] = 'The result the person aims for, in percent.';
$string['privacy:metadata:note'] = 'A note the person has written after the quiz.';
$string['privacy:metadata:notetext'] = 'The text of the note.';
$string['privacy:metadata:prep'] = 'How a person has prepared.';
$string['privacy:metadata:quizid'] = 'The quiz.';
$string['privacy:metadata:reason'] = 'The reason for the exemption.';
$string['privacy:metadata:section'] = 'What a person expects for the sections of a quiz.';
$string['privacy:metadata:sectionexpected'] = 'The result the person expects for this section, in percent.';
$string['privacy:metadata:sectionid'] = 'The section of the quiz.';
$string['privacy:metadata:shared'] = 'Whether the person lets the teachers read it.';
$string['privacy:metadata:skipped'] = 'Whether the person would rather not say.';
$string['privacy:metadata:targetquizid'] = 'The quiz before which the note comes back.';
$string['privacy:metadata:timecreated'] = 'When it was entered.';
$string['privacy:metadata:timemodified'] = 'When it was changed.';
$string['privacy:metadata:timeseen'] = 'When the person first saw the result.';
$string['privacy:metadata:userid'] = 'The person.';
$string['privacy:metadata:usermodified'] = 'Who entered the exemption.';
$string['remind'] = 'Show me this note';
$string['remindattempt'] = 'Before my next attempt at this quiz';
$string['remindnever'] = 'Only in my notes';
$string['remindquiz'] = 'Before "{$a}"';
$string['reportheading'] = 'Guesses of the class';
$string['required'] = 'Answer';
$string['requiredno'] = 'Students can leave it empty';
$string['requiredyes'] = 'Needed to start; "I would rather not say" counts';
$string['scale'] = 'Scale';
$string['scalemarks'] = 'Marks, as the quiz shows them';
$string['scalepercent'] = 'Percent';
$string['scalewords'] = 'Words in five steps';
$string['sectionnumber'] = 'Part {$a}';
$string['sectionquestion'] = 'What do you expect for each part? You can leave these empty.';
$string['share'] = 'Let my teachers read this note, with my name';
$string['shareabout'] = 'about {$a} of 10';
$string['sharedheading'] = 'Notes students have shared';
$string['sharednone'] = 'Nobody has shared a note.';
$string['sharednote'] = 'Note';
$string['sharefew'] = 'only a few or nobody';
$string['sharemost'] = 'nearly everybody';
$string['siteparts'] = 'Parts on offer';
$string['siteparts_desc'] = 'A part that is switched off here is not asked in any quiz, also not where it was chosen before.';
$string['skip'] = 'I would rather not say';
$string['sourceanswers'] = 'Grade predictions without names';
$string['starter1'] = 'What helped me was';
$string['starter2'] = 'I did not expect';
$string['starter3'] = 'Next time I will';
$string['starters'] = 'Beginnings for the note';
$string['starters_help'] = 'One in each line, up to three. Students put them into their note with one click.';
$string['startersgroup'] = 'You could begin with';
$string['startheading'] = 'Before you start';
$string['startintro0'] = 'Only you see what you enter. It does not change your grade.';
$string['startintro1'] = 'Only you see what you enter. Your teacher sees figures for the class, never for one person. It does not change your grade.';
$string['startintro2'] = 'Your teacher sees figures for the class and can save all answers in a file without names. It does not change your grade.';
$string['startoptional'] = 'You can leave it empty.';
$string['sumabove'] = '{$a} better than you expected';
$string['sumbelow'] = '{$a} lower than you expected';
$string['sumsame'] = '{$a} just as you expected';
$string['unitmarks'] = '(out of {$a})';
$string['unitpercent'] = '(percent)';
$string['unset'] = 'not chosen yet';
$string['word10'] = 'Very little of it';
$string['word30'] = 'Less than half';
$string['word50'] = 'About half';
$string['word70'] = 'Most of it';
$string['word90'] = 'Nearly all of it';
$string['yournote'] = 'Your note from last time';
