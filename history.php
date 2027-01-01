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
 * The own guesses and notes in a course.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

use quizaccess_prediction\local\history;

$courseid = required_param('id', PARAM_INT);
$onlynotes = optional_param('notes', 0, PARAM_BOOL);

$course = get_course($courseid);
require_login($course);
if (isguestuser()) {
    throw new moodle_exception('noguest');
}
$url = new moodle_url('/mod/quiz/accessrule/prediction/history.php', ['id' => $courseid]);
$PAGE->set_url($url, $onlynotes ? ['notes' => 1] : []);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('historyheading', 'quizaccess_prediction'));
$PAGE->set_heading($course->fullname);
$PAGE->navbar->add(get_string('historyheading', 'quizaccess_prediction'));

$history = new history($course);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('quizaccess_prediction/history', $history->for_template($onlynotes) + [
    'allurl' => $url->out(false),
    'notesurl' => (new moodle_url($url, ['notes' => 1]))->out(false),
]);
echo $OUTPUT->footer();
