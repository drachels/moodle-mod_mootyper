<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace mod_mootyper\local;

use core_ai\aiactions\generate_text;
use core_ai\manager;

/**
 * Helpers for drafting exercise text with a Moodle AI provider.
 *
 * @package    mod_mootyper
 * @copyright  2026 AL Rachels <drachels@drachels.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ai_exercise {
    /** @var int Maximum length of a teacher's request. */
    public const MAX_REQUEST_LENGTH = 1000;

    /**
     * Whether the current user can draft exercise text with AI in this activity.
     *
     * @param \context_module $context MooTyper activity context.
     * @return bool
     */
    public static function is_available(\context_module $context): bool {
        if (!class_exists(manager::class) || !has_capability('mod/mootyper:aigenerate', $context)) {
            return false;
        }

        $manager = \core\di::get(manager::class);
        if (!$manager->is_action_available(generate_text::class)) {
            return false;
        }
        // Moodle 5.0+ lets each course turn AI tools off.
        if (method_exists($manager, 'is_action_enabled_in_context')) {
            return $manager->is_action_enabled_in_context($context, generate_text::class);
        }
        return true;
    }

    /**
     * Render the AI request box and button, and load their script.
     *
     * @param \context_module $context MooTyper activity context.
     * @return string Empty when AI is not available to this user.
     */
    public static function render_controls(\context_module $context): string {
        global $PAGE, $USER;

        if (!self::is_available($context)) {
            return '';
        }
        $PAGE->requires->js_call_amd('mod_mootyper/aigenerate', 'init', [$context->instanceid, $USER->id]);

        // The controls sit inside the exercise form, so they have no names and the
        // button does not submit.
        return \html_writer::div(
            \html_writer::label(get_string('aigeneraterequest', 'mootyper'), 'mootyper-ai-request')
            . '<br>'
            . \html_writer::empty_tag('input', [
                'type' => 'text',
                'id' => 'mootyper-ai-request',
                'size' => 60,
                'maxlength' => self::MAX_REQUEST_LENGTH,
                'placeholder' => get_string('aigenerateplaceholder', 'mootyper'),
            ])
            . ' '
            . \html_writer::tag('button', get_string('aigeneratebutton', 'mootyper'), [
                'type' => 'button',
                'id' => 'mootyper-ai-generate',
                'class' => 'btn btn-secondary',
                'style' => 'border-radius: 8px',
            ])
            . \html_writer::div('', '', ['id' => 'mootyper-ai-status', 'role' => 'status', 'aria-live' => 'polite']),
            'mootyper-ai-controls mt-2'
        );
    }

    /**
     * Get a readable keyboard name, for example "French(Swiss)" for French(SwissV5).
     *
     * @param \stdClass $mootyper MooTyper activity record.
     * @return string Empty when the activity has no known layout.
     */
    public static function get_keyboard_name(\stdClass $mootyper): string {
        global $DB;

        if (empty($mootyper->layout)) {
            return '';
        }
        $name = (string) $DB->get_field('mootyper_layouts', 'name', ['id' => $mootyper->layout]);
        return preg_replace('/V\d+\)$/', ')', $name);
    }

    /**
     * Wrap the teacher's request with the rules a typing exercise needs.
     *
     * @param string $request What the teacher asked for.
     * @param string $keyboard Readable keyboard name, may be empty.
     * @return string
     */
    public static function build_prompt(string $request, string $keyboard): string {
        $rules = [
            'Return only the exercise text as plain text: no title, introduction, explanation, '
                . 'quotation marks, lists or markdown.',
            'Use single spaces between words and do not use emoji.',
        ];
        if ($keyboard !== '') {
            $language = trim(strtok($keyboard, '('));
            $rules[] = "Write in {$language} unless the teacher's request names another language.";
            $rules[] = "Students will type it on a {$keyboard} keyboard, so only use characters that can be typed on it.";
        }

        return "Write the text for a typing exercise.\n\nTeacher's request: " . trim($request)
            . "\n\nRules:\n- " . implode("\n- ", $rules);
    }

    /**
     * Turn the model's reply into text that suits MooTyper's plain exercise field.
     *
     * @param string $text Generated text.
     * @return string
     */
    public static function clean_generated_text(string $text): string {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = [];
        foreach (explode("\n", $text) as $line) {
            // Drop markdown headings, list markers and emphasis.
            $line = preg_replace('/^\s*(#{1,6}\s+|[-*+]\s+|\d+[.)]\s+)/u', '', $line);
            $line = preg_replace('/(\*\*|__|\x60)/u', '', $line);
            $line = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $line));
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        $text = implode("\n", $lines);

        // Models often wrap the whole answer in quotes.
        if (preg_match('/^(["“«„\'])(.*)(["”»“\'])$/us', $text, $matches) && !str_contains($matches[2], $matches[1])) {
            $text = trim($matches[2]);
        }
        return $text;
    }
}
