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
    /** @var string Ready-made: everything there is. */
    public const RESEARCH = 'research';
    /** @var string Chosen by the teacher part by part. */
    public const OWN = 'own';
    /** @var string[] Parts that can be switched on and off. */
    public const PARTS = ['goal', 'expected', 'prep', 'sections'];
    /** @var string[] Parts of which at least one has to be on. */
    public const CORE = ['goal', 'expected', 'prep'];
    /** @var string[] In which attempts the questions come. */
    public const ATTEMPTS = ['all', 'first', 'later'];

    /** @var bool[] Which parts are on, before the site has its say. */
    private array $parts = [];
    /** @var string The scale, see the class of that name. */
    public readonly string $scale;
    /** @var bool Whether the quiz opens only after an answer. */
    public readonly bool $required;
    /** @var string In which attempts the questions come. */
    public readonly string $attempts;
    /** @var choices Ways to prepare. */
    public readonly choices $choices;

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
        $this->scale = self::one_of($raw['scale'] ?? null, scale::TYPES);
        $this->attempts = self::one_of($raw['attempts'] ?? null, self::ATTEMPTS);
        $this->required = !isset($raw['required']) || !empty($raw['required']);
        $this->choices = isset($raw['choices']) ? choices::clean($raw['choices']) : choices::standard();
    }

    /**
     * A value from a list, or the first of the list.
     *
     * @param mixed $value
     * @param string[] $allowed
     * @return string
     */
    private static function one_of(mixed $value, array $allowed): string {
        return in_array($value, $allowed, true) ? $value : $allowed[0];
    }

    /**
     * Whether a part is on, in this quiz and on the site.
     *
     * @param string $part
     * @return bool
     */
    public function has(string $part): bool {
        return ($this->parts[$part] ?? false) && self::is_available($part);
    }

    /**
     * Whether the site offers a part.
     *
     * @param string $part
     * @return bool
     */
    public static function is_available(string $part): bool {
        $parts = get_config('quizaccess_prediction', 'parts');
        return $parts === false || in_array($part, explode(',', $parts), true);
    }

    /**
     * The settings that come with the plugin.
     *
     * @return settings[] by name
     */
    public static function presets(): array {
        $on = fn(string ...$parts) => new self(['parts' => array_fill_keys($parts, true)]);
        return [
            self::ONE => $on('expected'),
            self::PLAN => $on('goal', 'expected', 'prep'),
            self::RESEARCH => $on(...self::PARTS),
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
     * These settings with what was entered in a settings form.
     *
     * What the form did not show, for example a part the site has switched off, stays as it was.
     *
     * @param \stdClass $data
     * @return settings
     */
    public function with_form(\stdClass $data): settings {
        $raw = $this->export();
        foreach (self::PARTS as $part) {
            $raw['parts'][$part] = $data->{"prediction_own_$part"} ?? $raw['parts'][$part];
        }
        foreach (['scale', 'attempts', 'required'] as $name) {
            $raw[$name] = $data->{"prediction_own_$name"} ?? $raw[$name];
        }
        if (isset($data->prediction_own_choices)) {
            $raw['choices'] = $this->choices->edit($data->prediction_own_choices)->export();
        }
        return new self($raw);
    }

    /**
     * The values for a settings form.
     *
     * @return array by field name
     */
    public function form_values(): array {
        $values = [];
        foreach ($this->parts as $part => $on) {
            $values["prediction_own_$part"] = (int)$on;
        }
        return $values + [
            'prediction_own_scale' => $this->scale,
            'prediction_own_attempts' => $this->attempts,
            'prediction_own_required' => (int)$this->required,
            'prediction_own_choices' => $this->choices->as_text(),
        ];
    }

    /**
     * Everything as an array, in the form that is stored.
     *
     * @return array
     */
    private function export(): array {
        return [
            'format' => self::FORMAT,
            'parts' => $this->parts,
            'scale' => $this->scale,
            'attempts' => $this->attempts,
            'required' => $this->required,
            'choices' => $this->choices->export(),
        ];
    }

    /**
     * Settings in the form that is stored.
     *
     * @return string
     */
    public function to_json(): string {
        return json_encode($this->export(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
