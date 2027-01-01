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

namespace quizaccess_prediction\reportbuilder\local\entities;

use core_reportbuilder\local\entities\base;
use core_reportbuilder\local\filters\text;
use core_reportbuilder\local\helpers\format;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;

/**
 * Notes students have shared with their teachers.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class note extends base {
    #[\Override]
    protected function get_default_tables(): array {
        return ['quizaccess_prediction_note'];
    }

    #[\Override]
    protected function get_default_entity_title(): lang_string {
        return new lang_string('note', 'quizaccess_prediction');
    }

    #[\Override]
    public function initialise(): base {
        global $DB;
        $alias = $this->get_table_alias('quizaccess_prediction_note');
        $title = new lang_string('sharednote', 'quizaccess_prediction');
        $this->add_column((new column('note', $title, $this->get_entity_name()))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_LONGTEXT)
            ->add_field("$alias.note")
            ->add_callback(static fn(?string $note): string => nl2br(s($note))));
        $this->add_column((new column('timemodified', new lang_string('date'), $this->get_entity_name()))
            ->add_joins($this->get_joins())
            ->set_type(column::TYPE_TIMESTAMP)
            ->add_field("$alias.timemodified")
            ->set_is_sortable(true)
            ->add_callback([format::class, 'userdate'], get_string('strftimedatetimeshort', 'langconfig')));
        $field = $DB->sql_cast_to_char("$alias.note");
        $filter = new filter(text::class, 'note', $title, $this->get_entity_name(), $field);
        $this->add_filter($filter->add_joins($this->get_joins()));
        return $this;
    }
}
