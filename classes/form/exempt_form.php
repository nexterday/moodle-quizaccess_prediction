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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Lets a person or a group start without being asked.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class exempt_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $mform = $this->_form;
        $name = fn($key) => get_string($key, 'quizaccess_prediction');
        $options = ['multiple' => false, 'noselectionstring' => get_string('none')];
        $mform->addElement('autocomplete', 'person', $name('exemptperson'), ['' => ''] + $this->_customdata['people'], $options);
        if ($this->_customdata['groups']) {
            $mform->addElement('select', 'groupid', $name('exemptgroup'), [0 => get_string('none')] + $this->_customdata['groups']);
        }
        $mform->addElement('text', 'reason', $name('exemptreason'), ['size' => 50, 'maxlength' => 255]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $mform->addRule('reason', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $this->add_action_buttons(false, $name('exemptsave'));
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['person']) === empty($data['groupid'])) {
            $errors['person'] = get_string('errorexempt', 'quizaccess_prediction');
        }
        if (trim($data['reason']) === '') {
            $errors['reason'] = get_string('required');
        }
        return $errors;
    }
}
