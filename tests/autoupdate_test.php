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
 * Tests for the automatic update of the marks
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/checklist_testing_trait.php');

/**
 * Tests for the automatic update of the marks
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('checklist_completion_update_checks')]
final class autoupdate_test extends \advanced_testcase {
    use checklist_testing_trait;

    /**
     * An activity that is no longer complete does not touch the mark of a list that only teachers mark.
     */
    public function test_incomplete_activity_keeps_the_teacher_mark(): void {
        global $CFG, $DB;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/mod/checklist/autoupdate.php');
        $course = self::getDataGenerator()->create_course(['enablecompletion' => 1]);
        $student = self::getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = self::getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $page = self::getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => 1]);
        $checklist = $this->create_checklist($course, ['teacheredit' => CHECKLIST_MARKING_TEACHER]);
        $marked = $this->create_item($checklist, ['moduleid' => $page->cmid]);
        $unmarked = $this->create_item($checklist, ['moduleid' => $page->cmid]);
        $DB->insert_record('checklist_check', [
            'item' => $marked,
            'userid' => $student->id,
            'teachermark' => CHECKLIST_TEACHERMARK_YES,
            'teachertimestamp' => 1000,
            'teacherid' => $teacher->id,
        ]);

        checklist_completion_autoupdate($page->cmid, $student->id, COMPLETION_INCOMPLETE);

        $check = $DB->get_record('checklist_check', ['item' => $marked, 'userid' => $student->id], '*', MUST_EXIST);
        $this->assertEquals(CHECKLIST_TEACHERMARK_YES, $check->teachermark);
        $this->assertEquals($teacher->id, $check->teacherid);
        $this->assertEquals(1000, $check->teachertimestamp);
        $this->assertFalse($this->is_marked($unmarked, $student));

        checklist_completion_autoupdate($page->cmid, $student->id, COMPLETION_COMPLETE);
        $this->assertTrue($this->is_marked($unmarked, $student));
        // The teacher's own mark is not written again.
        $check = $DB->get_record('checklist_check', ['item' => $marked, 'userid' => $student->id], '*', MUST_EXIST);
        $this->assertEquals($teacher->id, $check->teacherid);
        $this->assertEquals(1000, $check->teachertimestamp);
    }

    /**
     * On a list the student marks, the tick still follows the activity both ways.
     */
    public function test_student_tick_follows_the_activity(): void {
        global $CFG;
        $this->resetAfterTest();
        require_once($CFG->dirroot . '/mod/checklist/autoupdate.php');
        $course = self::getDataGenerator()->create_course(['enablecompletion' => 1]);
        $student = self::getDataGenerator()->create_and_enrol($course, 'student');
        $page = self::getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => 1]);
        $itemid = $this->create_item($this->create_checklist($course), ['moduleid' => $page->cmid]);

        checklist_completion_autoupdate($page->cmid, $student->id, COMPLETION_COMPLETE);
        $this->assertTrue($this->is_ticked($itemid, $student));
        checklist_completion_autoupdate($page->cmid, $student->id, COMPLETION_INCOMPLETE);
        $this->assertFalse($this->is_ticked($itemid, $student));
    }
}
