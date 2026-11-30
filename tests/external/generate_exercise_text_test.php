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

use core_ai\aiactions\generate_text;
use core_ai\aiactions\responses\response_generate_text;

/**
 * Tests for drafting exercise text with AI.
 *
 * @package    mod_mootyper
 * @copyright  2026 AL Rachels <drachels@drachels.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(generate_exercise_text::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_mootyper\local\ai_exercise::class)]
final class generate_exercise_text_test extends \advanced_testcase {
    /** @var \stdClass MooTyper course module. */
    private \stdClass $cm;

    /** @var \stdClass Course. */
    private \stdClass $course;

    /** @var generate_text|null Action sent to the AI manager. */
    private ?generate_text $sentaction = null;

    protected function setUp(): void {
        global $DB;

        parent::setUp();
        $this->resetAfterTest();
        $this->course = $this->getDataGenerator()->create_course();
        $layoutid = $DB->insert_record('mootyper_layouts', ['name' => 'French(SwissV5)']);
        $mootyper = $this->getDataGenerator()->create_module('mootyper', [
            'course' => $this->course->id,
            'layout' => $layoutid,
        ]);
        $this->cm = get_coursemodule_from_instance('mootyper', $mootyper->id);
    }

    /**
     * Replace the AI manager with a mock.
     *
     * @param bool $enabledincontext Whether AI tools are on for the course.
     * @param string $generated Text the provider returns.
     */
    private function mock_ai(bool $enabledincontext, string $generated = ''): void {
        $response = new response_generate_text(success: true);
        $response->set_response_data(['generatedcontent' => $generated, 'finishreason' => 'stop']);

        $manager = $this->createMock(\core_ai\manager::class);
        $manager->method('is_action_available')->willReturn(true);
        $manager->method('is_action_enabled_in_context')->willReturn($enabledincontext);
        $manager->method('process_action')->willReturnCallback(function (generate_text $action) use ($response) {
            $this->sentaction = $action;
            return $response;
        });
        \core\di::set(\core_ai\manager::class, fn() => $manager);
    }

    public function test_teacher_gets_plain_text_and_prompt_names_keyboard(): void {
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);
        $this->mock_ai(true, "\"Les  **Alpes**\r\n\r\n- sont belles.\"");

        $result = generate_exercise_text::execute((int) $this->cm->id, 'Swiss mountains for beginners');
        $result = \core_external\external_api::clean_returnvalue(generate_exercise_text::execute_returns(), $result);

        $this->assertTrue($result['success']);
        $this->assertSame("Les Alpes\nsont belles.", $result['text']);
        $prompt = $this->sentaction->get_configuration('prompttext');
        $this->assertStringContainsString('Swiss mountains for beginners', $prompt);
        $this->assertStringContainsString('French(Swiss) keyboard', $prompt);
        $this->assertStringContainsString('Write in French unless', $prompt);
    }

    public function test_student_cannot_generate(): void {
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($student);
        $this->mock_ai(true);

        $this->expectException(\required_capability_exception::class);
        generate_exercise_text::execute((int) $this->cm->id, 'Anything');
    }

    public function test_unavailable_when_course_ai_tools_are_off(): void {
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);
        $this->mock_ai(false);

        try {
            generate_exercise_text::execute((int) $this->cm->id, 'Anything');
            $this->fail('Expected an exception.');
        } catch (\moodle_exception $e) {
            $this->assertSame('aigenerateunavailable', $e->errorcode);
        }
        $this->assertNull($this->sentaction);
    }

    public function test_provider_exception_is_reported_as_failure(): void {
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($teacher);
        $manager = $this->createMock(\core_ai\manager::class);
        $manager->method('is_action_available')->willReturn(true);
        $manager->method('is_action_enabled_in_context')->willReturn(true);
        $manager->method('process_action')->willThrowException(new \Exception('Connection refused'));
        \core\di::set(\core_ai\manager::class, fn() => $manager);

        $result = generate_exercise_text::execute((int) $this->cm->id, 'Anything');

        $this->assertFalse($result['success']);
        $this->assertSame('Connection refused', $result['errormessage']);
    }
}
