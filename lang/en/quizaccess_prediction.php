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

$string['attempts'] = 'When to ask';
$string['attemptsall'] = 'Before every attempt';
$string['attemptsfirst'] = 'Only before the first attempt';
$string['attemptslater'] = 'Only from the second attempt on';
$string['choices'] = 'Ways to prepare';
$string['choices_help'] = 'One in each line, up to six. Students can tick several. If you change a text, earlier answers keep the old one. Filters work here, so a line can hold two languages.';
$string['defaultpreset'] = 'Setting for new quizzes';
$string['defaultpreset_desc'] = 'What a new quiz starts with. Teachers can change it in the quiz.';
$string['errorchoices'] = 'Enter at least one and at most {$a} lines.';
$string['errorempty'] = 'Enter a number, or tick "I would rather not say".';
$string['errorlong'] = 'A line can have {$a} characters at most.';
$string['errornoparts'] = 'Choose at least one of goal, expected result and preparation.';
$string['errornoprep'] = 'Tick how you have prepared, or "I would rather not say".';
$string['errorrange'] = 'Enter a number between 0 and {$a}.';
$string['expected'] = 'I expect';
$string['goal'] = 'I aim for';
$string['openattempts'] = 'People with an open attempt: {$a}. Changes hold for those who have not begun yet.';
$string['outof'] = '{$a->value} out of {$a->max}';
$string['ownsettings'] = 'Own settings in a quiz';
$string['ownsettings_desc'] = 'Teachers can set every part by themselves. If this is off, they choose one of the presets.';
$string['partexpected'] = 'Expected result';
$string['partgoal'] = 'Goal';
$string['partprep'] = 'How students have prepared';
$string['parts'] = 'What to ask';
$string['parts_help'] = '"Section by section" needs a quiz with at least two sections. Students then read their headings before the attempt begins.';
$string['partsections'] = 'Section by section: what they expect for each part of the quiz';
$string['percentvalue'] = '{$a}%';
$string['pluginname'] = 'Grade prediction';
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
$string['presetplan'] = 'Learn to plan: goal, expected result and preparation';
$string['presetresearch'] = 'Everything, also section by section';
$string['presets'] = 'Presets for the grade prediction';
$string['presetsintro'] = 'Teachers can choose these in the settings of a quiz. A quiz takes over the values when it is saved, so later changes here do not touch it.';
$string['presetsnone'] = 'There is no preset of this site yet. Those of the plugin are always there.';
$string['presetspage'] = 'Grade prediction: presets';
$string['privacy:metadata:attemptid'] = 'The attempt the answer belongs to.';
$string['privacy:metadata:choice'] = 'One way of preparing the person has ticked.';
$string['privacy:metadata:entry'] = 'What a person has entered before an attempt.';
$string['privacy:metadata:entryid'] = 'The answer it belongs to.';
$string['privacy:metadata:expected'] = 'The result the person expects, in percent.';
$string['privacy:metadata:goal'] = 'The result the person aims for, in percent.';
$string['privacy:metadata:prep'] = 'How a person has prepared.';
$string['privacy:metadata:quizid'] = 'The quiz.';
$string['privacy:metadata:section'] = 'What a person expects for the sections of a quiz.';
$string['privacy:metadata:sectionexpected'] = 'The result the person expects for this section, in percent.';
$string['privacy:metadata:sectionid'] = 'The section of the quiz.';
$string['privacy:metadata:skipped'] = 'Whether the person would rather not say.';
$string['privacy:metadata:timecreated'] = 'When it was entered.';
$string['privacy:metadata:userid'] = 'The person.';
$string['required'] = 'Answer';
$string['requiredno'] = 'Students can leave it empty';
$string['requiredyes'] = 'Needed to start; "I would rather not say" counts';
$string['scale'] = 'Scale';
$string['scalemarks'] = 'Marks, as the quiz shows them';
$string['scalepercent'] = 'Percent';
$string['scalewords'] = 'Words in five steps';
$string['sectionnumber'] = 'Part {$a}';
$string['sectionquestion'] = 'What do you expect for each part? You can leave these empty.';
$string['siteparts'] = 'Parts on offer';
$string['siteparts_desc'] = 'A part that is switched off here is not asked in any quiz, also not where it was chosen before.';
$string['skip'] = 'I would rather not say';
$string['startheading'] = 'Before you start';
$string['startintro'] = 'Only you see what you enter. Your teacher sees figures for the class, never for one person. It does not change your grade.';
$string['startoptional'] = 'You can leave it empty.';
$string['unitmarks'] = '(out of {$a})';
$string['unitpercent'] = '(percent)';
$string['unset'] = 'not chosen yet';
$string['word10'] = 'Very little of it';
$string['word30'] = 'Less than half';
$string['word50'] = 'About half';
$string['word70'] = 'Most of it';
$string['word90'] = 'Nearly all of it';
