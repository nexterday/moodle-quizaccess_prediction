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

use quizaccess_prediction\local\settings;
use quizaccess_prediction\local\settings_form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * The form for a preset of the site.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class preset_form extends \moodleform {
    #[\Override]
    protected function definition() {
        $row = $this->_customdata['row'];
        $mform = $this->_form;
        $mform->addElement('hidden', 'id', $row->id ?? 0);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'name', get_string('presetname', 'quizaccess_prediction'), ['size' => 50, 'maxlength' => 100]);
        $mform->setType('name', PARAM_RAW_TRIMMED);
        $mform->addRule('name', null, 'required');
        $mform->addRule('name', get_string('maximumchars', '', 100), 'maxlength', 100);
        $mform->setDefault('name', $row->name ?? '');
        $values = $row ? settings::from_json($row->config) : settings::presets()[settings::PLAN];
        settings_form::add_fields($mform, $values);
        $this->add_action_buttons();
    }

    #[\Override]
    public function validation($data, $files) {
        return parent::validation($data, $files) + settings_form::validate($data);
    }
}
