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
 * Tests for the pages of the report, and for what its scripts send
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/checklist_testing_trait.php');

/**
 * Tests for the pages of the report, and for what its scripts send
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\checklist_class::class)]
final class report_paging_test extends \advanced_testcase {
    use checklist_testing_trait;

    /**
     * The page and its size are bounded, whatever the address says.
     */
    public function test_page_size_is_bounded(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $checklist = $this->create_checklist($course);
        $this->create_item($checklist);
        foreach (['Anna', 'Berta', 'Carla'] as $firstname) {
            self::getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => $firstname]);
        }
        $this->setUser(self::getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        $listed = function (array $request) use ($checklist): array {
            $_GET = $request;
            try {
                preg_match_all('/Anna|Berta|Carla/', $this->open_page($checklist, 'report'), $names);
            } finally {
                $_GET = [];
            }
            return $names[0];
        };
        $everybody = ['Anna', 'Berta', 'Carla'];

        $this->assertSame(['Anna', 'Berta'], $listed(['perpage' => 2]));
        $this->assertSame(['Carla'], $listed(['perpage' => 2, 'page' => 1]));
        $this->assertSame($everybody, $listed(['perpage' => 0]));
        $this->assertSame($everybody, $listed(['perpage' => -5]));
        $this->assertSame($everybody, $listed(['page' => -1]));
        $this->assertSame(['Anna', 'Berta'], $listed(['perpage' => 2, 'page' => -1]));
        // The page after the last one.
        $this->assertSame($everybody, $listed(['perpage' => 3, 'page' => 1]));

        $_GET = ['perpage' => CHECKLIST_MAX_PERPAGE * 10];
        for ($i = 0; $i < CHECKLIST_MAX_PERPAGE; $i++) {
            self::getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => 'Dora']);
        }
        $page = $this->open_page($checklist, 'report');
        $_GET = [];
        $this->assertSame(CHECKLIST_MAX_PERPAGE, substr_count($page, 'studentid='));
    }

    /**
     * The session key of the tick requests is in their body, which no log or history keeps.
     */
    public function test_tick_requests_keep_the_session_key_out_of_the_address(): void {
        global $CFG;
        $source = file_get_contents($CFG->dirroot . '/mod/checklist/amd/src/update_checklist.js');

        $this->assertMatchesRegularExpression('~updatechecks\.php[\'"];~', $source);
        $this->assertStringNotContainsString('updatechecks.php?', $source);
    }
}
