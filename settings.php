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

/**
 * Settings of the site.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

use quizaccess_prediction\local\presets;
use quizaccess_prediction\local\settings;

if ($hassiteconfig) {
    if ($ADMIN->fulltree) {
        // While the plugin is being installed, its tables do not exist yet.
        $names = get_config('quizaccess_prediction', 'version') ? presets::names() : [];
        $settings->add(new admin_setting_configselect(
            'quizaccess_prediction/defaultpreset',
            get_string('defaultpreset', 'quizaccess_prediction'),
            get_string('defaultpreset_desc', 'quizaccess_prediction'),
            settings::OFF,
            [settings::OFF => get_string('presetoff', 'quizaccess_prediction')] + $names
        ));
        $settings->add(new admin_setting_configcheckbox(
            'quizaccess_prediction/ownsettings',
            get_string('ownsettings', 'quizaccess_prediction'),
            get_string('ownsettings_desc', 'quizaccess_prediction'),
            1
        ));
        $parts = [];
        foreach (settings::PARTS as $part) {
            $parts[$part] = get_string("part$part", 'quizaccess_prediction');
        }
        $settings->add(new admin_setting_configmulticheckbox(
            'quizaccess_prediction/parts',
            get_string('siteparts', 'quizaccess_prediction'),
            get_string('siteparts_desc', 'quizaccess_prediction'),
            array_fill_keys(settings::PARTS, 1),
            $parts
        ));
    }
    $ADMIN->add('modsettingsquizcat', new admin_externalpage(
        'quizaccess_prediction_presets',
        get_string('presetspage', 'quizaccess_prediction'),
        new moodle_url('/mod/quiz/accessrule/prediction/presets.php')
    ));
}
