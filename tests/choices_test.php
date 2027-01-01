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

use quizaccess_prediction\local\choices;
use quizaccess_prediction\local\wording;

/**
 * Tests the ways to prepare and other texts of staff.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\choices::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\quizaccess_prediction\local\wording::class)]
final class choices_test extends \advanced_testcase {
    public function test_changed_text_gets_a_new_key(): void {
        $context = \context_system::instance();
        $list = choices::standard()->edit("Solved exercises\nLab protocol\n\nLab protocol\n  Not yet ");
        $this->assertSame(['d2', 'c1', 'd6'], array_keys($list->labels($context)));
        $list = $list->edit("Lab protocols\nSolved exercises");
        $this->assertSame(['c2', 'd2'], array_keys($list->labels($context)));
        // What somebody ticked before keeps its text.
        $this->assertSame('Lab protocol', $list->labels($context, true)['c1']);
        // The old text comes back with its old key, and a new one never takes a used key.
        $list = choices::clean(json_decode(json_encode($list->export()), true))->edit("Lab protocol\nAsked the tutor");
        $this->assertSame(['c1', 'c3'], array_keys($list->labels($context)));
        $this->assertSame("Lab protocol\nAsked the tutor", $list->as_text());
    }

    public function test_stored_data_is_checked(): void {
        $context = \context_system::instance();
        $wrong = [['key' => 'd7'], ['key' => 'c1'], ['key' => "c1\n", 'text' => 'a']];
        foreach ([null, 'x', [1, 'a'], [['key' => ['c1']]], $wrong] as $raw) {
            $this->assertSame([], choices::clean($raw)->labels($context));
        }
        $many = array_map(fn($number) => ['key' => "c$number", 'text' => "Way $number"], range(1, 9));
        $this->assertCount(choices::MAX, choices::clean($many)->labels($context));
        $this->assertCount(9, choices::clean($many)->labels($context, true));
    }

    public function test_texts_of_staff(): void {
        $context = \context_system::instance();
        $this->assertSame('A &amp; B, p&lt;0.05', wording::line('A & B, p<0.05', $context));
        $this->assertSame('Ann', wording::line('<b>Ann</b>', $context));
        $this->assertStringNotContainsString('<script', wording::line('<script>alert(1)</script>', $context));
        $this->assertSame(['a', 'b'], wording::split("a\r\n\r\n b \nb"));
    }
}
