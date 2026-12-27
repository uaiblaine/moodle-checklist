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
 * Tests for saving a mark while another request saves it too
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

use mod_checklist\local\checklist_check;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/checklist_testing_trait.php');

/**
 * Tests for saving a mark while another request saves it too
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_checklist\local\checklist_check::class)]
final class checklist_check_test extends \advanced_testcase {
    use checklist_testing_trait;

    /**
     * Two requests find no row and both insert it: the second one adds its half to the row of the first.
     */
    public function test_losing_the_race_updates_the_stored_row(): void {
        global $DB;
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $student = self::getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = self::getDataGenerator()->create_and_enrol($course, 'teacher');
        $itemid = $this->create_item($this->create_checklist($course));
        $table = new \xmldb_table('checklist_check');
        $index = new \xmldb_index('item_userid', XMLDB_INDEX_UNIQUE, ['item', 'userid']);
        $this->assertTrue($DB->get_manager()->index_exists($table, $index), 'Only the unique index makes the loser fail');

        $byteacher = new checklist_check(['item' => $itemid, 'userid' => $student->id]);
        $bystudent = new checklist_check(['item' => $itemid, 'userid' => $student->id]);
        $byteacher->set_teachermark(CHECKLIST_TEACHERMARK_YES, $teacher->id);
        $byteacher->save();
        $transaction = $DB->start_delegated_transaction();
        $bystudent->set_checked_student(true, 1000);
        $bystudent->save();
        $transaction->allow_commit();

        $check = $DB->get_record('checklist_check', ['item' => $itemid, 'userid' => $student->id], '*', MUST_EXIST);
        $this->assertEquals($check->id, $bystudent->id);
        $this->assertEquals(1000, $check->usertimestamp);
        $this->assertEquals(CHECKLIST_TEACHERMARK_YES, $check->teachermark);
        $this->assertEquals($teacher->id, $check->teacherid);

        // The other way round, the tick survives the mark.
        $DB->delete_records('checklist_check');
        $byteacher = new checklist_check(['item' => $itemid, 'userid' => $student->id]);
        $this->tick($itemid, $student);
        $byteacher->set_teachermark(CHECKLIST_TEACHERMARK_NO, $teacher->id);
        $byteacher->save();
        $this->assertTrue($this->is_ticked($itemid, $student));
        $this->assertEquals(CHECKLIST_TEACHERMARK_NO, $DB->get_field('checklist_check', 'teachermark', ['item' => $itemid]));
    }

    /**
     * A failure that is not a lost race is not hidden.
     */
    public function test_other_failures_are_reported(): void {
        $this->resetAfterTest();
        $check = new checklist_check(['item' => 1, 'userid' => 1], false);
        $check->usertimestamp = '99999999999999999999';
        $this->expectException(\dml_exception::class);
        $check->save();
    }
}
