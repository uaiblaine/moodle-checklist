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
 * Tests for the page of the Moodle App
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist\output;

use mod_checklist\checklist_testing_trait;
use mod_checklist\local\checklist_comment_student;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../checklist_testing_trait.php');

/**
 * Tests for the page of the Moodle App
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_checklist\output\mobile::class)]
final class mobile_test extends \advanced_testcase {
    use checklist_testing_trait;

    /**
     * The two templates, by the version of the app.
     *
     * @return array[]
     */
    public static function app_version_provider(): array {
        return ['Older app' => [43000], 'Current app' => [44000]];
    }

    /**
     * The app compiles the page as an Angular template, so nothing a user wrote is in it.
     *
     * @param int $version
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('app_version_provider')]
    public function test_user_text_travels_as_data(int $version): void {
        global $DB;
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $expression = function (string $where): string {
            return '{{ ' . $where . '() }} @if (' . $where . ') { "R&D"';
        };
        $student = self::getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => $expression('student')]);
        $teacher = self::getDataGenerator()->create_and_enrol($course, 'teacher', ['firstname' => $expression('teacher')]);
        $checklist = $this->create_checklist($course, [
            'studentcomments' => 1, 'teachercomments' => 1, 'intro' => $expression('intro'), 'introformat' => FORMAT_PLAIN,
        ]);
        $itemid = $this->create_item($checklist, [
            'displaytext' => $expression('item'),
            'linkurl' => 'https://example.org/{{linkurl()}}',
            'colour' => '{{colour()}}',
        ]);
        $DB->insert_record('checklist_comment', [
            'itemid' => $itemid, 'userid' => $student->id, 'commentby' => $teacher->id, 'text' => $expression('teachercomment'),
        ]);
        $this->setUser($student);
        checklist_comment_student::update_or_create_student_comment($itemid, $expression('studentcomment'));

        $view = mobile::mobile_course_view([
            'cmid' => $checklist->cmid, 'courseid' => $course->id, 'appversioncode' => $version,
        ]);

        $html = $view['templates'][0]['html'];
        $this->assertStringContainsString("saveChanges({$checklist->cmid}, $itemid, ", $html);
        foreach (['item', 'student', 'teacher', 'intro', 'studentcomment', 'teachercomment', 'linkurl', 'colour'] as $where) {
            $this->assertStringNotContainsString($where . '()', $html, $where);
        }
        $this->assertStringNotContainsString('@if', $html);

        // The app parses each value as JSON.
        foreach (['intro', 'items'] as $name) {
            $this->assertStringContainsString('CONTENT_OTHERDATA.' . $name, $html);
        }
        $this->assertStringContainsString('intro()', json_decode($view['otherdata']['intro'])->text);
        $item = json_decode($view['otherdata']['items'])->{$itemid};
        $this->assertSame($expression('item'), $item->text);
        $this->assertSame('https://example.org/{{linkurl()}}', urldecode($item->url));
        $this->assertSame($expression('teachercomment'), $item->comment->text);
        $this->assertStringContainsString($expression('teacher'), $item->comment->commentbyname);
        $this->assertSame($expression('studentcomment'), $item->studentcomment->text);
        $this->assertStringContainsString($expression('student'), $item->studentcomment->studentname);
    }
}
