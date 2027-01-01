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

namespace quizaccess_prediction\form;

use quizaccess_prediction\local\notes;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * A note to oneself after a quiz.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class note_form extends \moodleform {
    #[\Override]
    protected function definition() {
        global $OUTPUT, $PAGE;
        [$mform, $data] = [$this->_form, $this->_customdata];
        $mform->addElement('html', $OUTPUT->render_from_template('quizaccess_prediction/starters', [
            'starters' => array_map(fn($text) => ['text' => $text], $data['starters']),
            'hasstarters' => (bool)$data['starters'],
        ]));
        $attributes = ['rows' => 4, 'maxlength' => notes::LENGTH, 'class' => 'w-100'];
        $mform->addElement('textarea', 'note', get_string('note', 'quizaccess_prediction'), $attributes);
        $mform->setType('note', PARAM_RAW_TRIMMED);
        $mform->addElement('select', 'target', get_string('remind', 'quizaccess_prediction'), $data['targets']);
        if ($data['canshare']) {
            $mform->addElement('advcheckbox', 'shared', '', get_string('share', 'quizaccess_prediction'));
        }
        $who = $data['canshare'] ? 'notewhochoice' : 'notewho';
        $mform->addElement('static', 'who', '', get_string($who, 'quizaccess_prediction'));
        $this->add_action_buttons(false, get_string('notesave', 'quizaccess_prediction'));
        $this->set_display_vertical();
        $PAGE->requires->js_call_amd('quizaccess_prediction/note', 'init');
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        // A browser counts a line break as one character and sends two.
        if (\core_text::strlen(str_replace("\r\n", "\n", $data['note'])) > notes::LENGTH) {
            $errors['note'] = get_string('errorlong', 'quizaccess_prediction', notes::LENGTH);
        }
        return $errors;
    }
}
