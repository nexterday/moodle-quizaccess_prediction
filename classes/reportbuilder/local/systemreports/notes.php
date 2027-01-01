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

namespace quizaccess_prediction\reportbuilder\local\systemreports;

use core_reportbuilder\local\entities\user;
use core_reportbuilder\local\helpers\database;
use core_reportbuilder\system_report;
use quizaccess_prediction\local\access;
use quizaccess_prediction\reportbuilder\local\entities\note;

/**
 * The list of shared notes of a quiz.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notes extends system_report {
    #[\Override]
    protected function initialise(): void {
        $note = new note();
        $alias = $note->get_table_alias('quizaccess_prediction_note');
        $this->set_main_table('quizaccess_prediction_note', $alias);
        $this->add_entity($note);
        $entry = database::generate_alias();
        $this->add_join("JOIN {quizaccess_prediction_entry} $entry ON $entry.id = $alias.entryid");
        $user = new user();
        $useralias = $user->get_table_alias('user');
        $this->add_entity($user->add_join("JOIN {user} $useralias ON $useralias.id = $entry.userid AND $useralias.deleted = 0"));

        $quiz = database::generate_param_name();
        $this->add_base_condition_sql("$alias.shared = 1 AND $entry.quizid = :$quiz", [$quiz => $this->cm()->instance]);
        if ($groupid = $this->get_parameter('group', 0, PARAM_INT)) {
            $group = database::generate_param_name();
            $this->add_base_condition_sql(
                "$entry.userid IN (SELECT userid FROM {groups_members} WHERE groupid = :$group)",
                [$group => $groupid]
            );
        }
        $this->add_columns_from_entities(['user:fullname', 'note:note', 'note:timemodified']);
        $this->add_filters_from_entities(['user:fullname', 'note:note']);
        $this->set_initial_sort_column('note:timemodified', SORT_DESC);
        $this->set_default_no_results_notice(new \lang_string('sharednone', 'quizaccess_prediction'));
    }

    /**
     * The quiz of this report.
     *
     * @return \stdClass course module
     */
    private function cm(): \stdClass {
        return get_coursemodule_from_id('quiz', $this->get_context()->instanceid, 0, false, MUST_EXIST);
    }

    #[\Override]
    protected function can_view(): bool {
        $context = $this->get_context();
        // The group comes back from the browser with each page, so it is checked here and not only on the page.
        return $context instanceof \context_module && access::can_report($context)
            && access::can_see_group($this->cm(), $this->get_parameter('group', 0, PARAM_INT));
    }
}
