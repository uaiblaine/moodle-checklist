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

namespace mod_checklist\output;

/**
 * Functions to support mobile app
 *
 * @package   mod_checklist
 * @copyright 2023 Davo Smith
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /**
     * Returns the checklist template and JS for the mobile app.
     *
     * @param  array $args Arguments from tool_mobile_get_content WS
     * @return array HTML, javascript and otherdata
     */
    public static function mobile_course_view($args) {
        global $OUTPUT, $CFG, $USER;
        require_once($CFG->dirroot . '/mod/checklist/locallib.php');

        $args = (object)$args;
        $versionname = $args->appversioncode >= 44000 ? 'latest' : 'ionic5';
        $cm = get_coursemodule_from_id('checklist', $args->cmid);

        require_login($args->courseid, false, $cm, true, true);
        $context = \context_module::instance($cm->id);
        if (!has_capability('mod/checklist:preview', $context)) {
            require_capability('mod/checklist:updateown', $context);
        }

        // As in view.php, a user without their own checklist gets a preview, with the items of all the groupings.
        $userid = has_capability('mod/checklist:updateown', $context) ? $USER->id : 0;
        $checklist = new \checklist_class($cm->id, $userid, null, $cm);
        $data = $checklist->get_items_for_template();

        return [
            'templates' => [
                [
                    'id' => 'main',
                    'html' => $OUTPUT->render_from_template("mod_checklist/mobile_view_checklist_$versionname", $data),
                ],
            ],
            'javascript' => file_get_contents($CFG->dirroot . '/mod/checklist/mobileapp/mobile.js'),
            'otherdata' => self::get_user_texts($data),
            'files' => [],
        ];
    }

    /**
     * Get everything on the page that was written by a user.
     * The app compiles the page as an Angular template, where a text could be read as an expression, so the templates do
     * not print any of these: they refer to them as CONTENT_OTHERDATA.intro and CONTENT_OTHERDATA.items[itemid].
     *
     * @param object $data from {@see \checklist_class::get_items_for_template()}
     * @return string[] JSON encoded, the app decodes each value
     */
    private static function get_user_texts($data) {
        $items = [];
        foreach ($data->items as $item) {
            $texts = [
                'text' => $item->text,
                'url' => $item->url ? $item->url->out(false) : '',
            ];
            if (!empty($item->comment)) {
                $texts['comment'] = [
                    'text' => $item->comment->text,
                    'commentbyname' => $item->comment->commentbyname ?? '',
                ];
            }
            if (!empty($item->studentcomment)) {
                $texts['studentcomment'] = [
                    'text' => $item->studentcomment->text,
                    'studentname' => $item->studentcomment->studentname,
                ];
            }
            $items[$item->itemid] = $texts;
        }
        return [
            'intro' => json_encode(['text' => $data->intro], JSON_INVALID_UTF8_SUBSTITUTE),
            'items' => json_encode((object)$items, JSON_INVALID_UTF8_SUBSTITUTE),
        ];
    }
}
