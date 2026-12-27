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
 * Privacy provider tests: every person a table names is found, exported and erased
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_checklist\local\checklist_comment;
use mod_checklist\local\checklist_item;
use mod_checklist\privacy\provider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Class privacy_people_test
 * @package mod_checklist
 */
#[CoversClass(provider::class)]
final class privacy_people_test extends \core_privacy\tests\provider_testcase {
    /** @var string[] Tables holding user data, with the column that links each to an item or a checklist. */
    private const TABLES = [
        'checklist_item' => 'checklist',
        'checklist_check' => 'item',
        'checklist_comment' => 'itemid',
        'checklist_comment_student' => 'itemid',
        'checklist_comp_notification' => 'checklistid',
    ];

    /**
     * Create a checklist with one shared item.
     *
     * @return array [checklist record, module context, item id]
     */
    private function create_checklist(): array {
        $course = self::getDataGenerator()->create_course();
        $checklist = self::getDataGenerator()->create_module('checklist', ['course' => $course->id]);
        return [$checklist, \context_module::instance($checklist->cmid), $this->create_item($checklist->id, 'Shared item')];
    }

    /**
     * Create an item.
     *
     * @param int $checklistid
     * @param string $text
     * @param int $userid 0 for an item shown to everybody
     * @return int
     */
    private function create_item(int $checklistid, string $text, int $userid = 0): int {
        $item = new checklist_item([], false);
        $item->checklist = $checklistid;
        $item->userid = $userid;
        $item->displaytext = $text;
        $item->position = 1;
        return (int)$item->insert();
    }

    /**
     * Insert a row that names the person in one column only.
     *
     * @param string $table
     * @param string $column
     * @param int $personid
     * @param \stdClass $checklist
     * @param int $itemid the shared item
     * @return int id of the row
     */
    private function create_row(string $table, string $column, int $personid, \stdClass $checklist, int $itemid): int {
        global $DB;

        if ($table === 'checklist_item') {
            return $this->create_item($checklist->id, 'Private item', $personid);
        }
        $row = [self::TABLES[$table] => $table === 'checklist_comp_notification' ? $checklist->id : $itemid];
        $row += [
            'checklist_check' => ['teachermark' => CHECKLIST_TEACHERMARK_YES, 'teachertimestamp' => 1700000000],
            'checklist_comment' => ['text' => 'Teacher comment'],
            'checklist_comment_student' => ['text' => 'Student comment', 'timecreated' => 1, 'timemodified' => 1],
            'checklist_comp_notification' => ['iscomplete' => 1, 'timenotified' => 1700000000],
        ][$table];
        if ($column === 'teacherid' || $column === 'commentby') {
            $row['userid'] = self::getDataGenerator()->create_user()->id;
        }
        $row[$column] = $personid;
        return (int)$DB->insert_record($table, $row);
    }

    /**
     * Every column that names a person.
     *
     * @return array[]
     */
    public static function person_column_provider(): array {
        return [
            'checklist_item.userid' => ['checklist_item', 'userid'],
            'checklist_check.userid' => ['checklist_check', 'userid'],
            'checklist_check.teacherid' => ['checklist_check', 'teacherid'],
            'checklist_comment.userid' => ['checklist_comment', 'userid'],
            'checklist_comment.commentby' => ['checklist_comment', 'commentby'],
            'checklist_comment_student.usermodified' => ['checklist_comment_student', 'usermodified'],
            'checklist_comp_notification.userid' => ['checklist_comp_notification', 'userid'],
        ];
    }

    /**
     * Get the ids of the contexts the provider finds for a user.
     *
     * @param int $userid
     * @return int[]
     */
    private function find_contexts(int $userid): array {
        return array_map('intval', provider::get_contexts_for_userid($userid)->get_contextids());
    }

    /**
     * Get the ids of the users the provider finds in a context.
     *
     * @param \context $context
     * @return int[]
     */
    private function find_users(\context $context): array {
        $userlist = new userlist($context, 'mod_checklist');
        provider::get_users_in_context($userlist);
        return array_map('intval', $userlist->get_userids());
    }

    /**
     * Erase a person through one of the two paths that erase named people.
     *
     * @param string $path 'user' or 'users'
     * @param \stdClass $person
     * @param \context $context
     */
    private function erase(string $path, \stdClass $person, \context $context): void {
        if ($path === 'user') {
            provider::delete_data_for_user(new approved_contextlist($person, 'mod_checklist', [$context->id]));
        } else {
            provider::delete_data_for_users(new approved_userlist($context, 'mod_checklist', [$person->id]));
        }
    }

    /**
     * Get the data exported for a user in a context.
     *
     * @param int $userid
     * @param \context $context
     * @return \stdClass|array an empty array when nothing was exported
     */
    private function export(int $userid, \context $context): \stdClass|array {
        writer::reset();
        $this->export_context_data_for_user($userid, $context, 'mod_checklist');
        return writer::with_context($context)->get_data([]);
    }

    /**
     * The provider implements everything core asks of a component that stores user data.
     */
    public function test_the_component_is_compliant(): void {
        $this->assertTrue((new \core_privacy\manager())->component_is_compliant('mod_checklist'));
    }

    /**
     * The columns of install.xml that name a person are the ones tested here, each declared with an existing string.
     */
    public function test_every_person_column_is_declared(): void {
        $columns = [];
        $xml = simplexml_load_file(__DIR__ . '/../db/install.xml');
        foreach ($xml->TABLES->TABLE as $table) {
            foreach ($table->FIELDS->FIELD as $field) {
                if (preg_match('/^(\w*userid|usermodified|teacherid|\w+by)$/', (string)$field['NAME'])) {
                    $columns[] = $table['NAME'] . '.' . $field['NAME'];
                }
            }
        }
        $this->assertEqualsCanonicalizing(array_keys(self::person_column_provider()), $columns);

        $declared = [];
        foreach (provider::get_metadata(new collection('mod_checklist'))->get_collection() as $table) {
            foreach ($table->get_privacy_fields() as $name => $stringid) {
                $this->assertTrue(get_string_manager()->string_exists($stringid, 'mod_checklist'), $stringid);
                $declared[] = $table->get_name() . '.' . $name;
            }
        }
        $this->assertSame([], array_values(array_diff($columns, $declared)));
    }

    /**
     * A person named in a single column is found from both sides, and only where they are named.
     *
     * @param string $table
     * @param string $column
     */
    #[DataProvider('person_column_provider')]
    public function test_finders_find_the_person(string $table, string $column): void {
        $this->resetAfterTest();
        $person = self::getDataGenerator()->create_user();
        [$checklist, $context, $itemid] = $this->create_checklist();
        [, $othercontext] = $this->create_checklist();
        $this->assertSame([], $this->find_contexts($person->id));
        $this->assertNotContains((int)$person->id, $this->find_users($context));

        $this->create_row($table, $column, $person->id, $checklist, $itemid);

        $this->assertSame([(int)$context->id], $this->find_contexts($person->id));
        $this->assertContains((int)$person->id, $this->find_users($context));
        $this->assertSame([], $this->find_users($othercontext));
    }

    /**
     * Each column with each path that erases named people.
     *
     * @return array[]
     */
    public static function erase_provider(): array {
        $cases = [];
        foreach (self::person_column_provider() as $name => $args) {
            $cases["$name, one user"] = [...$args, 'user'];
            $cases["$name, several users"] = [...$args, 'users'];
        }
        return $cases;
    }

    /**
     * An erased person is no longer named, while another person and another checklist are left alone.
     *
     * @param string $table
     * @param string $column
     * @param string $path
     */
    #[DataProvider('erase_provider')]
    public function test_erasure_removes_the_person(string $table, string $column, string $path): void {
        global $DB;
        $this->resetAfterTest();
        $person = self::getDataGenerator()->create_user();
        $bystander = self::getDataGenerator()->create_user();
        [$checklist, $context, $itemid] = $this->create_checklist();
        [$otherchecklist, $othercontext, $otheritemid] = $this->create_checklist();
        $rowid = $this->create_row($table, $column, $person->id, $checklist, $itemid);
        $this->create_row($table, $column, $bystander->id, $checklist, $itemid);
        $this->create_row($table, $column, $person->id, $otherchecklist, $otheritemid);

        $this->erase($path, $person, $context);

        $this->assertSame([(int)$othercontext->id], $this->find_contexts($person->id));
        $this->assertNotContains((int)$person->id, $this->find_users($context));
        $this->assertContains((int)$bystander->id, $this->find_users($context));
        // What a teacher did belongs to the student: only its author goes.
        $keptrow = in_array($column, ['teacherid', 'commentby'], true);
        $this->assertSame($keptrow, $DB->record_exists($table, ['id' => $rowid]));
        $this->assertTrue($DB->record_exists('checklist_item', ['id' => $itemid]));
    }

    /**
     * Erasing everybody empties every table for that checklist and keeps the shared items.
     */
    public function test_erasure_of_everybody(): void {
        global $DB;
        $this->resetAfterTest();
        [$checklist, $context, $itemid] = $this->create_checklist();
        [$otherchecklist, $othercontext, $otheritemid] = $this->create_checklist();
        foreach (self::person_column_provider() as [$table, $column]) {
            $this->create_row($table, $column, self::getDataGenerator()->create_user()->id, $checklist, $itemid);
            $this->create_row($table, $column, self::getDataGenerator()->create_user()->id, $otherchecklist, $otheritemid);
        }
        $expected = $this->find_users($othercontext);

        provider::delete_data_for_all_users_in_context($context);

        $this->assertSame([], $this->find_users($context));
        $this->assertEquals([$itemid], $DB->get_fieldset('checklist_item', 'id', ['checklist' => $checklist->id]));
        foreach (['checklist_check', 'checklist_comment', 'checklist_comment_student'] as $table) {
            $this->assertSame(0, $DB->count_records($table, [self::TABLES[$table] => $itemid]), $table);
        }
        $this->assertCount(9, $expected);
        $this->assertEqualsCanonicalizing($expected, $this->find_users($othercontext));
    }

    /**
     * The three delete paths.
     *
     * @return array[]
     */
    public static function delete_path_provider(): array {
        return ['one user' => ['user'], 'several users' => ['users'], 'everybody' => ['all']];
    }

    /**
     * A checklist whose items were all deleted can still hold a completion state, which every path removes.
     *
     * @param string $path
     */
    #[DataProvider('delete_path_provider')]
    public function test_erasure_in_a_checklist_with_no_items(string $path): void {
        global $DB;
        $this->resetAfterTest();
        $person = self::getDataGenerator()->create_user();
        [$checklist, $context, $itemid] = $this->create_checklist();
        $DB->delete_records('checklist_item', ['id' => $itemid]);
        $this->create_row('checklist_comp_notification', 'userid', $person->id, $checklist, 0);
        $this->assertSame([(int)$person->id], $this->find_users($context));

        if ($path === 'all') {
            provider::delete_data_for_all_users_in_context($context);
        } else {
            $this->erase($path, $person, $context);
        }

        $this->assertFalse($DB->record_exists('checklist_comp_notification', ['checklistid' => $checklist->id]));
    }

    /**
     * A teacher's erasure keeps the student's mark and comment, which are then shown with no author.
     *
     * @param string $path
     */
    #[TestWith(['user'])]
    #[TestWith(['users'])]
    public function test_erased_teacher_leaves_an_anonymous_mark(string $path): void {
        global $CFG, $DB, $OUTPUT, $PAGE;
        require_once($CFG->dirroot . '/mod/checklist/locallib.php');

        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $checklist = self::getDataGenerator()->create_module('checklist', [
            'course' => $course->id, 'teacheredit' => CHECKLIST_MARKING_TEACHER, 'teachercomments' => 1,
        ]);
        $context = \context_module::instance($checklist->cmid);
        $itemid = $this->create_item($checklist->id, 'Shared item');
        $student = self::getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = self::getDataGenerator()->create_and_enrol($course, 'editingteacher', ['lastname' => 'Zorblax']);
        $checkid = $DB->insert_record('checklist_check', [
            'item' => $itemid, 'userid' => $student->id, 'teachermark' => CHECKLIST_TEACHERMARK_YES,
            'teachertimestamp' => 1700000000, 'teacherid' => $teacher->id,
        ]);
        $commentid = $DB->insert_record('checklist_comment', [
            'itemid' => $itemid, 'userid' => $student->id, 'commentby' => $teacher->id, 'text' => 'Well done indeed',
        ]);
        $this->setUser($student);
        $PAGE->set_url('/mod/checklist/view.php', ['id' => $checklist->cmid]);
        $OUTPUT = $PAGE->get_renderer('core', null, RENDERER_TARGET_GENERAL);
        $render = fn(): string => (new \checklist_class($checklist->cmid, $student->id))->view(true);
        $this->assertStringContainsString('Zorblax', $render());

        $this->erase($path, $teacher, $context);

        $check = $DB->get_record('checklist_check', ['id' => $checkid], '*', MUST_EXIST);
        $this->assertNull($check->teacherid);
        $this->assertEquals(CHECKLIST_TEACHERMARK_YES, $check->teachermark);
        $this->assertEquals(1700000000, $check->teachertimestamp);
        $comment = $DB->get_record('checklist_comment', ['id' => $commentid], '*', MUST_EXIST);
        $this->assertEquals(0, $comment->commentby);
        $this->assertSame('Well done indeed', $comment->text);
        $html = $render();
        $this->assertStringContainsString('Well done indeed', $html);
        $this->assertStringNotContainsString('Zorblax', $html);
    }

    /**
     * A student gets all that is theirs, including a comment on an item only somebody else ticked, and nothing of others.
     */
    public function test_export_of_a_student(): void {
        global $DB;
        $this->resetAfterTest();
        [$checklist, $context, $itemid] = $this->create_checklist();
        $student = self::getDataGenerator()->create_user();
        $other = self::getDataGenerator()->create_user();
        $teacher = self::getDataGenerator()->create_user();
        $DB->insert_records('checklist_check', [
            ['item' => $itemid, 'userid' => $other->id, 'usertimestamp' => 1600000000],
        ]);
        $DB->insert_records('checklist_comment', [
            ['itemid' => $itemid, 'userid' => $student->id, 'commentby' => $teacher->id, 'text' => 'About the student'],
            ['itemid' => $itemid, 'userid' => $other->id, 'commentby' => $teacher->id, 'text' => 'About somebody else'],
        ]);
        $DB->insert_records('checklist_comment_student', [
            ['itemid' => $itemid, 'usermodified' => $student->id, 'text' => 'By the student',
                'timecreated' => 1650000000, 'timemodified' => 1650000001],
            ['itemid' => $itemid, 'usermodified' => $other->id, 'text' => 'By somebody else',
                'timecreated' => 1600000000, 'timemodified' => 1600000000],
        ]);
        $DB->insert_records('checklist_comp_notification', [
            ['checklistid' => $checklist->id, 'userid' => $student->id, 'iscomplete' => 1, 'timenotified' => 1660000000],
            ['checklistid' => $checklist->id, 'userid' => $other->id, 'iscomplete' => 1, 'timenotified' => 1600000000],
        ]);
        $this->create_item($checklist->id, 'Private item of the student', $student->id);
        $this->create_item($checklist->id, 'Private item of somebody else', $other->id);
        $this->create_item($checklist->id, 'Untouched item');

        $data = $this->export($student->id, $context);

        $items = array_column($data->items, null, 'item');
        $this->assertEqualsCanonicalizing(['Shared item', 'Private item of the student'], array_keys($items));
        $shared = $items['Shared item'];
        $this->assertSame('', $shared->usertimestamp);
        $this->assertSame('About the student', $shared->commenttext);
        $this->assertEquals($teacher->id, $shared->commentby);
        $this->assertSame('By the student', $shared->studentcomment);
        $this->assertSame(transform::datetime(1650000001), $shared->studentcommentmodified);
        $this->assertSame(transform::yesno(1), $data->completionnotification->iscomplete);
        $this->assertSame(transform::datetime(1660000000), $data->completionnotification->timenotified);
        $this->assertStringNotContainsString('somebody else', json_encode($data));
        $this->assertStringNotContainsString(transform::datetime(1600000000), json_encode($data));
        // The control: the other student's export holds what this one must not.
        $this->assertStringContainsString('By somebody else', json_encode($this->export($other->id, $context)));
    }

    /**
     * A person known only from the completion state gets it.
     */
    public function test_export_of_a_completion_state_alone(): void {
        $this->resetAfterTest();
        [$checklist, $context, $itemid] = $this->create_checklist();
        $person = self::getDataGenerator()->create_user();
        $this->assertEmpty($this->export($person->id, $context));

        $this->create_row('checklist_comp_notification', 'userid', $person->id, $checklist, $itemid);

        $this->assertSame(transform::yesno(1), $this->export($person->id, $context)->completionnotification->iscomplete);
    }

    /**
     * A teacher gets the marks and comments they made, not another teacher's nor the text of a student's private item.
     */
    public function test_export_of_a_teacher(): void {
        global $DB;
        $this->resetAfterTest();
        [$checklist, $context, $itemid] = $this->create_checklist();
        $teacher = self::getDataGenerator()->create_user();
        $colleague = self::getDataGenerator()->create_user();
        $student1 = self::getDataGenerator()->create_user();
        $student2 = self::getDataGenerator()->create_user();
        $privateitemid = $this->create_item($checklist->id, 'Private item of the student', $student1->id);
        $yes = ['teachermark' => CHECKLIST_TEACHERMARK_YES, 'teachertimestamp' => 1650000000];
        $DB->insert_record('checklist_check', $yes + [
            'item' => $itemid, 'userid' => $student1->id, 'teacherid' => $teacher->id, 'usertimestamp' => 1600000000,
        ]);
        $DB->insert_record('checklist_check', $yes + [
            'item' => $itemid, 'userid' => $student2->id, 'teacherid' => $colleague->id,
        ]);
        $DB->insert_records('checklist_comment', [
            ['itemid' => $itemid, 'userid' => $student2->id, 'commentby' => $teacher->id, 'text' => 'By the teacher'],
            ['itemid' => $itemid, 'userid' => $student1->id, 'commentby' => $colleague->id, 'text' => 'By a colleague'],
            ['itemid' => $privateitemid, 'userid' => $student1->id, 'commentby' => $teacher->id, 'text' => 'On a private item'],
        ]);

        $data = $this->export($teacher->id, $context);

        $this->assertSame([], $data->items);
        $this->assertEquals([(object)[
            'item' => 'Shared item',
            'userid' => $student1->id,
            'teachermark' => get_string('yes'),
            'teachertimestamp' => transform::datetime(1650000000),
        ]], $data->marksgiven);
        $comments = array_column($data->commentsgiven, null, 'text');
        $this->assertEqualsCanonicalizing(['By the teacher', 'On a private item'], array_keys($comments));
        $this->assertEquals($student2->id, $comments['By the teacher']->userid);
        $this->assertSame('Shared item', $comments['By the teacher']->item);
        $this->assertSame('', $comments['On a private item']->item);
        $this->assertStringNotContainsString(transform::datetime(1600000000), json_encode($data));
        $this->assertStringNotContainsString('Private item of the student', json_encode($data));
    }

    /**
     * The text of a student's private item is not given to the teacher who marked it.
     */
    public function test_export_of_a_mark_on_a_private_item(): void {
        global $DB;
        $this->resetAfterTest();
        [$checklist, $context] = $this->create_checklist();
        $teacher = self::getDataGenerator()->create_user();
        $student = self::getDataGenerator()->create_user();
        $privateitemid = $this->create_item($checklist->id, 'Private item of the student', $student->id);
        $DB->insert_record('checklist_check', [
            'item' => $privateitemid, 'userid' => $student->id, 'teacherid' => $teacher->id,
            'teachermark' => CHECKLIST_TEACHERMARK_YES, 'teachertimestamp' => 1650000000,
        ]);

        $data = $this->export($teacher->id, $context);

        $this->assertCount(1, $data->marksgiven);
        $this->assertSame('', $data->marksgiven[0]->item);
        $this->assertStringNotContainsString('Private item of the student', json_encode($data));
    }

    /**
     * A request to erase no users erases nothing and does not fail.
     */
    public function test_erasing_an_empty_list_of_users_does_nothing(): void {
        global $DB;
        $this->resetAfterTest();
        [$checklist, $context, $itemid] = $this->create_checklist();
        $person = self::getDataGenerator()->create_user();
        $this->create_row('checklist_check', 'userid', $person->id, $checklist, $itemid);

        provider::delete_data_for_users(new approved_userlist($context, 'mod_checklist', []));

        $this->assertSame(1, $DB->count_records('checklist_check', ['item' => $itemid]));
    }
}
