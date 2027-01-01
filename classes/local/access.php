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

use mod_quiz\quiz_attempt;

/**
 * The one place that decides who can open which page.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /**
     * What was entered for an own attempt. Everybody else is refused, staff as well. The login comes before.
     *
     * @param quiz_attempt $attemptobj
     * @return \stdClass the entry
     */
    public static function own_entry(quiz_attempt $attemptobj): \stdClass {
        global $USER;
        $context = $attemptobj->get_quizobj()->get_context();
        $takes = has_any_capability(['mod/quiz:attempt', 'mod/quiz:reviewmyattempts', 'mod/quiz:preview'], $context);
        $own = (int)$attemptobj->get_userid() === (int)$USER->id && $takes;
        $entry = $own ? entries::for_attempt((int)$attemptobj->get_attemptid()) : null;
        // The same answer for a foreign attempt and for one without an entry.
        if (!$entry) {
            throw new \moodle_exception('errornoentry', 'quizaccess_prediction', $attemptobj->view_url());
        }
        return $entry;
    }

    /**
     * Whether somebody can see figures of a class. They contain results, so the right to see results is needed too.
     *
     * @param \context_module $context
     * @return bool
     */
    public static function can_report(\context_module $context): bool {
        return has_all_capabilities(['quizaccess/prediction:viewreport', 'mod/quiz:viewreports'], $context);
    }

    /**
     * Refuses everybody who cannot see figures of a class.
     *
     * @param \context_module $context
     */
    public static function require_report(\context_module $context): void {
        require_capability('quizaccess/prediction:viewreport', $context);
        require_capability('mod/quiz:viewreports', $context);
    }

    /**
     * Whether somebody can see a group of a quiz, or everybody.
     *
     * @param \stdClass|\cm_info $cm
     * @param int $groupid 0 for everybody
     * @return bool
     */
    public static function can_see_group(\stdClass|\cm_info $cm, int $groupid): bool {
        if ($groupid) {
            return isset(groups_get_activity_allowed_groups($cm)[$groupid]);
        }
        return groups_get_activity_groupmode($cm) != SEPARATEGROUPS
            || has_capability('moodle/site:accessallgroups', \context_module::instance($cm->id));
    }

    /**
     * The group that is chosen on a staff page. Without all groups and in none, there is nobody to see.
     *
     * @param \cm_info $cm
     * @return int 0 for everybody
     */
    public static function active_group(\cm_info $cm): int {
        $groupid = (int)groups_get_activity_group($cm, true);
        if (!self::can_see_group($cm, $groupid)) {
            $url = new \moodle_url('/mod/quiz/view.php', ['id' => $cm->id]);
            throw new \moodle_exception('nogroup', 'quizaccess_prediction', $url);
        }
        return $groupid;
    }

    /**
     * All groups of a quiz with their members, whoever looks.
     *
     * @param \cm_info $cm
     * @return array ids of the members by id of the group
     */
    public static function groups(\cm_info $cm): array {
        $groups = groups_get_all_groups($cm->course, 0, $cm->groupingid, 'g.id', true);
        return array_map(fn($group) => array_keys($group->members), $groups);
    }

    /**
     * Whom somebody can exempt: with separate groups, only the own ones.
     *
     * @param \cm_info $cm
     * @return array names of people and names of groups, as HTML by id
     */
    public static function exemptable(\cm_info $cm): array {
        $context = \context_module::instance($cm->id);
        $groups = groups_get_activity_groupmode($cm) == NOGROUPS
            ? groups_get_all_groups($cm->course, 0, $cm->groupingid) : groups_get_activity_allowed_groups($cm);
        $everybody = self::can_see_group($cm, 0);
        if (!$everybody && !$groups) {
            $url = new \moodle_url('/mod/quiz/view.php', ['id' => $cm->id]);
            throw new \moodle_exception('nogroup', 'quizaccess_prediction', $url);
        }
        $fields = \core_user\fields::for_name()->with_identity($context, false);
        $people = get_enrolled_users(
            $context,
            'mod/quiz:attempt',
            $everybody ? 0 : array_keys($groups),
            'u.id' . $fields->get_sql('u')->selects
        );
        $identity = $fields->get_required_fields([\core_user\fields::PURPOSE_IDENTITY]);
        $names = array_map(function ($user) use ($identity) {
            $known = array_filter(array_map(fn($field) => $user->$field ?? '', $identity));
            return s(fullname($user) . ($known ? ' (' . implode(', ', $known) . ')' : ''));
        }, $people);
        \core_collator::asort($names);
        return [$names, array_map(fn($group) => format_string($group->name, true, ['context' => $context]), $groups)];
    }
}
