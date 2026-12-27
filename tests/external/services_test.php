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

/**
 * Tests for the web services
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist\external;

use core_external\external_api;
use mod_checklist\checklist_testing_trait;
use mod_checklist\local\checklist_comment_student;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../checklist_testing_trait.php');

/**
 * Tests for the web services
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_checklist\external\update_item_state::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_checklist\external\update_student_comment::class)]
final class services_test extends \advanced_testcase {
    use checklist_testing_trait;

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $student;

    /** @var \stdClass */
    private $checklist;

    /**
     * Create a checklist with student comments, and log in as a student.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = self::getDataGenerator()->create_course();
        $this->student = self::getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->checklist = $this->create_checklist($this->course, ['studentcomments' => 1]);
        $this->setUser($this->student);
    }

    /**
     * Call a service as a browser does.
     *
     * @param string $name
     * @param array $args
     * @return array the answer: error, and data or exception
     */
    private function call_service(string $name, array $args): array {
        $_POST['sesskey'] = sesskey();
        try {
            return external_api::call_external_function($name, $args);
        } finally {
            $_POST = [];
        }
    }

    /**
     * Send the state of an item.
     *
     * @param mixed $itemid
     * @param mixed $state
     * @param \stdClass|null $checklist
     * @return array
     */
    private function send_state($itemid, $state, ?\stdClass $checklist = null): array {
        return $this->call_service('mod_checklist_update_item_state', [
            'cmid' => ($checklist ?? $this->checklist)->cmid, 'itemid' => $itemid, 'state' => $state,
        ]);
    }

    /**
     * Send a comment.
     *
     * @param int $itemid
     * @return array
     */
    private function send_comment(int $itemid): array {
        return $this->call_service('mod_checklist_update_student_comment', ['comment' => [
            'commenttext' => 'A comment', 'checklistitemid' => $itemid, 'cmid' => $this->checklist->cmid,
        ]]);
    }

    /**
     * The state of an item is saved, and refused when it is not a state.
     */
    public function test_update_item_state(): void {
        $itemid = $this->create_item($this->checklist);

        $this->assertSame('invalidparameter', $this->send_state($itemid, 'perhaps')['exception']->errorcode);
        $this->assertFalse($this->is_ticked($itemid, $this->student));

        $answer = $this->send_state($itemid, true);
        $this->assertFalse($answer['error']);
        $this->assertTrue($answer['data']['status']);
        $this->assertTrue($this->is_ticked($itemid, $this->student));
    }

    /**
     * The state is refused while the student cannot open the activity.
     */
    public function test_update_item_state_needs_access_to_the_activity(): void {
        $itemid = $this->create_item($this->checklist);
        set_coursemodule_visible($this->checklist->cmid, 0);
        $this->assertTrue($this->send_state($itemid, true)['error']);
        $this->assertFalse($this->is_ticked($itemid, $this->student));

        set_coursemodule_visible($this->checklist->cmid, 1);
        $this->assertFalse($this->send_state($itemid, true)['error']);
        $this->assertTrue($this->is_ticked($itemid, $this->student));
    }

    /**
     * A student comments on what they are shown and on their own items, and on nothing else.
     */
    public function test_comments_only_on_items_shown(): void {
        $other = self::getDataGenerator()->create_and_enrol($this->course, 'student');
        $refused = [
            'hidden' => $this->create_item($this->checklist, ['hidden' => CHECKLIST_HIDDEN_MANUAL]),
            'grouping' => $this->create_item($this->checklist, ['groupingid' => $this->create_grouping_for($this->course, [])]),
            'of another student' => $this->create_item($this->checklist, ['userid' => $other->id]),
            'missing' => $this->create_item($this->checklist) + 1000,
        ];
        $accepted = [
            'shared' => $this->create_item($this->checklist),
            'grouping' => $this->create_item($this->checklist, [
                'groupingid' => $this->create_grouping_for($this->course, [$this->student]),
            ]),
            'own' => $this->create_item($this->checklist, ['userid' => $this->student->id]),
        ];

        foreach ($refused as $kind => $itemid) {
            $answer = $this->send_comment($itemid);
            $this->assertTrue($answer['error'], $kind);
            $this->assertSame('errorchecklistitemnotvalid', $answer['exception']->errorcode, $kind);
        }
        $this->assertSame(0, checklist_comment_student::count_records());

        foreach ($accepted as $kind => $itemid) {
            $answer = $this->send_comment($itemid);
            $this->assertFalse($answer['error'], $kind);
            $this->assertTrue($answer['data'], $kind);
            $this->assertTrue(checklist_comment_student::record_exists_select('itemid = ?', [$itemid]), $kind);
        }
    }

    /**
     * Every capability a service declares exists.
     */
    public function test_declared_capabilities_exist(): void {
        global $CFG;
        $functions = [];
        require($CFG->dirroot . '/mod/checklist/db/services.php');
        $this->assertNotEmpty($functions);
        foreach ($functions as $name => $function) {
            foreach (array_filter(array_map('trim', explode(',', $function['capabilities']))) as $capability) {
                $this->assertNotNull(get_capability_info($capability), "$name: $capability");
            }
        }
    }

    /**
     * The state is refused to a user who may not update their own checklist.
     */
    public function test_update_item_state_needs_the_capability(): void {
        global $DB;
        $itemid = $this->create_item($this->checklist);
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student'], MUST_EXIST);
        $context = \context_module::instance($this->checklist->cmid);
        assign_capability('mod/checklist:updateown', CAP_PROHIBIT, $roleid, $context->id);

        $answer = $this->send_state($itemid, true);

        $this->assertTrue($answer['error']);
        $this->assertSame('nopermissions', $answer['exception']->errorcode);
        $this->assertFalse($this->is_ticked($itemid, $this->student));
    }
}
