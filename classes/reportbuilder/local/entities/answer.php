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
use core_reportbuilder\local\filters\number;
use core_reportbuilder\local\report\column;
use core_reportbuilder\local\report\filter;
use lang_string;

/**
 * Answers for the report builder, without the person and without the result.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class answer extends base {
    #[\Override]
    protected function get_default_tables(): array {
        return ['quizaccess_prediction_entry'];
    }

    #[\Override]
    protected function get_default_entity_title(): lang_string {
        return new lang_string('entityanswer', 'quizaccess_prediction');
    }

    #[\Override]
    public function initialise(): base {
        $alias = $this->get_table_alias('quizaccess_prediction_entry');
        foreach (['goal' => 'columngoal', 'expected' => 'columnexpected', 'expectedafter' => 'columnafter'] as $field => $key) {
            $title = new lang_string($key, 'quizaccess_prediction');
            $this->add_column((new column($field, $title, $this->get_entity_name()))
                ->add_joins($this->get_joins())
                ->set_type(column::TYPE_FLOAT)
                ->add_field("$alias.$field")
                ->set_is_sortable(true)
                ->add_callback(static fn(?float $value): string => $value === null ? '' : format_float($value, 0)));
            $filter = (new filter(number::class, $field, $title, $this->get_entity_name(), "$alias.$field"))
                ->add_joins($this->get_joins());
            $this->add_filter($filter)->add_condition($filter);
        }
        return $this;
    }
}
