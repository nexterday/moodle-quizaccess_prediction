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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/backup/moodle2/backup_mod_quiz_access_subplugin.class.php');

/**
 * Puts settings, exemptions and answers into the backup of a quiz.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_quizaccess_prediction_subplugin extends backup_mod_quiz_access_subplugin {
    #[\Override]
    protected function define_quiz_subplugin_structure() {
        $people = $this->get_setting_value('userinfo');
        $settings = new backup_nested_element('quizaccess_prediction_settings', null, ['preset', 'config']);
        $exempts = new backup_nested_element('quizaccess_prediction_exempts');
        $fields = ['userid', 'groupid', 'usermodified', 'reason', 'timemodified'];
        $exempt = new backup_nested_element('quizaccess_prediction_exempt', null, $fields);
        $wrapper = $this->wrapper();
        $wrapper->add_child($settings);
        $wrapper->add_child($exempts);
        $exempts->add_child($exempt);

        $settings->set_source_table('quizaccess_prediction', ['quizid' => backup::VAR_ACTIVITYID]);
        // A reason can say something about a person, so a backup without people or without names goes without it.
        $named = $people && !$this->is_anonymous();
        $exempt->set_source_sql(
            'SELECT userid, groupid, timemodified, ' . ($named ? 'reason, usermodified' : "'' AS reason, 0 AS usermodified") . '
               FROM {quizaccess_prediction_exempt}
              WHERE quizid = ?' . ($people ? '' : ' AND userid = 0') . ' ORDER BY id',
            [backup::VAR_ACTIVITYID]
        );
        $exempt->annotate_ids('user', 'userid');
        $exempt->annotate_ids('user', 'usermodified');
        $exempt->annotate_ids('group', 'groupid');
    }

    #[\Override]
    protected function define_attempt_subplugin_structure() {
        // Quizzes write attempts only into a backup with people, so nothing of this is read without them.
        $entry = new backup_nested_element('quizaccess_prediction_entry', ['id'], [
            'attemptid', 'goal', 'expected', 'expectedafter', 'afterdone', 'timeseen', 'audience', 'skipped', 'timecreated',
        ]);
        $sections = new backup_nested_element('quizaccess_prediction_sections');
        $section = new backup_nested_element('quizaccess_prediction_section', null, ['sectionid', 'expected']);
        $preps = new backup_nested_element('quizaccess_prediction_preps');
        $prep = new backup_nested_element('quizaccess_prediction_prep', null, ['choice']);
        $note = new backup_nested_element('quizaccess_prediction_note', null, ['note', 'shared', 'targetquizid', 'timemodified']);
        $this->wrapper()->add_child($entry);
        $entry->add_child($sections);
        $sections->add_child($section);
        $entry->add_child($preps);
        $preps->add_child($prep);
        $entry->add_child($note);

        $entry->set_source_table('quizaccess_prediction_entry', ['attemptid' => backup::VAR_PARENTID]);
        $section->set_source_table('quizaccess_prediction_section', ['entryid' => backup::VAR_PARENTID]);
        $prep->set_source_table('quizaccess_prediction_prep', ['entryid' => backup::VAR_PARENTID]);
        // People write about themselves and others in their notes. Without names in the backup, these stay out.
        if (!$this->is_anonymous()) {
            $note->set_source_table('quizaccess_prediction_note', ['entryid' => backup::VAR_PARENTID]);
        }
    }

    /**
     * The element everything of this rule goes into.
     *
     * @return backup_nested_element
     */
    private function wrapper(): backup_nested_element {
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $this->get_subplugin_element()->add_child($wrapper);
        return $wrapper;
    }

    /**
     * Whether the backup replaces the names of people.
     *
     * @return bool
     */
    private function is_anonymous(): bool {
        return (bool)$this->get_setting_value('anonymize');
    }
}
