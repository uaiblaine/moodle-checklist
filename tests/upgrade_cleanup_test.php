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
 * Test the clean-up made by the database upgrade
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

use mod_checklist\local\duplicate_checks;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;

/**
 * Class upgrade_cleanup_test
 * @package mod_checklist
 */
#[CoversClass(duplicate_checks::class)]
#[CoversFunction('xmldb_checklist_upgrade')]
final class upgrade_cleanup_test extends \advanced_testcase {
    /**
     * Load the functions covered.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/mod/checklist/lib.php');
        require_once($CFG->dirroot . '/mod/checklist/db/upgrade.php');
        parent::setUpBeforeClass();
    }

    /**
     * Go back to the indexes of upstream's 2026092500, which let a check be recorded twice.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        // The changes to the schema are undone by tearDown() on both database families, not by a rollback on one of them.
        $this->preventResetByRollback();
        $this->resetAfterTest();
        $dbman = $DB->get_manager();
        $dbman->drop_index(new \xmldb_table('checklist_check'), $this->unique_index());
        $dbman->add_index(new \xmldb_table('checklist_check'), $this->old_index());
    }

    /**
     * Restore the current indexes, whatever the test did.
     */
    protected function tearDown(): void {
        global $DB;
        $DB->delete_records('checklist_check');
        $dbman = $DB->get_manager();
        $table = new \xmldb_table('checklist_check');
        if ($dbman->index_exists($table, $this->old_index())) {
            $dbman->drop_index($table, $this->old_index());
        }
        if (!$dbman->index_exists($table, $this->unique_index())) {
            $dbman->add_index($table, $this->unique_index());
        }
        foreach ($this->privacy_indexes() as $tablename => $index) {
            if (!$dbman->index_exists(new \xmldb_table($tablename), $index)) {
                $dbman->add_index(new \xmldb_table($tablename), $index);
            }
        }
        parent::tearDown();
    }

    /**
     * The unique index of install.xml.
     *
     * @return \xmldb_index
     */
    private function unique_index(): \xmldb_index {
        return new \xmldb_index('item_userid', XMLDB_INDEX_UNIQUE, ['item', 'userid']);
    }

    /**
     * The index it replaced.
     *
     * @return \xmldb_index
     */
    private function old_index(): \xmldb_index {
        return new \xmldb_index('item', XMLDB_INDEX_NOTUNIQUE, ['item']);
    }

    /**
     * The indexes added for the privacy queries.
     *
     * @return \xmldb_index[] table name => index
     */
    private function privacy_indexes(): array {
        return [
            'checklist_comment' => new \xmldb_index('userid', XMLDB_INDEX_NOTUNIQUE, ['userid']),
            'checklist_comment_student' => new \xmldb_index('usermodified', XMLDB_INDEX_NOTUNIQUE, ['usermodified']),
        ];
    }

    /**
     * Insert a check.
     *
     * @param int $item
     * @param int $userid
     * @param int $usertimestamp
     * @param int $teachermark
     * @param int $teachertimestamp
     * @param int|null $teacherid
     * @return int
     */
    private function create_check(
        int $item,
        int $userid,
        int $usertimestamp,
        int $teachermark = CHECKLIST_TEACHERMARK_UNDECIDED,
        int $teachertimestamp = 0,
        ?int $teacherid = null
    ): int {
        global $DB;
        return $DB->insert_record('checklist_check', (object)[
            'item' => $item, 'userid' => $userid, 'usertimestamp' => $usertimestamp, 'teachermark' => $teachermark,
            'teachertimestamp' => $teachertimestamp, 'teacherid' => $teacherid,
        ]);
    }

    /**
     * Get all the checks.
     *
     * @return array[] 'item-userid' => [id, usertimestamp, teachermark, teachertimestamp, teacherid]
     */
    private function get_checks(): array {
        global $DB;
        $ret = [];
        foreach ($DB->get_records('checklist_check', null, 'id') as $check) {
            $key = "$check->item-$check->userid";
            $this->assertArrayNotHasKey($key, $ret);
            $ret[$key] = [
                (int)$check->id, (int)$check->usertimestamp, (int)$check->teachermark, (int)$check->teachertimestamp,
                $check->teacherid === null ? null : (int)$check->teacherid,
            ];
        }
        return $ret;
    }

    /**
     * Insert one group of rows per rule.
     *
     * @return array[] what {@see get_checks()} must return after the clean-up
     */
    private function create_duplicates(): array {
        $yes = CHECKLIST_TEACHERMARK_YES;
        $no = CHECKLIST_TEACHERMARK_NO;
        $expected = [];
        // A tick in the later row and a mark in the earlier one.
        $id = $this->create_check(1, 10, 0, $yes, 500, 7);
        $this->create_check(1, 10, 300);
        $expected['1-10'] = [$id, 300, $yes, 500, 7];
        // The reverse, in three rows, the mark older than an 'undecided' of another teacher.
        $id = $this->create_check(1, 11, 300);
        $this->create_check(1, 11, 200, $no, 400, 7);
        $this->create_check(1, 11, 0, CHECKLIST_TEACHERMARK_UNDECIDED, 900, 8);
        $expected['1-11'] = [$id, 300, $no, 400, 7];
        // Two marks: the last one given.
        $id = $this->create_check(2, 10, 0, $yes, 500, 7);
        $this->create_check(2, 10, 0, $no, 600, 8);
        $expected['2-10'] = [$id, 0, $no, 600, 8];
        $id = $this->create_check(2, 11, 0, $yes, 600, 8);
        $this->create_check(2, 11, 0, $no, 500, 7);
        $expected['2-11'] = [$id, 0, $yes, 600, 8];
        // Never ticked nor marked.
        $id = $this->create_check(3, 10, 0);
        $this->create_check(3, 10, 0);
        $expected['3-10'] = [$id, 0, 0, 0, null];
        // Recorded once.
        $id = $this->create_check(3, 11, 100, $yes, 200, 7);
        $expected['3-11'] = [$id, 100, $yes, 200, 7];
        return $expected;
    }

    /**
     * One row per pair is kept with the tick and the mark, in batches, and a second run changes nothing.
     */
    public function test_duplicates_are_merged_in_batches(): void {
        global $DB;
        $expected = $this->create_duplicates();

        $batches = 0;
        $fromitem = 0;
        while (($fromitem = duplicate_checks::merge_batch($fromitem, 3)) !== null) {
            $batches++;
            $this->assertLessThan(10, $batches);
        }

        $this->assertSame(2, $batches);
        $this->assertEquals($expected, $this->get_checks());
        $this->assertNull(duplicate_checks::merge_batch());
        $this->assertEquals($expected, $this->get_checks());
        // The index can be added now, which it could not before.
        $DB->get_manager()->add_index(new \xmldb_table('checklist_check'), $this->unique_index());
    }

    /**
     * The upgrade from upstream's version cleans the data and leaves the schema of install.xml.
     */
    public function test_upgrade_from_upstream(): void {
        global $DB;
        $dbman = $DB->get_manager();
        foreach ($this->privacy_indexes() as $table => $index) {
            $dbman->drop_index(new \xmldb_table($table), $index);
        }
        $expected = $this->create_duplicates();
        $itemid = $DB->insert_record('checklist_item', ['checklist' => 1, 'displaytext' => 'Item']);
        $events = $this->create_events();
        foreach ([$itemid, $itemid + 1000] as $id) {
            $DB->insert_record('checklist_comment', ['itemid' => $id, 'userid' => 10, 'text' => 'Teacher']);
            $DB->insert_record('checklist_comment_student', [
                'itemid' => $id, 'usermodified' => 10, 'text' => 'Student', 'timecreated' => 1, 'timemodified' => 1,
            ]);
        }

        // The second round is an upgrade interrupted before its first savepoint and started again.
        foreach ([1, 2] as $round) {
            set_config('version', 2026092500, 'mod_checklist');
            ob_start();
            $this->assertTrue(xmldb_checklist_upgrade(2026092500));
            ob_end_clean();

            $this->assertEquals($expected, $this->get_checks());
            $this->assertEquals([$itemid], $DB->get_fieldset('checklist_comment', 'itemid', []));
            $this->assertEquals([$itemid], $DB->get_fieldset('checklist_comment_student', 'itemid', []));
            $this->assertEqualsCanonicalizing(
                [$events['shown'], $events['other module']],
                $DB->get_fieldset_select('event', 'id', 'id >= ?', [min($events)])
            );
            $this->assertEquals([$events['shown']], $DB->get_fieldset_select('checklist_item', 'eventid', 'eventid > 0'));
            $this->assertSame([], $dbman->check_database_schema(
                $this->installed_schema(),
                ['extratables' => false]
            ));
            // The schema check above does not compare uniqueness.
            $unique = array_filter($DB->get_indexes('checklist_check'), fn(array $index): bool => $index['unique']);
            $this->assertEqualsCanonicalizing(['item', 'userid'], reset($unique)['columns'] ?? []);
        }
    }

    /**
     * Create the event of an item that everybody sees, of two that not everybody sees, and one of another module.
     *
     * @return int[] event ids
     */
    private function create_events(): array {
        global $DB;
        $ids = [];
        $items = ['shown' => [], 'hidden' => ['hidden' => 1], 'limited' => ['groupingid' => 5], 'other module' => []];
        foreach ($items as $key => $item) {
            $ids[$key] = $DB->insert_record('event', [
                'name' => $key, 'description' => '', 'modulename' => $key === 'other module' ? 'assign' : 'checklist',
                'eventtype' => 'due', 'timestart' => 1, 'timemodified' => 1,
            ]);
            if ($key !== 'other module') {
                $DB->insert_record('checklist_item', $item + ['checklist' => 1, 'displaytext' => $key, 'eventid' => $ids[$key]]);
            }
        }
        return $ids;
    }

    /**
     * Get the schema that install.xml describes.
     *
     * @return \xmldb_structure
     */
    private function installed_schema(): \xmldb_structure {
        $file = new \xmldb_file(__DIR__ . '/../db/install.xml');
        $this->assertTrue($file->loadXMLStructure());
        return $file->getStructure();
    }

    /**
     * An item that points at the event of another module, whose id its own event once had, does not take it away.
     */
    public function test_upgrade_keeps_the_event_of_another_module(): void {
        global $DB;
        $events = $this->create_events();
        $DB->insert_record('checklist_item', [
            'checklist' => 1, 'displaytext' => 'Stale', 'hidden' => 1, 'eventid' => $events['other module'],
        ]);
        set_config('version', 2026122502, 'mod_checklist');

        ob_start();
        $this->assertTrue(xmldb_checklist_upgrade(2026122502));
        ob_end_clean();

        $this->assertFalse($DB->record_exists('event', ['id' => $events['hidden']]));
        $this->assertTrue($DB->record_exists('event', ['id' => $events['other module']]));
    }
}
