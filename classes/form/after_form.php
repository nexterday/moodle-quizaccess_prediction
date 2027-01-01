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

use quizaccess_prediction\local\ruler;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * The question right after handing in.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class after_form extends \moodleform {
    #[\Override]
    protected function definition() {
        global $OUTPUT, $PAGE;
        $mform = $this->_form;
        $mform->updateAttributes(['id' => 'prediction-after']);
        $scale = $this->_customdata['scale'];
        $ruler = ruler::for_choosing($scale, ['expected']);
        $mform->addElement('html', $OUTPUT->render_from_template('quizaccess_prediction/ruler', $ruler));
        ruler::add_field($mform, 'prediction_expected', get_string('expected', 'quizaccess_prediction'), $scale);
        $second = ['customclassoverride' => 'btn-secondary'];
        $mform->addGroup([
            $mform->createElement('submit', 'save', get_string('aftersave', 'quizaccess_prediction')),
            $mform->createElement('submit', 'prediction_skip', get_string('skip', 'quizaccess_prediction'), null, null, $second),
        ], 'buttons', '', ' ', false);
        $this->set_display_vertical();
        $PAGE->requires->js_call_amd('quizaccess_prediction/ruler', 'init');
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['prediction_skip'])) {
            ruler::read($data, 'prediction_expected', $this->_customdata['scale'], true, $errors);
        }
        return $errors;
    }
}
