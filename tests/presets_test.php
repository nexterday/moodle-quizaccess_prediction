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

namespace quizaccess_prediction;

use mod_quiz\access_manager;
use quizaccess_prediction\local\presets;
use quizaccess_prediction\local\scale;
use quizaccess_prediction\local\settings;
use quizaccess_prediction\local\settings_form;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/prediction_testcase.php');

/**
 * Tests the presets of the site and what the site allows.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\presets::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\settings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\settings_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction::class)]
final class presets_test extends prediction_testcase {
    /**
     * What a quiz asks now.
     *
     * @param int $quizid
     * @return settings
     */
    private function of(int $quizid): settings {
        return settings::from_json(access_manager::load_settings($quizid)['prediction_config']);
    }

    public function test_quiz_keeps_the_values_of_a_deleted_preset(): void {
        presets::save(0, 'First year & <b>lab</b>', (object)['prediction_own_goal' => 1, 'prediction_own_scale' => 'words']);
        $name = array_key_last(presets::names());
        $this->assertSame('First year & lab', presets::names()[$name]);
        set_config('defaultpreset', $name, 'quizaccess_prediction');
        $quiz = $this->quiz(['prediction_preset' => $name]);
        $this->assertSame(scale::WORDS, $this->of((int)$quiz->id)->scale);

        // A later change of the preset does not touch the quiz.
        presets::save((int)substr($name, 1), 'First year', (object)['prediction_own_scale' => 'marks']);
        $this->assertSame(scale::WORDS, $this->of((int)$quiz->id)->scale);
        presets::delete((int)substr($name, 1));
        $this->assertSame(settings::OFF, get_config('quizaccess_prediction', 'defaultpreset'));
        // Saving the form of the quiz again sends the name that no longer exists.
        \quizaccess_prediction::save_settings((object)['id' => $quiz->id, 'prediction_preset' => $name]);
        $this->assertSame($name, access_manager::load_settings((int)$quiz->id)['prediction_preset']);
        $this->assertTrue($this->of((int)$quiz->id)->has('goal'));
    }

    public function test_own_settings(): void {
        $own = [
            'prediction_preset' => 'own', 'prediction_own_goal' => 0, 'prediction_own_expected' => 1, 'prediction_own_prep' => 1,
            'prediction_own_choices' => "Solved exercises\nLab protocol", 'prediction_own_scale' => 'marks',
            'prediction_own_required' => 0, 'prediction_own_attempts' => 'later',
        ];
        $quiz = $this->quiz($own);
        $settings = $this->of((int)$quiz->id);
        $this->assertSame(['expected', 'prep'], array_values(array_filter(settings::PARTS, $settings->has(...))));
        $this->assertSame(['marks', 'later', false], [$settings->scale, $settings->attempts, $settings->required]);
        $expected = array_diff_key($own, ['prediction_preset' => 0]);
        $this->assertEquals($expected, array_intersect_key($settings->form_values(), $own));
        // Off and on again: nothing is lost.
        \quizaccess_prediction::save_settings((object)['id' => $quiz->id, 'prediction_preset' => '']);
        \quizaccess_prediction::save_settings((object)['id' => $quiz->id, 'prediction_preset' => 'own']);
        $this->assertEquals($settings, $this->of((int)$quiz->id));
    }

    public function test_part_switched_off_by_the_site(): void {
        $quiz = $this->quiz();
        set_config('parts', 'expected,prep', 'quizaccess_prediction');
        $attempt = $this->start($quiz, 'mara', ['prediction_expected' => '60', 'prediction_goal' => '90']);
        $this->assertNull(local\entries::for_attempt($attempt->get_attemptid())->goal);
        // Saved without the field, the choice of the teacher is still there when the site allows it again.
        $data = (object)['id' => $quiz->id, 'prediction_preset' => 'own', 'prediction_own_prep' => 0];
        \quizaccess_prediction::save_settings($data);
        unset_config('parts', 'quizaccess_prediction');
        $this->assertTrue($this->of((int)$quiz->id)->has('goal'));
        $this->assertFalse($this->of((int)$quiz->id)->has('prep'));
        set_config('parts', '', 'quizaccess_prediction');
        $this->assertInstanceOf(\mod_quiz\quiz_attempt::class, $this->start($quiz, 'jonas'));
    }

    public function test_form_is_checked(): void {
        $this->assertArrayHasKey('prediction_own_parts', settings_form::validate(['prediction_own_sections' => 1]));
        $with = fn($text) => settings_form::validate(['prediction_own_prep' => 1, 'prediction_own_choices' => $text]);
        $this->assertSame([], $with("a\nb"));
        $this->assertArrayHasKey('prediction_own_choices', $with(" \n"));
        $this->assertArrayHasKey('prediction_own_choices', $with("a\nb\nc\nd\ne\nf\ng"));
        $this->assertArrayHasKey('prediction_own_choices', $with(str_repeat('ä', 301)));
        $this->assertSame([], settings_form::validate(['prediction_own_goal' => 1, 'prediction_own_choices' => '']));
    }
}
