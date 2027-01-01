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
 * The ways to prepare that students can tick.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class choices {
    /** @var int How many a quiz can offer. */
    public const MAX = 6;
    /** @var int How many are remembered after they were taken out. */
    private const RETIRED = 40;

    /**
     * Creates the list.
     *
     * A choice has a key that never changes, because stored answers name it. "d1" to "d6" are the texts of the plugin in
     * the language of the reader, "c1" and so on are texts of the teacher. A text that changes gets a new key, so an old
     * answer never turns into a tick for something else. What is taken out stays in the list, for the answers it has.
     *
     * @param array[] $list key, text (null for a text of the plugin), retired
     */
    private function __construct(
        /** @var array[] The choices by key. */
        private array $list
    ) {
    }

    /**
     * The choices of the plugin.
     *
     * @return choices
     */
    public static function standard(): choices {
        return self::clean(array_map(fn($number) => ['key' => "d$number"], range(1, self::MAX)));
    }

    /**
     * Choices from stored data. Everything unknown is dropped.
     *
     * @param mixed $raw
     * @return choices
     */
    public static function clean(mixed $raw): choices {
        $list = [];
        $active = 0;
        foreach (is_array($raw) ? $raw : [] as $item) {
            $key = is_array($item) && is_string($item['key'] ?? null) ? $item['key'] : '';
            $text = isset($item['text']) && is_string($item['text']) ? \core_text::substr(trim($item['text']), 0, 300) : null;
            $known = preg_match('/^d[1-' . self::MAX . ']$/D', $key);
            if (isset($list[$key]) || !($known || (preg_match('/^c\d{1,4}$/D', $key) && (string)$text !== ''))) {
                continue;
            }
            $retired = !empty($item['retired']) || $active >= self::MAX;
            $active += $retired ? 0 : 1;
            $list[$key] = ['key' => $key, 'text' => $known ? null : $text, 'retired' => $retired];
        }
        return new self($list);
    }

    /**
     * The list after somebody has edited it as text, one choice in each line.
     *
     * @param string $typed
     * @return choices
     */
    public function edit(string $typed): choices {
        $texts = [];
        foreach ($this->list + self::standard()->list as $key => $item) {
            $texts[$item['text'] ?? self::own_text($key)] ??= $key;
        }
        $numbers = array_map(fn($key) => $key[0] === 'c' ? (int)substr($key, 1) : 0, array_keys($this->list));
        $next = max([0, ...$numbers]) + 1;
        $list = [];
        foreach (array_slice(wording::split($typed), 0, self::MAX) as $line) {
            $key = $texts[$line] ?? 'c' . $next++;
            $list[$key] = ['key' => $key, 'text' => $key[0] === 'd' ? null : $line, 'retired' => false];
        }
        $old = array_slice(array_diff_key($this->list, $list), 0, self::RETIRED, true);
        return new self($list + array_map(fn($item) => ['retired' => true] + $item, $old));
    }

    /**
     * The choices as text for the settings, one in each line.
     *
     * @return string
     */
    public function as_text(): string {
        $active = array_filter($this->list, fn($item) => !$item['retired']);
        return implode("\n", array_map(fn($item) => $item['text'] ?? self::own_text($item['key']), $active));
    }

    /**
     * What students can tick.
     *
     * @param \context $context
     * @param bool $retired also those that were taken out
     * @return string[] HTML by key
     */
    public function labels(\context $context, bool $retired = false): array {
        $active = array_filter($this->list, fn($item) => $retired || !$item['retired']);
        return array_map(fn($item) => $item['text'] === null
            ? s(self::own_text($item['key'])) : wording::line($item['text'], $context), $active);
    }

    /**
     * The list for the database.
     *
     * @return array[]
     */
    public function export(): array {
        return array_values($this->list);
    }

    /**
     * A text of the plugin.
     *
     * @param string $key
     * @return string
     */
    private static function own_text(string $key): string {
        // The keys are prepd1 to prepd6.
        return get_string("prep$key", 'quizaccess_prediction');
    }
}
