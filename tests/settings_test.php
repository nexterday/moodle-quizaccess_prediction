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
use quizaccess_prediction\local\scale;
use quizaccess_prediction\local\settings;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/prediction_testcase.php');

/**
 * Tests the settings of a quiz and the scale.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\settings::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\scale::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction::class)]
final class settings_test extends prediction_testcase {
    /**
     * What people type.
     *
     * @return array
     */
    public static function typed_provider(): array {
        return [
            'whole' => ['72', 72.0],
            'decimal point' => ['72.5', 72.5],
            'decimal comma' => ['72,5', 72.5],
            'with sign and blanks' => [" 72 %\u{00A0}", 72.0],
            'zero' => ['0', 0.0],
            'all' => ['100', 100.0],
            'above' => ['100.1', null],
            'negative' => ['-1', null],
            'two readings' => ['1,000', null],
            'word' => ['good', null],
            'power' => ['1e1', null],
            'empty' => ['', null],
        ];
    }

    /**
     * Reads typed numbers.
     *
     * @param string $typed
     * @param float|null $percent
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('typed_provider')]
    public function test_typed_numbers(string $typed, ?float $percent): void {
        $this->assertSame($percent, (new scale(scale::PERCENT))->parse($typed));
    }

    public function test_marks(): void {
        $scale = new scale(scale::MARKS, 6.0, 2);
        $this->assertSame(75.0, $scale->parse('4.5'));
        $this->assertNull($scale->parse('6.01'));
        $this->assertSame('4.5 out of 6', $scale->format(75.0));
        $this->assertSame('4.5', $scale->number(75.0));
        $this->assertSame('73%', (new scale(scale::PERCENT))->format(72.5));
        $this->assertNull((new scale(scale::MARKS, 0.0))->parse('0'));
        // The best result is always one of the steps of the ruler.
        foreach ([6.0 => 0.1, 20.0 => 0.5, 90.0 => 1.0] as $grade => $step) {
            $this->assertEqualsWithDelta($step, (new scale(scale::MARKS, $grade))->step(), 0.0001);
        }
        $this->assertEqualsWithDelta(0.0725, (new scale(scale::MARKS, 7.25))->step(), 0.0001);
        $words = new scale(scale::WORDS);
        $this->assertSame(['Very little of it', 'Nearly all of it'], [$words->format(0.0), $words->format(100.0)]);
        $this->assertCount(5, $words->marks());
    }

    public function test_unknown_values_fall_back(): void {
        foreach (['', 'null', '[]', '{"parts":"x","scale":["a"],"required":null}', '{broken'] as $json) {
            $settings = settings::from_json($json);
            $this->assertFalse($settings->has('goal'));
            $this->assertSame(scale::PERCENT, $settings->scale);
            $this->assertTrue($settings->required);
        }
        $this->assertFalse($settings->has('steal'));
        $plan = settings::presets()[settings::PLAN];
        $this->assertEquals($plan, settings::from_json($plan->to_json()));
    }

    public function test_save_and_load(): void {
        global $DB;
        $quiz = $this->quiz();
        $this->assertSame(settings::PLAN, access_manager::load_settings((int)$quiz->id)['prediction_preset']);
        // Without the field the setting stays.
        \quizaccess_prediction::save_settings((object)['id' => $quiz->id]);
        $this->assertSame(settings::PLAN, access_manager::load_settings((int)$quiz->id)['prediction_preset']);
        \quizaccess_prediction::save_settings((object)['id' => $quiz->id, 'prediction_preset' => 'invented']);
        $this->assertEmpty(access_manager::load_settings((int)$quiz->id)['prediction_preset']);
        $this->assertSame(1, $DB->count_records('quizaccess_prediction'));
    }
}
