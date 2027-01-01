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
 * What one quiz asks its students.
 *
 * @package    quizaccess_prediction
 * @copyright  2027 Nexterday {@link https://github.com/nexterday}
 * @author     Nexterday
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class settings {
    /** @var int Version of the stored format. */
    public const FORMAT = 1;
    /** @var string The rule is off. */
    public const OFF = '';
    /** @var string Ready-made: the expected result only. */
    public const ONE = 'one';
    /** @var string Ready-made: everything that helps to plan. */
    public const PLAN = 'plan';
    /** @var string[] Parts that can be switched on and off. */
    public const PARTS = ['goal', 'expected'];

    /** @var bool[] Which parts are on. */
    private array $parts = [];
    /** @var string The scale, see the class of that name. */
    public readonly string $scale;
    /** @var bool Whether the quiz opens only after an answer. */
    public readonly bool $required;

    /**
     * Creates settings and puts everything that is unknown or out of range back to a safe value.
     *
     * The same check serves the form, the database and edited backup files.
     *
     * @param array $raw
     */
    public function __construct(array $raw) {
        $parts = is_array($raw['parts'] ?? null) ? $raw['parts'] : [];
        foreach (self::PARTS as $part) {
            $this->parts[$part] = !empty($parts[$part]);
        }
        $scales = [scale::PERCENT, scale::MARKS];
        $this->scale = in_array($raw['scale'] ?? null, $scales, true) ? $raw['scale'] : scale::PERCENT;
        $this->required = !isset($raw['required']) || !empty($raw['required']);
    }

    /**
     * Whether a part is on.
     *
     * @param string $part
     * @return bool
     */
    public function has(string $part): bool {
        return $this->parts[$part] ?? false;
    }

    /**
     * The ready-made settings.
     *
     * @return settings[] by name
     */
    public static function presets(): array {
        return [
            self::ONE => new self(['parts' => ['expected' => true]]),
            self::PLAN => new self(['parts' => ['goal' => true, 'expected' => true]]),
        ];
    }

    /**
     * Settings from their stored form.
     *
     * @param string|null $json
     * @return settings
     */
    public static function from_json(?string $json): settings {
        $raw = json_decode((string)$json, true);
        return new self(is_array($raw) ? $raw : []);
    }

    /**
     * Settings in the form that is stored.
     *
     * @return string
     */
    public function to_json(): string {
        return json_encode([
            'format' => self::FORMAT,
            'parts' => $this->parts,
            'scale' => $this->scale,
            'required' => $this->required,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
