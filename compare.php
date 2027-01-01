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
 * Guess and result of one attempt side by side, and a note for the next time.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use quizaccess_prediction\form\note_form;
use quizaccess_prediction\local\access;
use quizaccess_prediction\local\comparison;
use quizaccess_prediction\local\notes;
use quizaccess_prediction\local\second_guess;

$attemptid = required_param('attempt', PARAM_INT);
$PAGE->set_url('/mod/quiz/accessrule/prediction/compare.php', ['attempt' => $attemptid]);

$attemptobj = quiz_create_attempt_handling_errors($attemptid);
require_login($attemptobj->get_course(), false, $attemptobj->get_cm());
$entry = access::own_entry($attemptobj);
if (!$attemptobj->is_finished()) {
    redirect($attemptobj->view_url());
}
$comparison = new comparison($attemptobj, $entry);
$settings = $comparison->settings;
if (second_guess::is_due($entry, $attemptobj->get_attempt(), $settings)) {
    redirect(new moodle_url('/mod/quiz/accessrule/prediction/after.php', ['attempt' => $attemptid]));
}
$quiz = $attemptobj->get_quiz();
$context = $attemptobj->get_quizobj()->get_context();

$form = null;
$note = notes::of_entry((int)$entry->id);
// A note stays readable and can be deleted after the teacher has switched this part off.
if ($settings->has('reflection') || $note) {
    $canshare = $settings->sharing;
    $chosen = (int)($note->targetquizid ?? notes::NEVER);
    $targets = notes::targets($quiz, $settings, (int)$USER->id, $chosen);
    $form = new note_form($PAGE->url, [
        'starters' => $settings->starters($context),
        'targets' => $targets,
        'canshare' => $canshare,
    ]);
    $form->set_data([
        'note' => $note->note ?? '',
        'target' => $note ? (isset($targets[$chosen]) ? $chosen : notes::NEVER) : array_key_first($targets),
        'shared' => $note->shared ?? 0,
    ]);
    if ($data = $form->get_data()) {
        // Without the box on the page, a note that was shared before is taken back.
        notes::save((int)$entry->id, $data->note, $canshare && !empty($data->shared), (int)$data->target);
        redirect($PAGE->url, get_string('notesaved', 'quizaccess_prediction'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$PAGE->set_title(get_string('compareheading', 'quizaccess_prediction'));
$PAGE->set_heading($attemptobj->get_course()->fullname);
$PAGE->activityheader->set_attrs(['description' => '', 'hidecompletion' => true]);
if ($comparison->result !== null) {
    second_guess::note_seen((int)$USER->id, 0, $attemptid);
}
$history = new moodle_url('/mod/quiz/accessrule/prediction/history.php', ['id' => $attemptobj->get_courseid()]);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('quizaccess_prediction/compare', $comparison->for_template() + [
    'number' => $attemptobj->get_attempt_number(),
    'note' => $form?->render(),
    'historyurl' => $history->out(false),
    'quizurl' => $attemptobj->view_url()->out(false),
]);
echo $OUTPUT->footer();
