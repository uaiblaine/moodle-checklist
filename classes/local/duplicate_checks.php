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

namespace mod_checklist\local;

use stdClass;

/**
 * Merges the checks recorded more than once for the same item and user.
 *
 * Used by the upgrade that made the pair unique, and by the restore of backups made before it.
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class duplicate_checks {
    /**
     * Merge the checks of one item and user into the first one.
     *
     * The most recent tick is kept, and so is the most recent teacher mark, with its author and time. A mark of
     * 'undecided' only counts when there is no other.
     *
     * @param stdClass[] $checks records of checklist_check
     * @return stdClass the first record, changed
     */
    public static function merge(array $checks): stdClass {
        $kept = clone(array_shift($checks));
        foreach ($checks as $check) {
            $kept->usertimestamp = max((int)$kept->usertimestamp, (int)$check->usertimestamp);
            if (self::teachermark_rank($check) > self::teachermark_rank($kept)) {
                $kept->teachermark = $check->teachermark;
                $kept->teachertimestamp = $check->teachertimestamp;
                $kept->teacherid = $check->teacherid;
            }
        }
        return $kept;
    }

    /**
     * Get a value that orders teacher marks by their precedence.
     *
     * @param stdClass $check
     * @return int[]
     */
    private static function teachermark_rank(stdClass $check): array {
        return [(int)((int)$check->teachermark !== 0), (int)$check->teachertimestamp];
    }

    /**
     * Merge a batch of duplicates in the database.
     *
     * Interrupted at any point, it can be run again with the same result: the row that is kept is updated before the
     * others are deleted.
     *
     * @param int $fromitem the item to start from
     * @param int $limit the number of item and user pairs to merge
     * @return int|null the item to start the next batch from, null when there was nothing left to merge
     */
    public static function merge_batch(int $fromitem = 0, int $limit = 1000): ?int {
        global $DB;

        $sql = "SELECT MIN(id) AS id, item, userid
                  FROM {checklist_check}
                 WHERE item >= :fromitem
              GROUP BY item, userid
                HAVING COUNT(id) > 1
              ORDER BY item, userid";
        $pairs = $DB->get_records_sql($sql, ['fromitem' => $fromitem], 0, $limit);
        if (!$pairs) {
            return null;
        }
        foreach ($pairs as $pair) {
            $checks = $DB->get_records('checklist_check', ['item' => $pair->item, 'userid' => $pair->userid], 'id');
            $kept = self::merge($checks);
            $DB->update_record('checklist_check', $kept);
            unset($checks[$kept->id]);
            $DB->delete_records_list('checklist_check', 'id', array_keys($checks));
        }
        return (int)$pair->item;
    }
}
