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
 * Tests for whose checklist a teacher comment is saved in
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/checklist_testing_trait.php');

/**
 * Tests for whose checklist a teacher comment is saved in
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\checklist_class::class)]
final class teacher_comment_student_test extends \advanced_testcase {
    use checklist_testing_trait;

    /**
     * A comment sent with no student the teacher may see is saved nowhere.
     */
    public function test_comment_without_a_valid_student_is_not_saved(): void {
        global $DB;
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $student = self::getDataGenerator()->create_and_enrol($course, 'student');
        $outsider = self::getDataGenerator()->create_user();
        $checklist = $this->create_checklist($course, ['teachercomments' => 1]);
        $itemid = $this->create_item($checklist);
        $this->setUser(self::getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $post = ['action' => 'updatechecks', 'teachercomment' => [$itemid => 'Well done']];

        foreach ([$outsider->id, 0] as $userid) {
            try {
                $this->open_page($checklist, 'report', $userid, $post);
                $this->fail('A comment for nobody was accepted');
            } catch (\moodle_exception $exception) {
                $this->assertSame('missinguser', $exception->errorcode);
            }
        }
        $this->assertSame(0, $DB->count_records('checklist_comment'));

        $this->open_page($checklist, 'report', $student->id, $post);
        $this->assertTrue($DB->record_exists('checklist_comment', ['itemid' => $itemid, 'userid' => $student->id]));
    }

    /**
     * A comment is saved only on the items that the student has.
     */
    public function test_comment_on_an_item_the_student_does_not_have_is_not_saved(): void {
        global $DB;
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $student = self::getDataGenerator()->create_and_enrol($course, 'student');
        $checklist = $this->create_checklist($course, ['teachercomments' => 1]);
        $shown = $this->create_item($checklist);
        $limited = $this->create_item($checklist, ['groupingid' => $this->create_grouping_for($course, [])]);
        $this->setUser(self::getDataGenerator()->create_and_enrol($course, 'editingteacher'));

        $this->open_page($checklist, 'report', $student->id, [
            'action' => 'updatechecks', 'teachercomment' => [$shown => 'One', $limited => 'Two'],
        ]);

        $this->assertEquals([$shown], $DB->get_fieldset('checklist_comment', 'itemid', ['userid' => $student->id]));
    }
}
