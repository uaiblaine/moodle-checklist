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
 * Tests for who is told that a checklist was completed
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/checklist_testing_trait.php');

/**
 * Tests for who is told that a checklist was completed
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('checklist_update_grades')]
final class completion_recipients_test extends \advanced_testcase {
    use checklist_testing_trait;

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $student;

    /** @var int */
    private $itemid;

    /** @var \stdClass */
    private $checklist;

    /**
     * Create a checklist in separate groups, completed by a student.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        unset_config('noemailever');
        $this->course = self::getDataGenerator()->create_course(['groupmode' => SEPARATEGROUPS, 'groupmodeforce' => 1]);
        $this->student = $this->enrol('student', 'student@example.com');
        $this->checklist = $this->create_checklist($this->course, ['emailoncomplete' => CHECKLIST_EMAIL_BOTH]);
        $this->tick($this->create_item($this->checklist), $this->student);
    }

    /**
     * Create a user in the course.
     *
     * @param string $role
     * @param string $email
     * @param int $status
     * @return \stdClass
     */
    private function enrol(string $role, string $email, int $status = ENROL_USER_ACTIVE): \stdClass {
        return self::getDataGenerator()->create_and_enrol($this->course, $role, ['email' => $email], 'manual', 0, 0, $status);
    }

    /**
     * Update the grade of the student and return who was mailed.
     *
     * @return string[]
     */
    private function get_recipients(): array {
        $sink = $this->redirectEmails();
        checklist_update_grades($this->checklist, $this->student->id);
        $recipients = array_column($sink->get_messages(), 'to');
        $sink->close();
        sort($recipients);
        return $recipients;
    }

    /**
     * Nobody shares a group with a student who is in none, so those who can access all groups are told.
     */
    public function test_student_in_no_group_reaches_those_who_access_all_groups(): void {
        $this->enrol('editingteacher', 'allgroups@example.com');
        $this->enrol('teacher', 'owngroup@example.com');

        $this->assertSame(['allgroups@example.com', 'student@example.com'], $this->get_recipients());
    }

    /**
     * A teacher whose enrolment is suspended keeps the role but is not told.
     */
    public function test_suspended_teacher_is_not_told(): void {
        $this->enrol('editingteacher', 'active@example.com');
        $suspended = $this->enrol('editingteacher', 'suspended@example.com', ENROL_USER_SUSPENDED);
        $context = \context_module::instance($this->checklist->cmid);
        $this->assertTrue(has_capability('mod/checklist:emailoncomplete', $context, $suspended));

        $this->assertSame(['active@example.com', 'student@example.com'], $this->get_recipients());
    }

    /**
     * A student whose enrolment is suspended is not told about their own checklist.
     */
    public function test_suspended_student_is_not_told(): void {
        global $DB;
        $this->enrol('editingteacher', 'active@example.com');
        $DB->set_field('user_enrolments', 'status', ENROL_USER_SUSPENDED, ['userid' => $this->student->id]);

        $this->assertSame(['active@example.com'], $this->get_recipients());
    }
}
