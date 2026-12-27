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
 * Test the user data, groupings and course links of restored checklists
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

use mod_checklist\local\checklist_item;
use mod_checklist\local\duplicate_checks;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Class restore_userdata_test
 * @package mod_checklist
 */
#[CoversClass(\backup_checklist_activity_structure_step::class)]
#[CoversClass(\restore_checklist_activity_structure_step::class)]
#[CoversClass(duplicate_checks::class)]
final class restore_userdata_test extends \advanced_testcase {
    /** @var int An id no user, grouping or course has. */
    private const MISSING = 99999999;

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $checklist;

    /** @var \stdClass */
    private $student;

    /** @var \stdClass */
    private $teacher;

    /**
     * Load the classes covered, which are not autoloaded.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        require_once($CFG->dirroot . '/backup/moodle2/backup_plan_builder.class.php');
        require_once($CFG->dirroot . '/mod/checklist/backup/moodle2/backup_checklist_stepslib.php');
        require_once($CFG->dirroot . '/mod/checklist/backup/moodle2/restore_checklist_stepslib.php');
        require_once($CFG->dirroot . '/mod/checklist/lib.php');
        parent::setUpBeforeClass();
    }

    /**
     * Create a checklist that emails on completion, a student and a teacher.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = self::getDataGenerator()->create_course();
        $this->checklist = self::getDataGenerator()->create_module('checklist', [
            'course' => $this->course->id,
            'emailoncomplete' => CHECKLIST_EMAIL_BOTH,
        ]);
        $this->student = self::getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->teacher = self::getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
    }

    /**
     * Create an item.
     *
     * @param string $text
     * @param array $fields
     * @return int
     */
    private function create_item(string $text, array $fields = []): int {
        $item = new checklist_item([], false);
        $item->checklist = $this->checklist->id;
        $item->userid = 0;
        $item->displaytext = $text;
        $item->position = 1;
        foreach ($fields as $name => $value) {
            $item->$name = $value;
        }
        return (int)$item->insert();
    }

    /**
     * Back up the course and restore it into a new one.
     *
     * @param callable|null $edit receives the checklist.xml of the backup and returns the one to restore
     * @param array $restoresettings plan settings of the restore, name => value
     * @return \stdClass the restored checklist
     */
    private function backup_and_restore(?callable $edit = null, array $restoresettings = []): \stdClass {
        global $CFG, $DB, $USER;

        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        // MODE_IMPORT leaves the backup as a directory, not zipped.
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $this->course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value(true);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        if ($edit) {
            $file = make_backup_temp_directory($backupid) . "/activities/checklist_{$this->checklist->cmid}/checklist.xml";
            $before = file_get_contents($file);
            $after = $edit($before);
            $this->assertNotSame($before, $after, 'The backup has nothing to edit');
            file_put_contents($file, $after);
        }

        $newcourseid = \restore_dbops::create_new_course('Restored', 'restored', $this->course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        foreach ($restoresettings as $name => $value) {
            $rc->get_plan()->get_setting($name)->set_status(\backup_setting::NOT_LOCKED);
            $rc->get_plan()->get_setting($name)->set_value($value);
        }
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();
        return $DB->get_record('checklist', ['course' => $newcourseid], '*', MUST_EXIST);
    }

    /**
     * Get the value of a field of the restored items.
     *
     * @param \stdClass $checklist
     * @param string $field
     * @return array item text => value
     */
    private function item_field(\stdClass $checklist, string $field): array {
        global $DB;
        return $DB->get_records_menu('checklist_item', ['checklist' => $checklist->id], '', "displaytext, $field");
    }

    /**
     * The grouping of an item follows it into the new course.
     */
    public function test_grouping_is_mapped(): void {
        global $DB;
        $grouping = self::getDataGenerator()->create_grouping(['courseid' => $this->course->id, 'name' => 'Lab']);
        $this->create_item('In the lab', ['groupingid' => $grouping->id]);
        $this->create_item('For all');

        $restored = $this->backup_and_restore();

        $newgroupingid = $DB->get_field('groupings', 'id', ['courseid' => $restored->course, 'name' => 'Lab'], MUST_EXIST);
        $this->assertNotEquals($grouping->id, $newgroupingid);
        $this->assertEquals(['In the lab' => $newgroupingid, 'For all' => 0], $this->item_field($restored, 'groupingid'));
    }

    /**
     * A grouping that was not restored leaves no id behind: the old one belongs to another course.
     */
    public function test_unmapped_grouping_is_cleared(): void {
        $grouping = self::getDataGenerator()->create_grouping(['courseid' => $this->course->id]);
        $this->create_item('In the lab', ['groupingid' => $grouping->id]);

        $restored = $this->backup_and_restore(null, ['groups' => false]);

        $this->assertEquals(['In the lab' => 0], $this->item_field($restored, 'groupingid'));
    }

    /**
     * A course link is kept only when the course is still there.
     */
    public function test_course_link_needs_an_existing_course(): void {
        $linked = self::getDataGenerator()->create_course();
        $this->create_item('Existing', ['linkcourseid' => $linked->id]);
        $this->create_item('Deleted', ['linkcourseid' => self::MISSING]);

        $restored = $this->backup_and_restore();

        $this->assertEquals(['Existing' => $linked->id, 'Deleted' => null], $this->item_field($restored, 'linkcourseid'));
        $this->assertNull($this->item_field($restored, 'linkcourseid')['Deleted']);
    }

    /**
     * A backup does not link items to a course whose completion the user who restores it may not see.
     */
    public function test_course_link_follows_the_rule_of_the_form(): void {
        global $DB;
        $category = self::getDataGenerator()->create_category();
        $linked = self::getDataGenerator()->create_course(['category' => $category->id]);
        $this->create_item('Linked', ['linkcourseid' => $linked->id]);
        $role = $DB->get_field('role', 'id', ['shortname' => 'editingteacher'], MUST_EXIST);
        $user = self::getDataGenerator()->create_user();
        role_assign($role, $user->id, \context_coursecat::instance($this->course->category));
        $this->setUser($user);

        $refused = $this->backup_and_restore();
        $DB->set_field('course', 'shortname', 'restored1', ['id' => $refused->course]);
        self::getDataGenerator()->enrol_user($user->id, $linked->id, 'editingteacher');
        $kept = $this->backup_and_restore();

        $this->assertNull($this->item_field($refused, 'linkcourseid')['Linked']);
        $this->assertEquals($linked->id, $this->item_field($kept, 'linkcourseid')['Linked']);
    }

    /**
     * A duplicate keeps the links of the original, whoever makes it.
     */
    public function test_duplicate_keeps_the_course_link(): void {
        global $DB;
        $linked = self::getDataGenerator()->create_course();
        $this->create_item('Linked', ['linkcourseid' => $linked->id]);
        $this->setUser($this->teacher);
        $this->assertArrayNotHasKey($linked->id, \checklist_class::get_linkable_courses());

        \core_courseformat\formatactions::cm($this->course)->duplicate($this->checklist->cmid);

        $this->assertSame(2, $DB->count_records('checklist_item', ['linkcourseid' => $linked->id]));
    }

    /**
     * A student who had completed the checklist is not announced again after the restore.
     */
    public function test_completion_state_is_restored(): void {
        global $DB;
        $itemid = $this->create_item('Done');
        $DB->insert_record('checklist_check', [
            'item' => $itemid, 'userid' => $this->student->id, 'usertimestamp' => 1700000000,
        ]);
        $DB->insert_record('checklist_comp_notification', [
            'checklistid' => $this->checklist->id, 'userid' => $this->student->id,
            'iscomplete' => 1, 'timenotified' => 1700000000,
        ]);

        // The new course starts a year later, which moves the dates of the work but not that of the last email.
        $restored = $this->backup_and_restore(null, ['course_startdate' => $this->course->startdate + YEARSECS]);

        $newitemid = $DB->get_field('checklist_item', 'id', ['checklist' => $restored->id], MUST_EXIST);
        $this->assertEquals(1700000000 + YEARSECS, $DB->get_field('checklist_check', 'usertimestamp', ['item' => $newitemid]));
        $state = $DB->get_record('checklist_comp_notification', ['checklistid' => $restored->id], '*', MUST_EXIST);
        $this->assertEquals($this->student->id, $state->userid);
        $this->assertEquals(1, $state->iscomplete);
        $this->assertEquals(1700000000, $state->timenotified);

        // An import backup carries no enrolments, and only participants are graded.
        enrol_get_plugin('manual')->add_default_instance(get_course($restored->course));
        $this->assertTrue(self::getDataGenerator()->enrol_user($this->student->id, $restored->course, 'student'));
        unset_config('noemailever');
        $sink = $this->redirectEmails();
        checklist_update_grades($restored);
        $this->assertSame(0, $sink->count());
        // The control: with no state restored, the same call announces the completion.
        $DB->delete_records('checklist_comp_notification', ['checklistid' => $restored->id]);
        checklist_update_grades($restored);
        $this->assertGreaterThan(0, $sink->count());
        $sink->close();
    }

    /**
     * Without user data nobody's rows are restored, private items included.
     *
     * @param string $setting the setting that is off, '#' standing for the course module id
     */
    #[TestWith(['users'])]
    #[TestWith(['checklist_#_userinfo'])]
    public function test_restore_without_user_data(string $setting): void {
        global $DB;
        $this->create_item('Shared');
        $this->create_item('Private', ['userid' => $this->student->id]);
        $DB->insert_record('checklist_comp_notification', [
            'checklistid' => $this->checklist->id, 'userid' => $this->student->id, 'iscomplete' => 1,
        ]);

        $restored = $this->backup_and_restore(null, [str_replace('#', $this->checklist->cmid, $setting) => false]);

        $this->assertEquals(['Shared' => 0], $this->item_field($restored, 'userid'));
        $this->assertFalse($DB->record_exists('checklist_comp_notification', ['checklistid' => $restored->id]));
    }

    /**
     * Rows of a user who is not in the backup are skipped, with all that hangs from a private item.
     */
    public function test_rows_of_an_unmapped_user_are_skipped(): void {
        global $DB;
        $gone = self::getDataGenerator()->create_user();
        $shared = $this->create_item('Shared');
        $private = $this->create_item('Private of the gone', ['userid' => $gone->id]);
        $this->create_item('Private of the student', ['userid' => $this->student->id]);
        foreach ([[$shared, $gone->id], [$shared, $this->student->id], [$private, $this->student->id]] as [$item, $user]) {
            $DB->insert_record('checklist_check', ['item' => $item, 'userid' => $user, 'usertimestamp' => 1700000000]);
            $DB->insert_record('checklist_comment', ['itemid' => $item, 'userid' => $user, 'text' => 'Teacher']);
            $DB->insert_record('checklist_comment_student', [
                'itemid' => $item, 'usermodified' => $user, 'text' => 'Student', 'timecreated' => 1, 'timemodified' => 1,
            ]);
        }
        foreach ([$gone->id, $this->student->id] as $user) {
            $DB->insert_record('checklist_comp_notification', ['checklistid' => $this->checklist->id, 'userid' => $user]);
        }

        $restored = $this->backup_and_restore(fn(string $xml): string => preg_replace(
            '~<(userid|usermodified)>' . $gone->id . '</~',
            '<$1>' . self::MISSING . '</',
            $xml
        ));

        $this->assertEquals(
            ['Shared' => 0, 'Private of the student' => $this->student->id],
            $this->item_field($restored, 'userid')
        );
        $newitemid = array_search('Shared', $DB->get_records_menu(
            'checklist_item',
            ['checklist' => $restored->id],
            '',
            'id, displaytext'
        ));
        $newids = $DB->get_fieldset('checklist_item', 'id', ['checklist' => $restored->id]);
        [$insql, $params] = $DB->get_in_or_equal($newids);
        foreach (['checklist_check' => 'item', 'checklist_comment' => 'itemid'] as $table => $column) {
            $this->assertEquals(
                [$newitemid => $this->student->id],
                $DB->get_records_select_menu($table, "$column $insql", $params, '', "$column, userid"),
                $table
            );
        }
        $this->assertEquals([$newitemid => $this->student->id], $DB->get_records_select_menu(
            'checklist_comment_student',
            "itemid $insql",
            $params,
            '',
            'itemid, usermodified'
        ));
        $this->assertEquals(
            [$this->student->id],
            $DB->get_fieldset('checklist_comp_notification', 'userid', ['checklistid' => $restored->id])
        );
        $columns = ['checklist_check' => 'userid', 'checklist_comment' => 'userid', 'checklist_comment_student' => 'usermodified'];
        foreach ($columns as $table => $column) {
            $this->assertFalse($DB->record_exists($table, [$column => 0]), $table);
        }
    }

    /**
     * A mark or comment whose author is not in the backup is restored with no author.
     */
    public function test_unmapped_author_is_cleared(): void {
        global $DB;
        $itemid = $this->create_item('Shared');
        $DB->insert_record('checklist_check', [
            'item' => $itemid, 'userid' => $this->student->id, 'teachermark' => CHECKLIST_TEACHERMARK_YES,
            'teachertimestamp' => 1700000000, 'teacherid' => $this->teacher->id,
        ]);
        $DB->insert_record('checklist_comment', [
            'itemid' => $itemid, 'userid' => $this->student->id, 'commentby' => $this->teacher->id, 'text' => 'Good',
        ]);

        $restored = $this->backup_and_restore(fn(string $xml): string => preg_replace(
            '~<(teacherid|commentby)>\d+</~',
            '<$1>' . self::MISSING . '</',
            $xml
        ));

        $newitemid = $DB->get_field('checklist_item', 'id', ['checklist' => $restored->id], MUST_EXIST);
        $check = $DB->get_record('checklist_check', ['item' => $newitemid], '*', MUST_EXIST);
        $this->assertNull($check->teacherid);
        $this->assertEquals(CHECKLIST_TEACHERMARK_YES, $check->teachermark);
        $comment = $DB->get_record('checklist_comment', ['itemid' => $newitemid], '*', MUST_EXIST);
        $this->assertEquals(0, $comment->commentby);
        $this->assertSame('Good', $comment->text);
    }

    /**
     * A backup made before this version, with neither groupings nor completion states and with a check
     * recorded twice, still restores: the two checks become one that keeps the tick and the mark.
     */
    public function test_old_backup_restores(): void {
        global $DB;
        $itemid = $this->create_item('Shared');
        $DB->insert_record('checklist_check', [
            'item' => $itemid, 'userid' => $this->student->id, 'teachermark' => CHECKLIST_TEACHERMARK_YES,
            'teachertimestamp' => 1700000000, 'teacherid' => $this->teacher->id,
        ]);
        $DB->insert_record('checklist_comp_notification', [
            'checklistid' => $this->checklist->id, 'userid' => $this->student->id, 'iscomplete' => 1,
        ]);

        $restored = $this->backup_and_restore(function (string $xml): string {
            $xml = preg_replace('~\s*<groupingid>.*?</groupingid>~s', '', $xml);
            $xml = preg_replace('~\s*<compnotifications>.*?</compnotifications>~s', '', $xml);
            $this->assertStringNotContainsString('grouping', $xml);
            $this->assertStringNotContainsString('notif', $xml);
            return str_replace('</checks>', '<check id="' . self::MISSING . '"><userid>' . $this->student->id . '</userid>' .
                '<usertimestamp>1600000000</usertimestamp><teachermark>0</teachermark>' .
                '<teachertimestamp>0</teachertimestamp><teacherid>$@NULL@$</teacherid></check></checks>', $xml);
        });

        $this->assertEquals(['Shared' => 0], $this->item_field($restored, 'groupingid'));
        $newitemid = $DB->get_field('checklist_item', 'id', ['checklist' => $restored->id], MUST_EXIST);
        $check = $DB->get_record('checklist_check', ['item' => $newitemid], '*', MUST_EXIST);
        $this->assertEquals(1600000000, $check->usertimestamp);
        $this->assertEquals(CHECKLIST_TEACHERMARK_YES, $check->teachermark);
        $this->assertEquals($this->teacher->id, $check->teacherid);
        $this->assertFalse($DB->record_exists('checklist_comp_notification', ['checklistid' => $restored->id]));
    }

    /**
     * The completion state of a user who left the course travels with its user.
     */
    public function test_completion_state_of_an_unenrolled_user_is_restored(): void {
        global $DB;
        $this->create_item('Done');
        $gone = self::getDataGenerator()->create_user();
        $DB->insert_record('checklist_comp_notification', [
            'checklistid' => $this->checklist->id, 'userid' => $gone->id, 'iscomplete' => 1,
        ]);

        $restored = $this->backup_and_restore();

        $this->assertEquals(
            [$gone->id],
            $DB->get_fieldset('checklist_comp_notification', 'userid', ['checklistid' => $restored->id])
        );
    }

    /**
     * A duplicate does not keep a link to a course that is gone.
     */
    public function test_duplicate_drops_the_link_to_a_deleted_course(): void {
        global $DB;
        $this->create_item('Linked', ['linkcourseid' => self::MISSING]);

        \core_courseformat\formatactions::cm($this->course)->duplicate($this->checklist->cmid);

        // The original and the copy.
        $this->assertSame(2, $DB->count_records('checklist_item'));
        $this->assertSame(1, $DB->count_records('checklist_item', ['linkcourseid' => self::MISSING]));
    }

    /**
     * The same user's checks on two items are restored as two checks.
     */
    public function test_each_item_keeps_its_own_check(): void {
        global $DB;
        foreach (['First' => 1600000000, 'Second' => 1700000000] as $text => $time) {
            $DB->insert_record('checklist_check', [
                'item' => $this->create_item($text), 'userid' => $this->student->id, 'usertimestamp' => $time,
            ]);
        }

        $restored = $this->backup_and_restore();

        $sql = 'SELECT i.displaytext, c.usertimestamp
                  FROM {checklist_item} i
                  JOIN {checklist_check} c ON c.item = i.id
                 WHERE i.checklist = ?';
        $this->assertEquals(['First' => 1600000000, 'Second' => 1700000000], $DB->get_records_sql_menu($sql, [$restored->id]));
    }

    /**
     * The grouping of an item goes with the activity alone into another course.
     */
    public function test_grouping_travels_with_the_activity(): void {
        global $CFG, $DB, $USER;
        $grouping = self::getDataGenerator()->create_grouping(['courseid' => $this->course->id, 'name' => 'Lab']);
        $this->create_item('In the lab', ['groupingid' => $grouping->id]);
        $target = self::getDataGenerator()->create_course();
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $this->checklist->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $rc = new \restore_controller(
            $backupid,
            $target->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_EXISTING_ADDING
        );
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $restored = $DB->get_record('checklist', ['course' => $target->id], '*', MUST_EXIST);
        $newgroupingid = $DB->get_field('groupings', 'id', ['courseid' => $target->id, 'name' => 'Lab'], MUST_EXIST);
        $this->assertEquals(['In the lab' => $newgroupingid], $this->item_field($restored, 'groupingid'));
    }
}
