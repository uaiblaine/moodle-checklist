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
 * Fixtures and page submissions shared by the checklist tests
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

use mod_checklist\local\checklist_item;

/**
 * Creates checklists and submits the view, edit and report pages as a browser does.
 */
trait checklist_testing_trait {
    /**
     * Create a checklist.
     *
     * @param \stdClass $course
     * @param array $settings
     * @return \stdClass
     */
    protected function create_checklist(\stdClass $course, array $settings = []): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/mod/checklist/locallib.php');
        return self::getDataGenerator()->create_module('checklist', ['course' => $course->id] + $settings);
    }

    /**
     * Add an item to the end of the checklist.
     *
     * @param \stdClass $checklist
     * @param array $fields
     * @return int the id of the item
     */
    protected function create_item(\stdClass $checklist, array $fields = []): int {
        global $DB;
        $item = new checklist_item([], false);
        $item->checklist = $checklist->id;
        $item->userid = 0;
        $item->displaytext = 'Item';
        $item->position = $DB->count_records('checklist_item', ['checklist' => $checklist->id, 'userid' => 0]) + 1;
        foreach ($fields as $name => $value) {
            $item->$name = $value;
        }
        return (int)$item->insert();
    }

    /**
     * Create a grouping with one group, holding the given users.
     *
     * @param \stdClass $course
     * @param \stdClass[] $users
     * @return int the id of the grouping
     */
    protected function create_grouping_for(\stdClass $course, array $users): int {
        $generator = self::getDataGenerator();
        $grouping = $generator->create_grouping(['courseid' => $course->id]);
        $group = $generator->create_group(['courseid' => $course->id]);
        $generator->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $group->id]);
        foreach ($users as $user) {
            $generator->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);
        }
        return (int)$grouping->id;
    }

    /**
     * Open a page of the checklist as the current user.
     *
     * @param \stdClass $checklist
     * @param string $page view, edit or report
     * @param int $userid the user whose checklist is shown
     * @param array $post the submitted fields, without the sesskey
     * @return string the page, empty if the student's page sent the browser on after a change
     */
    protected function open_page(\stdClass $checklist, string $page, int $userid = 0, array $post = []): string {
        global $DB, $OUTPUT, $PAGE;

        [$course, $cm] = get_course_and_cm_from_cmid($checklist->cmid, 'checklist');
        $PAGE = new \moodle_page();
        $PAGE->set_url('/mod/checklist/' . $page . '.php', ['id' => $checklist->cmid]);
        $PAGE->set_cm($cm, $course);
        // The CLI renderer used by unit tests does not return a page footer.
        $OUTPUT = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        if ($post) {
            $_POST = $post + ['sesskey' => sesskey()];
        }
        try {
            $record = $DB->get_record('checklist', ['id' => $checklist->id], '*', MUST_EXIST);
            return (new \checklist_class($checklist->cmid, $userid, $record))->$page();
        } catch (\moodle_exception $e) {
            if ($page !== 'view' || $e->errorcode !== 'redirecterrordetected') {
                throw $e;
            }
            return '';
        } finally {
            $_POST = [];
        }
    }

    /**
     * Save the edit form of an item. The fields are the ones the form posts, with nothing chosen.
     *
     * @param \stdClass $checklist
     * @param int $itemid
     * @param array $fields
     */
    protected function save_item_form(\stdClass $checklist, int $itemid, array $fields = []): void {
        $this->open_page($checklist, 'edit', 0, $fields + [
            'itemid' => $itemid,
            'updateitem' => 'Update',
            'displaytext' => 'Item',
            'linkcourseid' => '',
            'linkurl' => '',
            'groupingid' => 0,
        ]);
    }

    /**
     * Is the item ticked by the user?
     *
     * @param int $itemid
     * @param \stdClass $user
     * @return bool
     */
    protected function is_ticked(int $itemid, \stdClass $user): bool {
        global $DB;
        return $DB->record_exists_select(
            'checklist_check',
            'item = ? AND userid = ? AND usertimestamp > 0',
            [$itemid, $user->id]
        );
    }

    /**
     * Has a teacher (or an automatic update) said "Yes" for the item?
     *
     * @param int $itemid
     * @param \stdClass $user
     * @return bool
     */
    protected function is_marked(int $itemid, \stdClass $user): bool {
        global $DB;
        return $DB->record_exists('checklist_check', [
            'item' => $itemid, 'userid' => $user->id, 'teachermark' => CHECKLIST_TEACHERMARK_YES,
        ]);
    }

    /**
     * Tick an item for a user, with no regard to what the user may do.
     *
     * @param int $itemid
     * @param \stdClass $user
     */
    protected function tick(int $itemid, \stdClass $user): void {
        checklist_item::fetch(['id' => $itemid])->set_checked_student($user->id, true);
    }

    /**
     * The final grade of the user in the checklist.
     *
     * @param \stdClass $checklist
     * @param \stdClass $user
     * @return float|null null if there is none
     */
    protected function get_grade(\stdClass $checklist, \stdClass $user): ?float {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        $grades = grade_get_grades($checklist->course, 'mod', 'checklist', $checklist->id, $user->id);
        $grade = $grades->items[0]->grades[$user->id]->grade;
        return $grade === null ? null : (float)$grade;
    }
}
