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
 * Tests for the grade and completion of a checklist
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

use mod_checklist\local\previous_completions;
use mod_checklist\task\update_grades;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/checklist_testing_trait.php');

/**
 * Tests for the grade and completion of a checklist
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('checklist_update_grades')]
#[\PHPUnit\Framework\Attributes\CoversFunction('checklist_update_all_grades')]
final class update_grades_test extends \advanced_testcase {
    use checklist_testing_trait;

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $student;

    /** @var \stdClass */
    private $teacher;

    /**
     * Create a course that tracks completion.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        require_once($CFG->libdir . '/completionlib.php');
        $this->course = self::getDataGenerator()->create_course(['enablecompletion' => 1]);
        $this->student = self::getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->teacher = self::getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
    }

    /**
     * The completion state of the checklist for the student.
     *
     * @param \stdClass $checklist
     * @return int
     */
    private function get_completion_state(\stdClass $checklist): int {
        $cm = get_coursemodule_from_id('checklist', $checklist->cmid);
        $data = (new \completion_info($this->course))->get_data($cm, false, $this->student->id);
        return (int)$data->completionstate;
    }

    /**
     * Create a checklist that is complete when everything is ticked.
     *
     * @return \stdClass
     */
    private function create_completable_checklist(): \stdClass {
        return $this->create_checklist($this->course, [
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionpercent' => 100,
            'completionpercenttype' => 'percent',
        ]);
    }

    /**
     * What is left in the checklist once the only ticked item is deleted.
     *
     * @return array[]
     */
    public static function remaining_items_provider(): array {
        return [
            'A required item' => [['itemoptional' => 0]],
            'An optional item' => [['itemoptional' => 1]],
            'A hidden item' => [['hidden' => 1]],
            'Nothing' => [null],
        ];
    }

    /**
     * A student who loses their only tick with a deleted item loses the grade and the completion too.
     *
     * @param array|null $remaining
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('remaining_items_provider')]
    public function test_deleting_the_ticked_item_updates_grade_and_completion(?array $remaining): void {
        $checklist = $this->create_completable_checklist();
        $itemid = $this->create_item($checklist);
        $this->tick($itemid, $this->student);
        checklist_update_grades($checklist);
        $this->assertEquals(100, $this->get_grade($checklist, $this->student));
        $this->assertSame(COMPLETION_COMPLETE, $this->get_completion_state($checklist));
        if ($remaining !== null) {
            $this->create_item($checklist, $remaining);
        }
        $this->setUser($this->teacher);

        $this->open_page($checklist, 'edit', 0, ['action' => 'deleteitem', 'itemid' => $itemid]);
        $this->setAdminUser();
        $this->runAdhocTasks(update_grades::class);

        $this->assertEquals(0, $this->get_grade($checklist, $this->student));
        $this->assertSame(COMPLETION_INCOMPLETE, $this->get_completion_state($checklist));
    }

    /**
     * A student who never touched the checklist is still not graded when its items change.
     */
    public function test_untouched_students_are_not_graded(): void {
        global $DB;
        $other = self::getDataGenerator()->create_and_enrol($this->course, 'student');
        $checklist = $this->create_completable_checklist();
        checklist_update_grades($checklist);
        $itemid = $this->create_item($checklist);
        $this->create_item($checklist);
        $this->tick($itemid, $this->student);

        checklist_update_grades($checklist);

        $this->assertEquals(50, $this->get_grade($checklist, $this->student));
        $this->assertNull($this->get_grade($checklist, $other));
        $this->assertFalse($DB->record_exists('checklist_comp_notification', ['userid' => $other->id]));
    }

    /**
     * A restored grade with no completion record of the plugin is updated as well.
     */
    public function test_a_grade_without_completion_record_is_updated(): void {
        global $DB;
        $checklist = $this->create_checklist($this->course);
        $itemid = $this->create_item($checklist);
        $this->create_item($checklist);
        $this->tick($itemid, $this->student);
        checklist_update_grades($checklist);
        $this->assertEquals(50, $this->get_grade($checklist, $this->student));
        $DB->delete_records('checklist_comp_notification');
        $DB->delete_records('checklist_check');

        checklist_update_grades($checklist);

        $this->assertEquals(0, $this->get_grade($checklist, $this->student));
    }

    /**
     * The mail about a student of a checklist with groupings names them as the site does.
     */
    public function test_grouping_checklist_loads_the_whole_name(): void {
        global $CFG;
        unset_config('noemailever');
        $CFG->fullnamedisplay = 'firstname alternatename lastname';
        $student = self::getDataGenerator()->create_and_enrol($this->course, 'student', [
            'firstname' => 'Maria', 'alternatename' => 'Mia', 'lastname' => 'Silva',
        ]);
        $grouping = $this->create_grouping_for($this->course, [$student]);
        $checklist = $this->create_checklist($this->course, ['emailoncomplete' => CHECKLIST_EMAIL_TEACHER]);
        $this->tick($this->create_item($checklist, ['groupingid' => $grouping]), $student);
        $sink = $this->redirectEmails();

        checklist_update_grades($checklist, $student->id);

        $messages = $sink->get_messages();
        $sink->close();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('Maria Mia Silva', $messages[0]->subject);
        $this->assertDebuggingNotCalled();
    }

    /**
     * A failure while all the grades are updated does not leave the completion mails switched off.
     */
    public function test_bulk_update_flag_is_cleared_after_a_failure(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/checklist/lib.php');
        $observed = null;
        $real = $DB;
        $DB = $this->getMockBuilder(get_class($real))->disableOriginalConstructor()->onlyMethods(['get_recordset'])->getMock();
        $DB->method('get_recordset')->willReturnCallback(function () use (&$observed) {
            $observed = previous_completions::is_bulk_update();
            throw new \dml_exception('dmlreadexception');
        });
        try {
            checklist_update_all_grades();
            $this->fail('The failure was swallowed');
        } catch (\dml_exception $exception) {
            $this->assertSame('dmlreadexception', $exception->errorcode);
        } finally {
            $DB = $real;
        }

        $this->assertTrue($observed);
        $this->assertFalse(previous_completions::is_bulk_update());
    }

    /**
     * A student known only from the completion record of the plugin is updated.
     */
    public function test_a_completion_record_without_a_grade_is_updated(): void {
        global $DB;
        $checklist = $this->create_checklist($this->course);
        $this->create_item($checklist);
        checklist_update_grades($checklist);
        $this->assertNull($this->get_grade($checklist, $this->student));
        $DB->insert_record('checklist_comp_notification', [
            'checklistid' => $checklist->id, 'userid' => $this->student->id, 'iscomplete' => 1,
        ]);

        checklist_update_grades($checklist);

        $this->assertSame(0.0, $this->get_grade($checklist, $this->student));
    }

    /**
     * A row in the gradebook with no grade from the checklist is not a result, so it stays empty.
     */
    public function test_an_empty_grade_row_is_left_empty(): void {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $checklist = $this->create_checklist($this->course);
        $this->create_item($checklist);
        $gradeitem = \grade_item::fetch([
            'courseid' => $this->course->id, 'itemmodule' => 'checklist', 'iteminstance' => $checklist->id,
        ]);
        (new \grade_grade(['itemid' => $gradeitem->id, 'userid' => $this->student->id], false))->insert();

        checklist_update_grades($checklist);

        $this->assertNull($this->get_grade($checklist, $this->student));
    }

    /**
     * The ticks of another checklist neither grade a student nor add to their grade.
     */
    public function test_ticks_of_another_checklist_do_not_count(): void {
        $other = self::getDataGenerator()->create_and_enrol($this->course, 'student');
        $checklist = $this->create_checklist($this->course);
        $elsewhere = $this->create_checklist($this->course);
        $this->tick($this->create_item($checklist), $this->student);
        $this->create_item($checklist);
        $itemid = $this->create_item($elsewhere);
        $this->tick($itemid, $this->student);
        $this->tick($itemid, $other);

        checklist_update_grades($checklist);

        $this->assertEquals(50, $this->get_grade($checklist, $this->student));
        $this->assertNull($this->get_grade($checklist, $other));
    }

    /**
     * A student who is shown none of the items scores zero, with no warning about the missing totals.
     */
    public function test_a_student_with_no_items_shown_scores_zero(): void {
        $checklist = $this->create_checklist($this->course);
        $this->create_item($checklist, ['groupingid' => $this->create_grouping_for($this->course, [])]);
        $warnings = [];
        set_error_handler(function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;
            return true;
        }, E_WARNING);

        try {
            checklist_update_grades($checklist, $this->student->id);
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $warnings);
        $this->assertSame(0.0, $this->get_grade($checklist, $this->student));
    }

    /**
     * The names are also whole when the grades of everybody are updated.
     */
    public function test_grouping_checklist_loads_the_whole_name_of_everybody(): void {
        global $CFG;
        unset_config('noemailever');
        $CFG->fullnamedisplay = 'firstname alternatename lastname';
        $student = self::getDataGenerator()->create_and_enrol($this->course, 'student', [
            'firstname' => 'Maria', 'alternatename' => 'Mia', 'lastname' => 'Silva',
        ]);
        $grouping = $this->create_grouping_for($this->course, [$student]);
        $checklist = $this->create_checklist($this->course, ['emailoncomplete' => CHECKLIST_EMAIL_TEACHER]);
        $this->tick($this->create_item($checklist, ['groupingid' => $grouping]), $student);
        $sink = $this->redirectEmails();

        checklist_update_grades($checklist);

        $messages = $sink->get_messages();
        $sink->close();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('Maria Mia Silva', $messages[0]->subject);
        $this->assertDebuggingNotCalled();
    }
}
