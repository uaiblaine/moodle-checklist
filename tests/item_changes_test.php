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
 * Tests for what follows a change to the items of a checklist
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

use mod_checklist\local\checklist_comment_student;
use mod_checklist\local\checklist_item;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/checklist_testing_trait.php');

/**
 * Tests for what follows a change to the items of a checklist
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\checklist_class::class)]
final class item_changes_test extends \advanced_testcase {
    use checklist_testing_trait;

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $student;

    /** @var \stdClass */
    private $teacher;

    /**
     * Create a course with a student and a teacher.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->course = self::getDataGenerator()->create_course(['numsections' => 1]);
        $this->student = self::getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->teacher = self::getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($this->teacher);
    }

    /**
     * The names of the calendar events of the checklist.
     *
     * @param \stdClass $checklist
     * @return string[]
     */
    private function get_event_names(\stdClass $checklist): array {
        global $DB;
        return array_values($DB->get_records_menu(
            'event',
            ['modulename' => 'checklist', 'instance' => $checklist->id],
            'name',
            'id, name'
        ));
    }

    /**
     * Only a due date that everybody is shown goes on the calendar of the course.
     */
    public function test_events_exist_only_for_items_shown_to_everyone(): void {
        $checklist = $this->create_checklist($this->course, ['duedatesoncalendar' => 1]);
        $due = ['duetime' => time() + DAYSECS];
        $this->create_item($checklist, $due + ['displaytext' => 'Open']);
        $this->create_item($checklist, $due + ['displaytext' => 'Hidden', 'hidden' => CHECKLIST_HIDDEN_MANUAL]);
        $this->create_item($checklist, $due + [
            'displaytext' => 'Grouping', 'groupingid' => $this->create_grouping_for($this->course, []),
        ]);

        checklist_refresh_events($this->course->id);

        $this->assertSame(['Open'], $this->get_event_names($checklist));
    }

    /**
     * Hiding an item removes its event, and showing it brings the event back.
     */
    public function test_hiding_and_showing_an_item_updates_its_event(): void {
        $checklist = $this->create_checklist($this->course, ['duedatesoncalendar' => 1]);
        $itemid = $this->create_item($checklist, ['displaytext' => 'Task', 'duetime' => time() + DAYSECS]);
        checklist_refresh_events($this->course->id);
        $this->assertSame(['Task'], $this->get_event_names($checklist));

        $this->open_page($checklist, 'edit', 0, ['action' => 'showhideitems', 'items' => [$itemid]]);
        $this->assertEquals(CHECKLIST_HIDDEN_MANUAL, checklist_item::fetch(['id' => $itemid])->hidden);
        $this->assertSame([], $this->get_event_names($checklist));

        $this->open_page($checklist, 'edit', 0, ['action' => 'showhideitems', 'items' => [$itemid]]);
        $this->assertSame(['Task'], $this->get_event_names($checklist));
    }

    /**
     * Hiding a section heading removes the events of the activities below it.
     */
    public function test_hiding_a_section_updates_the_events_below_it(): void {
        global $DB;
        $page = self::getDataGenerator()->create_module('page', ['course' => $this->course->id, 'section' => 1, 'name' => 'Page']);
        $checklist = $this->create_checklist($this->course, [
            'duedatesoncalendar' => 1, 'autopopulate' => CHECKLIST_AUTOPOPULATE_COURSE,
        ]);
        $this->open_page($checklist, 'edit');
        $DB->set_field('checklist_item', 'duetime', time() + DAYSECS, ['checklist' => $checklist->id, 'moduleid' => $page->cmid]);
        checklist_refresh_events($this->course->id);
        $this->assertSame(['Page'], $this->get_event_names($checklist));
        $heading = $DB->get_field('checklist_item', 'id', [
            'checklist' => $checklist->id, 'itemoptional' => CHECKLIST_OPTIONAL_HEADING,
        ], MUST_EXIST);

        $this->open_page($checklist, 'edit', 0, ['action' => 'showhideitems', 'items' => [$heading]]);

        $this->assertSame([], $this->get_event_names($checklist));
    }

    /**
     * The event of an imported activity follows the visibility of the activity, whoever opens the checklist.
     */
    public function test_event_follows_the_visibility_of_the_activity(): void {
        global $DB;
        $page = self::getDataGenerator()->create_module('page', ['course' => $this->course->id, 'section' => 1, 'name' => 'Page']);
        $checklist = $this->create_checklist($this->course, [
            'duedatesoncalendar' => 1, 'autopopulate' => CHECKLIST_AUTOPOPULATE_COURSE,
        ]);
        $this->open_page($checklist, 'edit');
        $DB->set_field('checklist_item', 'duetime', time() + DAYSECS, ['checklist' => $checklist->id, 'moduleid' => $page->cmid]);
        checklist_refresh_events($this->course->id);
        $this->assertSame(['Page'], $this->get_event_names($checklist));
        $this->setUser($this->student);

        set_coursemodule_visible($page->cmid, 0);
        $this->open_page($checklist, 'view', $this->student->id);
        $this->assertSame([], $this->get_event_names($checklist));

        set_coursemodule_visible($page->cmid, 1);
        $this->open_page($checklist, 'view', $this->student->id);
        $this->assertSame(['Page'], $this->get_event_names($checklist));
    }

    /**
     * Limiting an item to a grouping removes its event, and opening it brings the event back.
     */
    public function test_setting_a_grouping_updates_the_event(): void {
        $grouping = $this->create_grouping_for($this->course, []);
        $checklist = $this->create_checklist($this->course, ['duedatesoncalendar' => 1]);
        $itemid = $this->create_item($checklist, ['duetime' => time() + DAYSECS]);
        checklist_refresh_events($this->course->id);
        $this->assertSame(['Item'], $this->get_event_names($checklist));

        $this->save_item_form($checklist, $itemid, ['groupingid' => $grouping]);
        $this->assertSame([], $this->get_event_names($checklist));

        $this->save_item_form($checklist, $itemid);
        $this->assertSame(['Item'], $this->get_event_names($checklist));
    }

    /**
     * Store a tick, a comment by the teacher and a comment by the student.
     *
     * @param int $itemid
     */
    private function add_user_data(int $itemid): void {
        global $DB;
        $this->tick($itemid, $this->student);
        $DB->insert_record('checklist_comment', [
            'itemid' => $itemid, 'userid' => $this->student->id, 'commentby' => $this->teacher->id, 'text' => 'Well done',
        ]);
        $user = $this->teacher;
        $this->setUser($this->student);
        checklist_comment_student::update_or_create_student_comment($itemid, 'Thanks');
        $this->setUser($user);
    }

    /**
     * How many ticks, teacher comments and student comments the item has.
     *
     * @param int $itemid
     * @return int[]
     */
    private function count_user_data(int $itemid): array {
        global $DB;
        return [
            $DB->count_records('checklist_check', ['item' => $itemid]),
            $DB->count_records('checklist_comment', ['itemid' => $itemid]),
            $DB->count_records('checklist_comment_student', ['itemid' => $itemid]),
        ];
    }

    /**
     * Deleting an item deletes everything stored about it, and nothing about the other items.
     */
    public function test_deleting_an_item_deletes_its_comments(): void {
        $checklist = $this->create_checklist($this->course);
        $kept = $this->create_item($checklist);
        $deleted = $this->create_item($checklist);
        $this->add_user_data($kept);
        $this->add_user_data($deleted);
        $this->assertSame([1, 1, 1], $this->count_user_data($deleted));

        $this->open_page($checklist, 'edit', 0, ['action' => 'deleteitem', 'itemid' => $deleted]);

        $this->assertSame([0, 0, 0], $this->count_user_data($deleted));
        $this->assertSame([1, 1, 1], $this->count_user_data($kept));
    }

    /**
     * Resetting the course deletes the student comments with the rest of the progress.
     */
    public function test_course_reset_deletes_the_student_comments(): void {
        $checklist = $this->create_checklist($this->course);
        $itemid = $this->create_item($checklist);
        $this->add_user_data($itemid);

        checklist_reset_userdata((object)['courseid' => $this->course->id]);
        $this->assertSame([1, 1, 1], $this->count_user_data($itemid));

        checklist_reset_userdata((object)['courseid' => $this->course->id, 'reset_checklist_progress' => 1]);
        $this->assertSame([0, 0, 0], $this->count_user_data($itemid));
    }

    /**
     * The indent a request may set is bounded, on the item and on the items that move with it.
     */
    public function test_indent_is_bounded(): void {
        global $DB;
        $checklist = $this->create_checklist($this->course);
        $this->create_item($checklist);
        $indent = function (string $text) use ($checklist, $DB): int {
            $select = 'checklist = ? AND ' . $DB->sql_compare_text('displaytext') . ' = ?';
            return (int)$DB->get_field_select('checklist_item', 'indent', $select, [$checklist->id, $text], MUST_EXIST);
        };

        foreach (['Deep' => CHECKLIST_MAX_INDENT + 30, 'Usual' => 2] as $text => $value) {
            $this->open_page($checklist, 'edit', 0, ['action' => 'additem', 'displaytext' => $text, 'indent' => $value]);
        }
        // Added with no page, which cannot be drawn with a negative indent.
        (new \checklist_class($checklist->cmid))->additem('Negative', 0, -3);
        $this->assertSame([CHECKLIST_MAX_INDENT, 0, 2], [$indent('Deep'), $indent('Negative'), $indent('Usual')]);

        $parent = $this->create_item($checklist, ['displaytext' => 'Parent', 'indent' => CHECKLIST_MAX_INDENT - 1]);
        $this->create_item($checklist, ['displaytext' => 'Child', 'indent' => CHECKLIST_MAX_INDENT]);
        $this->open_page($checklist, 'edit', 0, ['action' => 'indentitem', 'itemid' => $parent]);
        $this->assertSame([CHECKLIST_MAX_INDENT, CHECKLIST_MAX_INDENT], [$indent('Parent'), $indent('Child')]);
    }

    /**
     * An action the edit page does not know is refused with a message that exists.
     */
    public function test_unknown_action_is_refused(): void {
        $checklist = $this->create_checklist($this->course);
        $this->create_item($checklist);
        try {
            $this->open_page($checklist, 'edit', 0, ['action' => 'bogus']);
            $this->fail('An unknown action was accepted');
        } catch (\moodle_exception $exception) {
            $this->assertSame('invalidaction', $exception->errorcode);
            $this->assertTrue(get_string_manager()->string_exists('invalidaction', 'mod_checklist'));
        }
    }

    /**
     * A student who opens the checklist renames the event of a renamed activity, with no right to edit the calendar.
     */
    public function test_a_student_opening_the_checklist_renames_the_event(): void {
        global $DB;
        $page = self::getDataGenerator()->create_module('page', ['course' => $this->course->id, 'section' => 1, 'name' => 'Page']);
        $checklist = $this->create_checklist($this->course, [
            'duedatesoncalendar' => 1, 'autopopulate' => CHECKLIST_AUTOPOPULATE_COURSE,
        ]);
        $this->open_page($checklist, 'edit');
        $DB->set_field('checklist_item', 'duetime', time() + DAYSECS, ['checklist' => $checklist->id, 'moduleid' => $page->cmid]);
        checklist_refresh_events($this->course->id);
        $this->assertSame(['Page'], $this->get_event_names($checklist));
        set_coursemodule_name($page->cmid, 'Renamed');
        $this->setUser($this->student);

        $this->open_page($checklist, 'view', $this->student->id);

        $this->assertSame(['Renamed'], $this->get_event_names($checklist));
    }
}
