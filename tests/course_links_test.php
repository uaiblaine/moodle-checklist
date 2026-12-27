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
 * Tests for the items linked to a course
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

use mod_checklist\local\autoupdate;
use mod_checklist\local\checklist_item;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/checklist_testing_trait.php');

/**
 * Tests for the items linked to a course
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\checklist_class::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_checklist\local\checklist_item::class)]
final class course_links_test extends \advanced_testcase {
    use checklist_testing_trait;

    /** @var \stdClass */
    private $course;

    /** @var \stdClass The course the items are linked to. */
    private $linked;

    /** @var \stdClass */
    private $student;

    /** @var \stdClass */
    private $teacher;

    /**
     * Create a teacher of two courses, the second one tracking completion.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('linkcourses', 1, 'mod_checklist');
        $generator = self::getDataGenerator();
        $this->course = $generator->create_course(['enablecompletion' => 1]);
        $this->linked = $generator->create_course(['enablecompletion' => 1]);
        $this->student = $generator->create_and_enrol($this->course, 'student');
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $generator->enrol_user($this->teacher->id, $this->linked->id, 'editingteacher');
    }

    /**
     * Record that the student completed the linked course, as core does.
     */
    private function complete_linked_course(): void {
        global $CFG;
        require_once($CFG->dirroot . '/completion/completion_completion.php');
        self::getDataGenerator()->enrol_user($this->student->id, $this->linked->id, 'student');
        $completion = new \completion_completion(['userid' => $this->student->id, 'course' => $this->linked->id]);
        $completion->mark_complete();
    }

    /**
     * The ways a stored link stops being offered.
     *
     * @return array[]
     */
    public static function unoffered_link_provider(): array {
        return [
            'The course is hidden' => ['hidden'],
            'Linking is turned off' => ['off'],
            'The editor left the course' => ['left'],
            'The course is deleted' => ['deleted'],
        ];
    }

    /**
     * Saving the form of an item keeps a link the form could not show, and the ticks with it.
     *
     * @param string $reason
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('unoffered_link_provider')]
    public function test_editing_keeps_a_link_that_is_no_longer_offered(string $reason): void {
        global $DB;
        $checklist = $this->create_checklist($this->course, ['autoupdate' => CHECKLIST_AUTOUPDATE_YES]);
        $itemid = $this->create_item($checklist, ['linkcourseid' => $this->linked->id]);
        $this->tick($itemid, $this->student);
        $this->setUser($this->teacher);
        $this->assertArrayHasKey($this->linked->id, \checklist_class::get_linkable_courses());

        switch ($reason) {
            case 'hidden':
                $DB->set_field('course', 'visible', 0, ['id' => $this->linked->id]);
                break;
            case 'off':
                set_config('linkcourses', 0, 'mod_checklist');
                break;
            case 'left':
                $instance = $DB->get_record('enrol', ['courseid' => $this->linked->id, 'enrol' => 'manual'], '*', MUST_EXIST);
                enrol_get_plugin('manual')->unenrol_user($instance, $this->teacher->id);
                break;
            case 'deleted':
                delete_course($this->linked->id, false);
                break;
        }
        $this->save_item_form($checklist, $itemid, ['displaytext' => 'Renamed']);

        $item = checklist_item::fetch(['id' => $itemid]);
        $this->assertSame('Renamed', $item->displaytext);
        $this->assertEquals($this->linked->id, $item->linkcourseid);
        $this->assertTrue($this->is_ticked($itemid, $this->student));
    }

    /**
     * A link the form did offer is removed when the form comes back without it.
     */
    public function test_editing_removes_an_offered_link(): void {
        $checklist = $this->create_checklist($this->course, ['autoupdate' => CHECKLIST_AUTOUPDATE_YES]);
        $itemid = $this->create_item($checklist, ['linkcourseid' => $this->linked->id]);
        $this->tick($itemid, $this->student);
        $this->setUser($this->teacher);

        $this->save_item_form($checklist, $itemid);

        $this->assertNull(checklist_item::fetch(['id' => $itemid])->linkcourseid);
        $this->assertFalse($this->is_ticked($itemid, $this->student));
    }

    /**
     * A URL typed in the form replaces a link that is no longer offered.
     */
    public function test_a_new_url_replaces_a_link_that_is_no_longer_offered(): void {
        $checklist = $this->create_checklist($this->course);
        $itemid = $this->create_item($checklist, ['linkcourseid' => $this->linked->id]);
        set_config('linkcourses', 0, 'mod_checklist');
        $this->setUser($this->teacher);

        $this->save_item_form($checklist, $itemid, ['linkurl' => 'https://example.org/']);

        $item = checklist_item::fetch(['id' => $itemid]);
        $this->assertNull($item->linkcourseid);
        $this->assertSame('https://example.org/', $item->linkurl);
    }

    /**
     * An item cannot be linked to a course the form does not offer.
     */
    public function test_editing_refuses_a_course_that_is_not_offered(): void {
        $other = self::getDataGenerator()->create_course(['enablecompletion' => 1]);
        $checklist = $this->create_checklist($this->course);
        $itemid = $this->create_item($checklist);
        $this->setUser($this->teacher);

        $this->save_item_form($checklist, $itemid, ['linkcourseid' => $other->id]);
        $this->assertNull(checklist_item::fetch(['id' => $itemid])->linkcourseid);

        $this->save_item_form($checklist, $itemid, ['linkcourseid' => $this->linked->id]);
        $this->assertEquals($this->linked->id, checklist_item::fetch(['id' => $itemid])->linkcourseid);
    }

    /**
     * Students can see and tick a checklist with an item linked to a deleted course.
     */
    public function test_student_page_survives_a_deleted_course(): void {
        $checklist = $this->create_checklist($this->course, ['autoupdate' => CHECKLIST_AUTOUPDATE_YES]);
        $itemid = $this->create_item($checklist, ['linkcourseid' => $this->linked->id]);
        delete_course($this->linked->id, false);
        $this->setUser($this->student);

        $this->open_page($checklist, 'view', $this->student->id, ['action' => 'updatechecks', 'items' => [$itemid]]);

        // Nothing will ever update the item automatically, so the student does.
        $this->assertTrue($this->is_ticked($itemid, $this->student));
    }

    /**
     * Teachers can see the reports and mark an item linked to a deleted course.
     */
    public function test_report_survives_a_deleted_course(): void {
        $checklist = $this->create_checklist($this->course, [
            'autoupdate' => CHECKLIST_AUTOUPDATE_YES,
            'teacheredit' => CHECKLIST_MARKING_TEACHER,
        ]);
        $itemid = $this->create_item($checklist, ['linkcourseid' => $this->linked->id]);
        delete_course($this->linked->id, false);
        $this->setUser($this->teacher);

        $this->assertStringContainsString('checklistreport', $this->open_page($checklist, 'report'));
        $this->open_page($checklist, 'report', $this->student->id, [
            'action' => 'updatechecks', 'items' => [$itemid => CHECKLIST_TEACHERMARK_YES],
        ]);

        $this->assertTrue($this->is_marked($itemid, $this->student));
    }

    /**
     * The routes through which the completion of a course ticks an item.
     *
     * @return array[]
     */
    public static function completion_route_provider(): array {
        return [
            'The course is completed' => ['completed'],
            'An item is linked to a completed course' => ['linked'],
            'All the automatic items are updated' => ['all'],
        ];
    }

    /**
     * The completion of a course only ticks items while linking to courses is turned on.
     *
     * @param string $route
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('completion_route_provider')]
    public function test_course_completion_ticks_nothing_when_linking_is_off(string $route): void {
        $checklist = $this->create_checklist($this->course);
        $itemid = $this->create_item($checklist, $route === 'linked' ? [] : ['linkcourseid' => $this->linked->id]);
        $this->setUser($this->teacher);
        if ($route !== 'completed') {
            set_config('linkcourses', 0, 'mod_checklist');
            $this->complete_linked_course();
        }

        $act = function () use ($route, $checklist, $itemid) {
            switch ($route) {
                case 'completed':
                    $event = \core\event\course_completed::create([
                        'objectid' => 1,
                        'relateduserid' => $this->student->id,
                        'context' => \context_course::instance($this->linked->id),
                        'courseid' => $this->linked->id,
                        'other' => ['relateduserid' => $this->student->id],
                    ]);
                    autoupdate::update_from_event($event);
                    break;
                case 'linked':
                    // The link itself is refused while it is off, so ask for the update of an item that already has it.
                    $chk = new class ($checklist->cmid) extends \checklist_class {
                        /**
                         * Update the item.
                         * @param checklist_item $item
                         */
                        public function update_item(checklist_item $item): void {
                            $this->update_course_completion_for_item($item);
                        }
                    };
                    $item = checklist_item::fetch(['id' => $itemid]);
                    $item->linkcourseid = $this->linked->id;
                    $chk->update_item($item);
                    break;
                case 'all':
                    (new \checklist_class($checklist->cmid))->update_all_autoupdate_checks();
                    break;
            }
        };

        set_config('linkcourses', 0, 'mod_checklist');
        $act();
        $this->assertFalse($this->is_ticked($itemid, $this->student));

        set_config('linkcourses', 1, 'mod_checklist');
        $act();
        $this->assertTrue($this->is_ticked($itemid, $this->student));
    }

    /**
     * While linking to courses is turned off the student ticks the item, as nothing else will.
     */
    public function test_linked_item_is_ticked_by_hand_when_linking_is_off(): void {
        $checklist = $this->create_checklist($this->course, ['autoupdate' => CHECKLIST_AUTOUPDATE_YES]);
        $itemid = $this->create_item($checklist, ['linkcourseid' => $this->linked->id]);
        $this->setUser($this->student);
        $post = ['action' => 'updatechecks', 'items' => [$itemid]];

        $this->open_page($checklist, 'view', $this->student->id, $post);
        $this->assertFalse($this->is_ticked($itemid, $this->student));

        set_config('linkcourses', 0, 'mod_checklist');
        $this->open_page($checklist, 'view', $this->student->id, $post);
        $this->assertTrue($this->is_ticked($itemid, $this->student));
    }

    /**
     * An imported row follows the link rules of the form, and its text is cleaned like the form cleans it.
     */
    public function test_import_applies_the_rules_of_the_form(): void {
        $other = self::getDataGenerator()->create_course();
        $checklist = $this->create_checklist($this->course);
        $this->setUser($this->teacher);
        $import = function (array $row) use ($checklist): checklist_item {
            $chk = new \checklist_class($checklist->cmid);
            return checklist_item::fetch(['id' => $chk->import_item((object)$row, 1)]);
        };

        $item = $import(['displaytext' => 'Read <script>alert(1)</script>this', 'linkcourseid' => $this->linked->id]);
        $this->assertEquals($this->linked->id, $item->linkcourseid);
        $this->assertStringNotContainsString('<script>', $item->displaytext);

        $item = $import(['displaytext' => 'Not offered', 'linkcourseid' => $other->id, 'linkurl' => 'example.org']);
        $this->assertNull($item->linkcourseid);
        $this->assertSame('http://example.org', $item->linkurl);

        $this->assertSame('', $import(['displaytext' => 'Script', 'linkurl' => 'javascript:alert(1)'])->linkurl);

        set_config('linkcourses', 0, 'mod_checklist');
        $this->assertNull($import(['displaytext' => 'Off', 'linkcourseid' => $this->linked->id])->linkcourseid);
    }

    /**
     * The import page itself applies those rules to every row.
     */
    public function test_import_page_applies_the_rules_of_the_form(): void {
        global $CFG, $DB, $PAGE, $USER;
        $other = self::getDataGenerator()->create_course();
        $checklist = $this->create_checklist($this->course);
        $this->setUser($this->teacher);
        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $draftid, 'filepath' => '/', 'filename' => 'items.csv',
        ], "Text,Indent,Type,Due,Colour,Course\n"
            . "Offered,99,0,0,red,{$this->linked->id}\n"
            . "Not <b>offered</b>,0,0,0,red,{$other->id}\n"
            . ",0,0,0,red,\n");
        $PAGE = new \moodle_page();
        $_GET = ['id' => $checklist->cmid];
        $_POST = [
            'id' => $checklist->cmid,
            'sesskey' => sesskey(),
            '_qf__checklist_import_form' => 1,
            'importfile' => $draftid,
            'submitbutton' => 'Import',
        ];
        try {
            require($CFG->dirroot . '/mod/checklist/import.php');
            $this->fail('The page did not go back to the list of items');
        } catch (\moodle_exception $exception) {
            $this->assertSame('redirecterrordetected', $exception->errorcode);
        } finally {
            $_GET = $_POST = [];
        }

        $items = array_values($DB->get_records('checklist_item', ['checklist' => $checklist->id], 'position'));
        $this->assertSame(['Offered', 'Not offered'], array_column($items, 'displaytext'));
        $this->assertEquals([$this->linked->id, null], array_column($items, 'linkcourseid'));
        $this->assertEquals([CHECKLIST_MAX_INDENT, 0], array_column($items, 'indent'));
    }

    /**
     * The courses offered are the ones where the editor may see who completed them.
     */
    public function test_linkable_courses_are_the_ones_whose_completion_the_editor_may_see(): void {
        global $DB;
        $generator = self::getDataGenerator();
        $this->setUser($this->teacher);
        $this->assertArrayHasKey($this->linked->id, \checklist_class::get_linkable_courses());

        $unrelated = $generator->create_course();
        $asstudent = $generator->create_course();
        $generator->enrol_user($this->teacher->id, $asstudent->id, 'student');
        $hidden = $generator->create_course(['visible' => 0]);
        $generator->enrol_user($this->teacher->id, $hidden->id, 'editingteacher');

        // The enrolment is suspended but the role stays, in a course open to guests.
        $lapsed = $generator->create_course();
        $guest = $DB->get_record('enrol', ['courseid' => $lapsed->id, 'enrol' => 'guest'], '*', MUST_EXIST);
        enrol_get_plugin('guest')->update_status($guest, ENROL_INSTANCE_ENABLED);
        $generator->enrol_user($this->teacher->id, $lapsed->id, 'editingteacher', 'manual', 0, 0, ENROL_USER_SUSPENDED);
        $this->assertTrue(has_capability('report/completion:view', \context_course::instance($lapsed->id)));

        $courses = \checklist_class::get_linkable_courses();
        $this->assertEqualsCanonicalizing([$this->course->id, $this->linked->id], array_keys($courses));

        // A manager is not enrolled, but may enter every course.
        $manager = $generator->create_user();
        $generator->role_assign('manager', $manager->id);
        $this->setUser($manager);
        $courses = \checklist_class::get_linkable_courses();
        $this->assertArrayHasKey($unrelated->id, $courses);
        $this->assertArrayNotHasKey($hidden->id, $courses);
        $this->assertArrayNotHasKey(SITEID, $courses);
    }

    /**
     * The number of queries does not grow with the number of courses.
     */
    public function test_linkable_courses_are_read_in_bulk(): void {
        global $DB;
        $manager = self::getDataGenerator()->create_user();
        self::getDataGenerator()->role_assign('manager', $manager->id);
        $this->setUser($manager);
        \checklist_class::get_linkable_courses();
        $count = function () use ($DB): int {
            $before = $DB->perf_get_reads();
            \checklist_class::get_linkable_courses();
            return $DB->perf_get_reads() - $before;
        };

        $few = $count();
        for ($i = 0; $i < 10; $i++) {
            self::getDataGenerator()->create_course();
        }
        $this->assertCount(12, \checklist_class::get_linkable_courses());
        $this->assertSame($few, $count());
    }

    /**
     * The current link of an item is accepted when the form posts it back, although it is no longer offered.
     */
    public function test_a_posted_current_link_survives_the_form(): void {
        global $DB;
        $checklist = $this->create_checklist($this->course);
        $itemid = $this->create_item($checklist, ['linkcourseid' => $this->linked->id]);
        // Hidden after the form was drawn with the course in it.
        $DB->set_field('course', 'visible', 0, ['id' => $this->linked->id]);
        $this->setUser($this->teacher);

        $this->save_item_form($checklist, $itemid, [
            'linkcourseid' => $this->linked->id, 'linkurl' => 'https://example.org/',
        ]);

        $item = checklist_item::fetch(['id' => $itemid]);
        $this->assertEquals($this->linked->id, $item->linkcourseid);
        $this->assertNull($item->linkurl);
    }

    /**
     * An item linked to a course has no URL.
     */
    public function test_a_course_link_drops_the_url(): void {
        $checklist = $this->create_checklist($this->course);
        $itemid = $this->create_item($checklist);
        $this->setUser($this->teacher);

        $this->save_item_form($checklist, $itemid, [
            'linkcourseid' => $this->linked->id, 'linkurl' => 'https://example.org/',
        ]);

        $item = checklist_item::fetch(['id' => $itemid]);
        $this->assertEquals($this->linked->id, $item->linkcourseid);
        $this->assertNull($item->linkurl);
    }

    /**
     * Nothing updates an item linked to a course that tracks no completion, so the student ticks it.
     */
    public function test_a_course_without_completion_is_ticked_by_hand(): void {
        global $DB;
        $checklist = $this->create_checklist($this->course, ['autoupdate' => CHECKLIST_AUTOUPDATE_YES]);
        $itemid = $this->create_item($checklist, ['linkcourseid' => $this->linked->id]);
        $this->setUser($this->student);
        $post = ['action' => 'updatechecks', 'items' => [$itemid]];
        $this->open_page($checklist, 'view', $this->student->id, $post);
        $this->assertFalse($this->is_ticked($itemid, $this->student));

        $DB->set_field('course', 'enablecompletion', 0, ['id' => $this->linked->id]);
        $this->open_page($checklist, 'view', $this->student->id, $post);

        $this->assertTrue($this->is_ticked($itemid, $this->student));
    }

    /**
     * Only a user who may edit the items imports them.
     */
    public function test_import_needs_the_right_to_edit(): void {
        global $DB;
        $checklist = $this->create_checklist($this->course);
        $row = (object)['displaytext' => 'Imported'];

        $this->setUser($this->student);
        $this->assertFalse((new \checklist_class($checklist->cmid))->import_item($row, 1));
        $this->assertSame(0, $DB->count_records('checklist_item', ['checklist' => $checklist->id]));

        $this->setUser($this->teacher);
        $this->assertNotFalse((new \checklist_class($checklist->cmid))->import_item($row, 1));
    }
}
