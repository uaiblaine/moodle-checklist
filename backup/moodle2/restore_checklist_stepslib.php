<?php
// This file is part of the Checklist plugin for Moodle - http://moodle.org/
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
 * Restore from backup steps.
 * @copyright Davo Smith <moodle@davosmith.co.uk>
 * @package mod_checklist
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Class restore_checklist_activity_structure_step
 */
class restore_checklist_activity_structure_step extends restore_activity_structure_step {
    /** @var stdClass[] The checks restored for the current item, by user id. */
    protected $itemchecks = [];

    /** @var bool[] Whether the user who restores may link items to a course, by course id. */
    protected $linkable = [];

    /**
     * List of elements that can be restored
     * @return array
     * @throws base_step_exception
     */
    protected function define_structure() {

        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('checklist', '/activity/checklist');
        $paths[] = new restore_path_element('checklist_item', '/activity/checklist/items/item');
        if ($userinfo) {
            $paths[] = new restore_path_element('checklist_check', '/activity/checklist/items/item/checks/check');
            $paths[] = new restore_path_element('checklist_comment', '/activity/checklist/items/item/comments/comment');
            $paths[] = new restore_path_element(
                'checklist_comment_student',
                '/activity/checklist/items/item/studentcomments/studentcomment'
            );
            $paths[] = new restore_path_element(
                'checklist_comp_notification',
                '/activity/checklist/compnotifications/compnotification'
            );
        }

        // Return the paths wrapped into standard activity structure.
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore a checklist record.
     * @param array|object $data
     * @throws base_step_exception
     * @throws dml_exception
     * @throws restore_step_exception
     */
    protected function process_checklist($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->course = $this->get_courseid();

        $data->timecreated = $this->apply_date_offset($data->timecreated);
        $data->timemodified = $this->apply_date_offset($data->timemodified);

        $newid = $DB->insert_record('checklist', $data);
        $this->set_mapping('checklist', $oldid, $newid);
        $this->apply_activity_instance($newid);
    }

    /**
     * Restore an item record.
     * @param array|object $data
     * @return int|null SKIP_ALL_CHILDREN when the item is not restored
     * @throws dml_exception
     * @throws restore_step_exception
     */
    protected function process_checklist_item($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;

        $this->itemchecks = [];

        $data->checklist = $this->get_new_parentid('checklist');
        if ($data->userid > 0) {
            // A private item is user data. With no owner it would be shown to everybody, so it is left out.
            $data->userid = $this->get_setting_value('userinfo') ? $this->get_mappingid('user', $data->userid) : false;
            if (!$data->userid) {
                return self::SKIP_ALL_CHILDREN;
            }
        }
        $data->groupingid = empty($data->groupingid) ? 0 : ($this->get_mappingid('grouping', $data->groupingid) ?: 0);
        // Update to new data structure, where 'hidden' status is stored in separate field.
        if ($data->itemoptional == 3) {
            $data->itemoptional = 0;
            $data->hidden = 1;
        } else if ($data->itemoptional == 4) {
            $data->itemoptional = 2;
            $data->hidden = 1;
        }

        // Apply offset to the deadline.
        $data->duetime = $this->apply_date_offset($data->duetime);

        if (!$this->task->is_samesite()) {
            $data->linkcourseid = null; // Course links do not work when restoring to a different site.
        } else if (!empty($data->linkcourseid) && !$this->can_link_course((int)$data->linkcourseid)) {
            $data->linkcourseid = null; // The course is gone, or is not one that this user may link to.
        }

        // Sort out the rest of moduleids in the 'after_restore' function - after all the other activities have been restored.

        $newid = $DB->insert_record('checklist_item', $data);
        $this->set_mapping('checklist_item', $oldid, $newid);
        return null;
    }

    /**
     * May the restored items be linked to the given course?
     *
     * The report of the checklist shows who completed the course, so the link follows the rule of the form. A course
     * that a checklist of this one is already linked to tells nothing new, which keeps the links of a duplicate.
     *
     * @param int $courseid
     * @return bool
     */
    protected function can_link_course(int $courseid): bool {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/checklist/locallib.php');

        if (!isset($this->linkable[$courseid])) {
            $sql = 'SELECT 1
                      FROM {checklist_item} i
                      JOIN {checklist} c ON c.id = i.checklist
                     WHERE c.course = :course AND i.linkcourseid = :linkcourseid';
            $params = ['course' => $this->get_courseid(), 'linkcourseid' => $courseid];
            $this->linkable[$courseid] = $DB->record_exists('course', ['id' => $courseid])
                && (array_key_exists($courseid, checklist_class::get_linkable_courses()) || $DB->record_exists_sql($sql, $params));
        }
        return $this->linkable[$courseid];
    }

    /**
     * Restore a checkmark record.
     * @param array|object $data
     * @throws dml_exception
     * @throws restore_step_exception
     */
    protected function process_checklist_check($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;

        $data->item = $this->get_new_parentid('checklist_item');
        if ($data->usertimestamp > 0) {
            $data->usertimestamp = $this->apply_date_offset($data->usertimestamp);
        }
        if ($data->teachertimestamp > 0) {
            $data->teachertimestamp = $this->apply_date_offset($data->teachertimestamp);
        }
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        if ($data->teacherid) {
            $data->teacherid = $this->get_mappingid('user', $data->teacherid) ?: null;
        }

        if (isset($this->itemchecks[$data->userid])) {
            // Backups made before the unique index can hold the same check twice.
            $data = \mod_checklist\local\duplicate_checks::merge([$this->itemchecks[$data->userid], $data]);
            $DB->update_record('checklist_check', $data);
            $newid = $data->id;
        } else {
            $newid = $DB->insert_record('checklist_check', $data);
            $data->id = $newid;
        }
        $this->itemchecks[$data->userid] = $data;
        $this->set_mapping('checklist_check', $oldid, $newid);
    }

    /**
     * Restore a comment record.
     * @param array|object $data
     * @throws dml_exception
     * @throws restore_step_exception
     */
    protected function process_checklist_comment($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;

        $data->itemid = $this->get_new_parentid('checklist_item');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        if ($data->commentby > 0) {
            $data->commentby = $this->get_mappingid('user', $data->commentby) ?: 0;
        }

        $newid = $DB->insert_record('checklist_comment', $data);
        $this->set_mapping('checklist_comment', $oldid, $newid);
    }

    /**
     * Restore a student comment record.
     * @param array|object $data
     * @throws dml_exception
     * @throws restore_step_exception
     */
    protected function process_checklist_comment_student($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;

        $data->itemid = $this->get_new_parentid('checklist_item');
        $data->usermodified = $this->get_mappingid('user', $data->usermodified);
        if (!$data->usermodified) {
            return;
        }

        $newid = $DB->insert_record('checklist_comment_student', $data);
        $this->set_mapping('checklist_comment_student', $oldid, $newid);
    }

    /**
     * Restore the record of a completed checklist, so that its completion is not announced again.
     * @param array|object $data
     * @throws dml_exception
     * @throws restore_step_exception
     */
    protected function process_checklist_comp_notification($data) {
        global $DB;

        $data = (object)$data;

        $data->checklistid = $this->get_new_parentid('checklist');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        // The time of the last email takes no date offset: moved into the future, it would hold back the next one.

        $DB->insert_record('checklist_comp_notification', $data);
    }

    /**
     * Extra actions to take once restore is complete.
     */
    protected function after_execute() {
        // Add checklist related files, no need to match by itemname (just internally handled context).
        $this->add_related_files('mod_checklist', 'intro', null);
    }
}
