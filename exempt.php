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
 * People and groups who start without being asked.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use core\output\notification;
use quizaccess_prediction\form\exempt_form;
use quizaccess_prediction\local\access;
use quizaccess_prediction\local\exemptions;

$cmid = required_param('id', PARAM_INT);
$remove = optional_param('remove', 0, PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'quiz');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('quizaccess/prediction:exempt', $context);
$PAGE->set_url('/mod/quiz/accessrule/prediction/exempt.php', ['id' => $cmid]);

[$people, $groups] = access::exemptable($cm);
$quiz = $DB->get_record('quiz', ['id' => $cm->instance], '*', MUST_EXIST);
$everybody = access::can_see_group($cm, 0);
// Without all groups, only the own ones. With them, also people who have left the course since.
$rows = exemptions::visible((int)$quiz->id, $everybody ? null : array_keys($people), $everybody ? null : array_keys($groups));
if ($remove && isset($rows[$remove])) {
    require_sesskey();
    exemptions::remove($rows[$remove], $context);
    redirect($PAGE->url, get_string('exemptremoved', 'quizaccess_prediction'), null, notification::NOTIFY_SUCCESS);
}
$form = new exempt_form($PAGE->url, ['people' => $people, 'groups' => $groups]);
if ($data = $form->get_data()) {
    exemptions::grant($quiz, $context, (int)$data->person, (int)($data->groupid ?? 0), trim($data->reason));
    redirect($PAGE->url, get_string('exemptsaved', 'quizaccess_prediction'), null, notification::NOTIFY_SUCCESS);
}

$names = [];
foreach ($rows as $row) {
    $user = $row->userid ? core_user::get_user($row->userid) : null;
    $group = $row->groupid ? format_string(groups_get_group_name($row->groupid), true, ['context' => $context]) : '';
    $by = core_user::get_user($row->usermodified);
    $names[] = [
        'id' => $row->id,
        'name' => $user ? s(fullname($user)) : $group,
        'reason' => $row->reason,
        'by' => $by ? fullname($by) : '',
        'date' => userdate($row->timemodified, get_string('strftimedate', 'langconfig')),
    ];
}
$PAGE->set_title(get_string('exemptheading', 'quizaccess_prediction'));
$PAGE->set_heading($course->fullname);
$PAGE->activityheader->set_attrs(['description' => '', 'hidecompletion' => true]);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('exemptheading', 'quizaccess_prediction'), 3);
echo html_writer::tag('p', get_string('exemptintro', 'quizaccess_prediction'));
$form->display();
echo $OUTPUT->render_from_template('quizaccess_prediction/exempt', [
    'url' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'hasrows' => (bool)$names,
    'rows' => $names,
]);
echo $OUTPUT->footer();
