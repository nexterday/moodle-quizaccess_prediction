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

namespace quizaccess_prediction\local;

/**
 * The ready-made settings a teacher can choose from: those of the plugin and those of the site.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class presets {
    /** @var int How many a site can have. */
    public const MAX = 30;

    /**
     * All of them.
     *
     * @return settings[] by name; those of the site are called "p" and their number
     */
    public static function all(): array {
        $all = settings::presets();
        foreach (self::of_site() as $row) {
            $all["p$row->id"] = settings::from_json($row->config);
        }
        return $all;
    }

    /**
     * The presets of the site.
     *
     * @return \stdClass[]
     */
    public static function of_site(): array {
        global $DB;
        return $DB->get_records('quizaccess_prediction_preset', null, 'name, id', '*', 0, self::MAX);
    }

    /**
     * Names for a menu.
     *
     * @return string[] by name, without "off" and "own settings"
     */
    public static function names(): array {
        $names = [
            settings::ONE => get_string('presetone', 'quizaccess_prediction'),
            settings::PLAN => get_string('presetplan', 'quizaccess_prediction'),
            settings::RESEARCH => get_string('presetresearch', 'quizaccess_prediction'),
        ];
        foreach (self::of_site() as $row) {
            $names["p$row->id"] = html_entity_decode(wording::line($row->name, \context_system::instance()), ENT_QUOTES);
        }
        return $names;
    }

    /**
     * Stores a preset of the site.
     *
     * @param int $id 0 for a new one
     * @param string $name
     * @param \stdClass $data from the form
     */
    public static function save(int $id, string $name, \stdClass $data): void {
        global $DB;
        $old = $id ? $DB->get_record('quizaccess_prediction_preset', ['id' => $id], '*', MUST_EXIST) : null;
        $settings = settings::from_json($old->config ?? null)->with_form($data);
        $row = (object)['name' => $name, 'config' => $settings->to_json()];
        if ($old) {
            $row->id = $id;
            $DB->update_record('quizaccess_prediction_preset', $row);
        } else if ($DB->count_records('quizaccess_prediction_preset') < self::MAX) {
            $DB->insert_record('quizaccess_prediction_preset', $row);
        }
    }

    /**
     * Deletes a preset of the site. Quizzes that were set up with it keep their settings.
     *
     * @param int $id
     */
    public static function delete(int $id): void {
        global $DB;
        $DB->delete_records('quizaccess_prediction_preset', ['id' => $id]);
        if (get_config('quizaccess_prediction', 'defaultpreset') === "p$id") {
            set_config('defaultpreset', settings::OFF, 'quizaccess_prediction');
        }
    }
}
