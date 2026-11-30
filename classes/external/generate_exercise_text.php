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

namespace mod_mootyper\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_mootyper\local\ai_exercise;

/**
 * Draft the text of a MooTyper exercise with the site's AI provider.
 *
 * @package    mod_mootyper
 * @copyright  2026 AL Rachels <drachels@drachels.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class generate_exercise_text extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'MooTyper course module id'),
            'request' => new external_value(PARAM_TEXT, 'What the teacher wants the exercise to be about'),
        ]);
    }

    /**
     * Generate exercise text.
     *
     * @param int $cmid Course module id.
     * @param string $request Teacher's request.
     * @return array
     */
    public static function execute(int $cmid, string $request): array {
        global $DB, $USER;

        ['cmid' => $cmid, 'request' => $request] = self::validate_parameters(
            self::execute_parameters(),
            ['cmid' => $cmid, 'request' => $request],
        );

        $cm = get_coursemodule_from_id('mootyper', $cmid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/mootyper:aftersetup', $context);
        require_capability('mod/mootyper:aigenerate', $context);
        if (!ai_exercise::is_available($context)) {
            throw new \moodle_exception('aigenerateunavailable', 'mootyper');
        }

        $request = trim($request);
        if ($request === '') {
            throw new \invalid_parameter_exception('Empty request');
        }
        $request = \core_text::substr($request, 0, ai_exercise::MAX_REQUEST_LENGTH);

        $mootyper = $DB->get_record('mootyper', ['id' => $cm->instance], '*', MUST_EXIST);
        $action = new \core_ai\aiactions\generate_text(
            contextid: $context->id,
            userid: $USER->id,
            prompttext: ai_exercise::build_prompt($request, ai_exercise::get_keyboard_name($mootyper)),
        );
        try {
            $response = \core\di::get(\core_ai\manager::class)->process_action($action);
        } catch (\Exception $e) {
            // Some providers throw, rather than report, connection errors such as an offline server.
            return ['success' => false, 'text' => '', 'errormessage' => $e->getMessage()];
        }

        $text = '';
        if ($response->get_success()) {
            $text = ai_exercise::clean_generated_text($response->get_response_data()['generatedcontent'] ?? '');
        }
        return [
            'success' => $response->get_success() && $text !== '',
            'text' => $text,
            'errormessage' => $response->get_success() ? '' : (string) $response->get_errormessage(),
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether usable text was generated'),
            'text' => new external_value(PARAM_RAW, 'Generated exercise text'),
            'errormessage' => new external_value(PARAM_TEXT, 'Provider error, if any'),
        ]);
    }
}
