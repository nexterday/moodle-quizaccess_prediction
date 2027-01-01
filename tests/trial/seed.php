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
 * Creates a course in electronics for trying the rule by hand. Deletes a course with the same short name first.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

// The path up to the folder of Moodle is the same for both layouts of the folders.
require(__DIR__ . '/../../../../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/phpunit/classes/util.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/user/lib.php');

[$options, $unknown] = cli_get_params(
    ['password' => '', 'students' => 30, 'course' => 'ELEC', 'taken' => 0, 'help' => false],
    ['h' => 'help']
);
if ($unknown || $options['help'] || $options['password'] === '') {
    cli_writeln('php tests/trial/seed.php --password=<choose one> [--students=30] [--course=ELEC] [--taken=6]');
    cli_writeln('--taken: how many of the eight quizzes everybody has taken already, with a guess before.');
    cli_writeln('Only for a test site: it deletes the course with this short name and creates it again.');
    exit($options['help'] ? 0 : 1);
}
\core\session\manager::set_user(get_admin());
mt_srand(7);
// Nobody at example.com reads the welcome messages.
$CFG->noemailever = true;
set_config('sendcoursewelcomemessage', 0, 'enrol_manual');
$generator = new testing_data_generator();
if ($old = $DB->get_record('course', ['shortname' => $options['course']])) {
    delete_course($old, false);
}
$course = $generator->create_course([
    'shortname' => $options['course'], 'fullname' => 'Electronics 1: circuits & signals', 'numsections' => 4,
]);

// Finds or creates somebody and enrols the person.
$person = function (string $username, string $firstname, string $lastname, string $role) use ($DB, $generator, $course, $options) {
    $user = $DB->get_record('user', ['username' => $username]) ?: $generator->create_user([
        'username' => $username, 'firstname' => $firstname, 'lastname' => $lastname,
        'email' => "$username@example.com", 'password' => $options['password'],
    ]);
    update_internal_user_password($user, $options['password']);
    $generator->enrol_user($user->id, $course->id, $role);
    return $user;
};
$person('teacher', 'Vera', 'Brandt', 'editingteacher');
$person('assistant', 'Tim', 'Okafor', 'teacher');
$first = ['Mara', 'Jonas', 'Lin', 'Aylin', 'Noah', 'Sofia', 'Emeka', 'Hanna', 'Luca', 'Priya', 'Jean-Luc', '<b>Ann</b>', 'ليلى'];
$last = ['Keller', 'Ng', 'O\'Brien', 'Yılmaz', 'van der Berg-Schönenberger', 'Rossi', 'A & B', 'Novák', 'Silva'];
$groups = $students = [];
foreach (['Lab Monday', 'Lab Thursday'] as $name) {
    $groups[] = $generator->create_group(['courseid' => $course->id, 'name' => $name]);
}
for ($i = 1; $i <= $options['students']; $i++) {
    $username = sprintf('e%03d', $i);
    $user = $person($username, $first[($i - 1) % count($first)], $last[($i - 1) % count($last)], 'student');
    groups_add_member($groups[$i % 2]->id, $user->id);
    $students[] = $user;
}

$quizzes = [
    'Week 1: voltage and current' => 'one', 'Week 2: Ohm & Kirchhoff' => 'plan', 'Week 4: capacitors' => 'plan',
    'Week 6: inductors' => 'plan', 'Week 8: filters and resonance' => 'research', 'Week 10: diodes' => 'plan',
    'Week 12: amplifiers' => 'plan', 'Practice final' => 'research',
];
$taken = [];
$questions = $generator->get_plugin_generator('core_question');
foreach (array_keys($quizzes) as $index => $name) {
    $quiz = $generator->create_module('quiz', [
        'course' => $course->id, 'name' => $name, 'section' => intdiv($index, 2) + 1, 'grade' => 20, 'sumgrades' => 0,
        'preferredbehaviour' => 'deferredfeedback', 'prediction_preset' => $quizzes[$name],
    ]);
    $category = $questions->create_question_category(['contextid' => context_module::instance($quiz->cmid)->id]);
    for ($slot = 1; $slot <= 10; $slot++) {
        $question = $questions->create_question('numerical', null, [
            'category' => $category->id, 'name' => "Question $slot",
            'questiontext' => ['text' => '<p>A current of ' . $slot . ' A flows through 2 ohms. What is the voltage in volts?</p>',
                'format' => FORMAT_HTML],
            'answer' => [(string)(2 * $slot)], 'tolerance' => [0.01], 'fraction' => ['1.0'],
            'feedback' => [['text' => '', 'format' => FORMAT_HTML]],
        ]);
        quiz_add_quiz_question($question->id, $quiz, $slot <= 5 ? 1 : 2, 1);
    }
    $quizobj = \mod_quiz\quiz_settings::create((int)$quiz->id);
    $quizobj->get_grade_calculator()->recompute_quiz_sumgrades();
    $DB->set_field('quiz_sections', 'heading', 'Calculating', ['quizid' => $quiz->id]);
    $DB->insert_record('quiz_sections', ['quizid' => $quiz->id, 'firstslot' => 6, 'heading' => 'Reading diagrams, p<0.05',
        'shufflequestions' => 0]);
    $taken[] = $quiz;
    cli_writeln("$name: /mod/quiz/view.php?id=$quiz->cmid");
}
// Everybody takes the first quizzes. Stronger students guess closer, weaker ones expect too much.
$lines = [
    'solve two old exams without the script', 'draw the circuit before calculating, even for p<0.05',
    'start three days earlier & ask in the lab',
];
foreach (array_slice($taken, 0, (int)$options['taken']) as $index => $quiz) {
    $sections = $DB->get_fieldset('quiz_sections', 'id', ['quizid' => $quiz->id]);
    foreach ($students as $number => $user) {
        \core\session\manager::set_user($user);
        $quizobj = \mod_quiz\quiz_settings::create((int)$quiz->id, (int)$user->id);
        $skill = 35 + ($number * 37) % 60;
        $right = max(0, min(10, (int)round(($skill + mt_rand(-15, 15)) / 10)));
        $expected = max(0, min(100, $right * 10 + (int)((95 - $skill) / 4) + mt_rand(-12, 12)));
        $fields = ['prediction_goal' => (string)min(100, $expected + 10), 'prediction_expected' => (string)$expected];
        foreach (array_filter(['d1', 'd2', 'd3', 'd4'], fn($key) => mt_rand(0, 100) < $skill) as $key) {
            $fields["prediction_prep_$key"] = 1;
        }
        foreach ($sections as $section) {
            $fields["prediction_section_$section"] = (string)$expected;
        }
        $manager = $quizobj->get_access_manager(time());
        $manager->validate_preflight_check($number % 15 === 14 ? ['prediction_skip' => 1] : $fields, [], null);
        $manager->notify_preflight_check_passed(null);
        $attempt = \mod_quiz\quiz_attempt::create((int)quiz_prepare_and_start_new_attempt($quizobj, 1, null)->id);
        $end = time() - (count($taken) - $index) * WEEKSECS + $number * MINSECS;
        $answers = [];
        foreach ($attempt->get_slots() as $slot) {
            $answers[$slot] = ['answer' => (string)($slot <= $right ? 2 * $slot : 0)];
        }
        $attempt->process_submitted_actions($end, false, $answers);
        $attempt = \mod_quiz\quiz_attempt::create($attempt->get_attemptid());
        $attempt->process_submit($end, false);
        $attempt->process_grade_submission($end);
        $DB->set_field('quiz_attempts', 'timestart', $end - 20 * MINSECS, ['id' => $attempt->get_attemptid()]);
        $entry = \quizaccess_prediction\local\entries::for_attempt($attempt->get_attemptid());
        if ($number % 4 === 0 && $quizzes[$quiz->name] !== 'one') {
            $text = 'Next time I will ' . $lines[($number + $index) % count($lines)];
            \quizaccess_prediction\local\notes::save((int)$entry->id, $text, $number % 8 === 0, 0);
        }
    }
}
cli_writeln('Course: /course/view.php?id=' . $course->id);
