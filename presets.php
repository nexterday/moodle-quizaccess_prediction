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
 * Presets of the site: list, edit, delete.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use quizaccess_prediction\form\preset_form;
use quizaccess_prediction\local\presets;
use quizaccess_prediction\local\wording;

// Checks the login and the right to change the configuration of the site.
admin_externalpage_setup('quizaccess_prediction_presets');

$edit = optional_param('edit', null, PARAM_INT);
$delete = optional_param('delete', 0, PARAM_INT);
$url = new moodle_url('/mod/quiz/accessrule/prediction/presets.php');

if ($delete && data_submitted()) {
    require_sesskey();
    presets::delete($delete);
    redirect($url, get_string('presetdeleted', 'quizaccess_prediction'));
}

if ($edit !== null) {
    $row = $edit ? $DB->get_record('quizaccess_prediction_preset', ['id' => $edit], '*', MUST_EXIST) : null;
    $form = new preset_form(new moodle_url($url, ['edit' => $edit]), ['row' => $row]);
    if ($form->is_cancelled()) {
        redirect($url);
    }
    if ($data = $form->get_data()) {
        presets::save($edit, $data->name, $data);
        redirect($url, get_string('changessaved'));
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string($edit ? 'presetedit' : 'presetadd', 'quizaccess_prediction'));
    $form->display();
    echo $OUTPUT->footer();
    die();
}

$rows = [];
foreach (presets::of_site() as $row) {
    $rows[] = [
        'id' => $row->id,
        'name' => wording::line($row->name, context_system::instance()),
        'editurl' => (new moodle_url($url, ['edit' => $row->id]))->out(false),
    ];
}
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('presets', 'quizaccess_prediction'));
echo $OUTPUT->render_from_template('quizaccess_prediction/presets', [
    'presets' => $rows,
    'haspresets' => (bool)$rows,
    'canadd' => count($rows) < presets::MAX,
    'addurl' => (new moodle_url($url, ['edit' => 0]))->out(false),
    'url' => $url->out(false),
    'sesskey' => sesskey(),
]);
echo $OUTPUT->footer();
