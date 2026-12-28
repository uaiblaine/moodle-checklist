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
 * Tests for who is shown an item, and may write to it
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

use mod_checklist\external\update_item_state;
use mod_checklist\local\checklist_item;
use mod_checklist\output\mobile;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/checklist_testing_trait.php');

/**
 * Tests for who is shown an item, and may write to it
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\checklist_class::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_checklist\local\checklist_item::class)]
final class item_visibility_test extends \advanced_testcase {
    use checklist_testing_trait;

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $student;

    /** @var \stdClass */
    private $teacher;

    /** @var int The grouping the student is not in. */
    private $othergrouping;

    /** @var int The grouping the student is in. */
    private $owngrouping;

    /**
     * Create a student and two groupings, one of them with the student.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $this->course = $generator->create_course(['enablecompletion' => 1]);
        $this->student = $generator->create_and_enrol($this->course, 'student', ['firstname' => 'Anna']);
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $this->owngrouping = $this->create_grouping_for($this->course, [$this->student]);
        $this->othergrouping = $this->create_grouping_for($this->course, []);
    }

    /**
     * Create one item of each kind, all of them worded by their key.
     *
     * @param \stdClass $checklist
     * @return int[] item ids: open, own, other (grouping), hidden, bymodule
     */
    private function create_items_of_each_kind(\stdClass $checklist): array {
        return [
            'open' => $this->create_item($checklist, ['displaytext' => 'Open item']),
            'own' => $this->create_item($checklist, ['displaytext' => 'Own item', 'groupingid' => $this->owngrouping]),
            'other' => $this->create_item($checklist, ['displaytext' => 'Other item', 'groupingid' => $this->othergrouping]),
            'hidden' => $this->create_item($checklist, ['displaytext' => 'Hidden item', 'hidden' => CHECKLIST_HIDDEN_MANUAL]),
            'bymodule' => $this->create_item($checklist, ['displaytext' => 'Bymod item', 'hidden' => CHECKLIST_HIDDEN_BYMODULE]),
        ];
    }

    /**
     * The predicate, for a member, for everybody else and for a preview with no user.
     */
    public function test_is_shown(): void {
        $checklist = $this->create_checklist($this->course);
        $items = array_map(function (int $id): checklist_item {
            return checklist_item::fetch(['id' => $id]);
        }, $this->create_items_of_each_kind($checklist));
        $shown = function ($groupings) use ($items): array {
            return array_keys(array_filter($items, function (checklist_item $item) use ($groupings) {
                return $item->is_shown($groupings);
            }));
        };

        $this->assertSame(['open', 'own'], $shown([$this->owngrouping]));
        $this->assertSame(['open'], $shown([]));
        $this->assertSame(['open', 'own', 'other'], $shown(false));
        $this->assertTrue($items['open']->is_shown_to_everyone());
        $this->assertFalse($items['own']->is_shown_to_everyone());
        $this->assertFalse($items['hidden']->is_shown_to_everyone());
    }

    /**
     * The web page, the app, the progress and the grade all count the same items.
     */
    public function test_every_reader_agrees(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/checklist/lib.php');
        $checklist = $this->create_checklist($this->course);
        $items = $this->create_items_of_each_kind($checklist);
        $this->tick($items['open'], $this->student);
        $this->setUser($this->student);

        $page = $this->open_page($checklist, 'view', $this->student->id);
        foreach (['Open' => true, 'Own' => true, 'Other' => false, 'Hidden' => false, 'Bymod' => false] as $text => $shown) {
            $this->assertSame($shown, str_contains($page, $text . ' item'), $text);
        }

        $data = (new \checklist_class($checklist->cmid, $this->student->id))->get_items_for_template();
        $this->assertEquals([$items['open'], $items['own']], array_column($data->items, 'itemid'));
        $this->assertEquals(50, $data->progressall);

        $this->assertEquals([1, 2], \checklist_class::get_user_progress($checklist->id, $this->student->id));

        checklist_update_grades($checklist);
        $this->assertEquals(50, $this->get_grade($checklist, $this->student));
    }

    /**
     * An item of a grouping that was deleted is shown to nobody, so it does not count for the grade.
     */
    public function test_grade_ignores_an_item_whose_grouping_was_deleted(): void {
        $checklist = $this->create_checklist($this->course);
        $this->tick($this->create_item($checklist), $this->student);
        $this->create_item($checklist, ['groupingid' => $this->othergrouping]);
        groups_delete_grouping($this->othergrouping);
        groups_delete_grouping($this->owngrouping);

        checklist_update_grades($checklist);

        $this->assertEquals([1, 1], \checklist_class::get_user_progress($checklist->id, $this->student->id));
        $this->assertEquals(100, $this->get_grade($checklist, $this->student));
    }

    /**
     * The progress bars of the report count the items each student is shown.
     */
    public function test_report_progress_counts_the_items_of_each_student(): void {
        global $SESSION;
        $member = self::getDataGenerator()->create_and_enrol($this->course, 'student', ['firstname' => 'Zoe']);
        $grouping = $this->create_grouping_for($this->course, [$member]);
        $checklist = $this->create_checklist($this->course);
        $this->tick($this->create_item($checklist), $this->student);
        $this->create_item($checklist, ['groupingid' => $grouping]);
        $this->setUser($this->teacher);

        $page = $this->open_page($checklist, 'report', 0, ['action' => 'showprogressbars']);
        unset($SESSION->checklist_report);

        // Anna has ticked her only item; Zoe has ticked none of two.
        $this->assertMatchesRegularExpression('~\(1/1\).*\(0/2\)~s', $page);
    }

    /**
     * The app shows a teacher the items of every grouping, like the preview on the site.
     */
    public function test_app_preview_shows_every_grouping(): void {
        $checklist = $this->create_checklist($this->course);
        $items = $this->create_items_of_each_kind($checklist);
        $this->setUser($this->teacher);

        $view = mobile::mobile_course_view([
            'cmid' => $checklist->cmid, 'courseid' => $this->course->id, 'appversioncode' => 44000,
        ]);

        $this->assertStringContainsString("itemTemplate{$items['own']}>", $view['templates'][0]['html']);
        $this->assertStringContainsString("itemTemplate{$items['other']}>", $view['templates'][0]['html']);
        $this->assertStringNotContainsString("itemTemplate{$items['hidden']}>", $view['templates'][0]['html']);
    }

    /**
     * The routes through which a student ticks an item.
     *
     * @return array[]
     */
    public static function tick_route_provider(): array {
        return [
            'The form' => ['form'],
            'The script of the page' => ['ajax'],
            'The web service' => ['service'],
        ];
    }

    /**
     * Send the state of one item.
     *
     * @param string $route
     * @param \stdClass $checklist
     * @param int $itemid
     * @param bool $state
     */
    private function send_tick(string $route, \stdClass $checklist, int $itemid, bool $state): void {
        switch ($route) {
            case 'form':
                $this->open_page($checklist, 'view', $this->student->id, [
                    'action' => 'updatechecks', 'items' => $state ? [$itemid] : [],
                ]);
                break;
            case 'ajax':
                (new \checklist_class($checklist->cmid, $this->student->id))->ajaxupdatechecks([$itemid => (int)$state]);
                break;
            case 'service':
                update_item_state::execute($checklist->cmid, $itemid, $state);
                break;
        }
    }

    /**
     * A student can only tick, and untick, the items shown to them.
     *
     * @param string $route
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('tick_route_provider')]
    public function test_only_items_shown_are_written(string $route): void {
        $checklist = $this->create_checklist($this->course);
        $items = $this->create_items_of_each_kind($checklist);
        $this->setUser($this->student);

        foreach (['open' => true, 'own' => true, 'other' => false, 'hidden' => false, 'bymodule' => false] as $kind => $shown) {
            $this->send_tick($route, $checklist, $items[$kind], true);
            $this->assertSame($shown, $this->is_ticked($items[$kind], $this->student), "Tick the $kind item");
        }

        foreach (['open' => true, 'other' => false, 'hidden' => false] as $kind => $shown) {
            $this->tick($items[$kind], $this->student);
            $this->send_tick($route, $checklist, $items[$kind], false);
            $this->assertSame(!$shown, $this->is_ticked($items[$kind], $this->student), "Untick the $kind item");
        }
    }

    /**
     * A student does not tick the shared items of a list that only teachers mark, but still ticks their own.
     *
     * @param string $route
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('tick_route_provider')]
    public function test_shared_items_are_not_ticked_when_only_teachers_mark(string $route): void {
        global $DB;
        $checklist = $this->create_checklist($this->course, ['teacheredit' => CHECKLIST_MARKING_TEACHER]);
        $itemid = $this->create_item($checklist);
        $privateid = $this->create_item($checklist, ['userid' => $this->student->id, 'position' => 1]);
        $this->setUser($this->student);

        $this->send_tick($route, $checklist, $itemid, true);
        $this->assertFalse($this->is_ticked($itemid, $this->student));
        $this->send_tick($route, $checklist, $privateid, true);
        $this->assertTrue($this->is_ticked($privateid, $this->student));

        $DB->set_field('checklist', 'teacheredit', CHECKLIST_MARKING_BOTH, ['id' => $checklist->id]);
        $this->send_tick($route, $checklist, $itemid, true);
        $this->assertTrue($this->is_ticked($itemid, $this->student));
    }

    /**
     * A request that may change nothing is not logged as an update of the ticks.
     */
    public function test_refused_tick_is_not_logged(): void {
        $checklist = $this->create_checklist($this->course);
        $items = $this->create_items_of_each_kind($checklist);
        $this->setUser($this->student);
        $count = function (int $itemid) use ($checklist): int {
            $sink = $this->redirectEvents();
            $this->send_tick('ajax', $checklist, $itemid, true);
            $events = array_filter($sink->get_events(), function (\core\event\base $event): bool {
                return $event instanceof \mod_checklist\event\student_checks_updated;
            });
            $sink->close();
            return count($events);
        };

        $this->assertSame(0, $count($items['hidden']));
        $this->assertSame(1, $count($items['open']));
    }

    /**
     * Saving the whole form leaves alone what the form did not offer: a heading and an item that is not shown. The
     * student's own items are all offered, wherever they were added.
     */
    public function test_saving_the_form_keeps_ticks_it_did_not_render(): void {
        $checklist = $this->create_checklist($this->course);
        $first = $this->create_item($checklist, ['displaytext' => 'First']);
        $hidden = $this->create_item($checklist, ['displaytext' => 'Not shown', 'hidden' => CHECKLIST_HIDDEN_MANUAL]);
        $heading = $this->create_item($checklist, ['displaytext' => 'Third', 'itemoptional' => CHECKLIST_OPTIONAL_HEADING]);
        $own = ['userid' => $this->student->id];
        $underfirst = $this->create_item($checklist, $own + ['displaytext' => 'Private one', 'position' => 1]);
        $underhidden = $this->create_item($checklist, $own + ['displaytext' => 'Private two', 'position' => 2]);
        foreach ([$first, $hidden, $heading, $underfirst, $underhidden] as $itemid) {
            $this->tick($itemid, $this->student);
        }
        $this->setUser($this->student);
        $page = $this->open_page($checklist, 'view', $this->student->id);
        $this->assertStringContainsString('Private one', $page);
        $this->assertStringContainsString('Private two', $page);
        $this->assertStringNotContainsString('Not shown', $page);

        $this->open_page($checklist, 'view', $this->student->id, ['action' => 'updatechecks']);

        $this->assertFalse($this->is_ticked($first, $this->student));
        $this->assertFalse($this->is_ticked($underfirst, $this->student));
        $this->assertTrue($this->is_ticked($hidden, $this->student));
        $this->assertTrue($this->is_ticked($heading, $this->student));
        $this->assertFalse($this->is_ticked($underhidden, $this->student));
    }

    /**
     * The two buttons that move to the next student.
     *
     * @return array[]
     */
    public static function next_student_provider(): array {
        return ['Save and next' => ['savenext'], 'Next' => ['viewnext']];
    }

    /**
     * The next student's items are the ones of their own groupings.
     *
     * @param string $button
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('next_student_provider')]
    public function test_next_student_is_shown_with_their_own_groupings(string $button): void {
        $next = self::getDataGenerator()->create_and_enrol($this->course, 'student', ['firstname' => 'Zoe']);
        $nextgrouping = $this->create_grouping_for($this->course, [$next]);
        $checklist = $this->create_checklist($this->course, ['teacheredit' => CHECKLIST_MARKING_TEACHER]);
        $this->create_item($checklist, ['displaytext' => 'For Anna', 'groupingid' => $this->owngrouping]);
        $this->create_item($checklist, ['displaytext' => 'For Zoe', 'groupingid' => $nextgrouping]);
        $this->setUser($this->teacher);

        $page = $this->open_page($checklist, 'report', $this->student->id, ['action' => 'updatechecks', $button => 'Next']);

        $this->assertStringContainsString(fullname($next), $page);
        $this->assertStringContainsString('For Zoe', $page);
        $this->assertStringNotContainsString('For Anna', $page);
    }
}
