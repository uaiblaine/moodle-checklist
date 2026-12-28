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
 * Tests for the checklist as its student sees it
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
 * Tests for the checklist as its student sees it
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_checklist\output\student_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\checklist_class::class)]
final class student_page_test extends \advanced_testcase {
    use checklist_testing_trait;

    /** @var \stdClass */
    private $course;

    /** @var \stdClass */
    private $student;

    /** @var \stdClass */
    private $teacher;

    /**
     * A course with a student, who is logged in, and a teacher.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $this->course = $generator->create_course();
        $this->student = $generator->create_and_enrol($this->course, 'student', ['firstname' => 'Anna']);
        $name = ['firstname' => 'Zoe', 'lastname' => 'Teach'];
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher', $name);
        $this->setUser($this->student);
    }

    /**
     * Read the page of the logged in student.
     *
     * @param \stdClass $checklist
     * @return \DOMXPath
     */
    private function read_page(\stdClass $checklist): \DOMXPath {
        return $this->parse($this->open_page($checklist, 'view', $this->student->id));
    }

    /**
     * Parse some HTML.
     *
     * @param string $html
     * @return \DOMXPath
     */
    private function parse(string $html): \DOMXPath {
        $document = new \DOMDocument();
        @$document->loadHTML('<?xml encoding="utf-8"?>' . $html);
        return new \DOMXPath($document);
    }

    /**
     * The texts of some elements, with the white space of the markup taken out.
     *
     * @param \DOMXPath $page
     * @param string $query
     * @return string[]
     */
    private function texts(\DOMXPath $page, string $query): array {
        return array_map(function (\DOMNode $node): string {
            return trim(preg_replace('/\s+/u', ' ', $node->textContent));
        }, iterator_to_array($page->query($query)));
    }

    /**
     * An XPath to the elements with a class.
     *
     * @param string $class without the prefix of the plugin
     * @return string
     */
    private static function with_class(string $class): string {
        return "//*[contains(concat(' ', @class, ' '), ' mod_checklist-$class ')]";
    }

    /**
     * An XPath to an item.
     *
     * @param int $itemid
     * @return string
     */
    private static function item(int $itemid): string {
        return "//*[@id='checklist-item-$itemid']";
    }

    /**
     * Why an item needs attention, and whether an icon says it.
     *
     * @param \DOMXPath $page
     * @param int $itemid
     * @return array the reason, '' for none, and a bool
     */
    private function read_attention(\DOMXPath $page, int $itemid): array {
        $item = self::item($itemid);
        return [
            $page->evaluate("string($item/@data-attention)"),
            $page->evaluate("string($item//*[@data-region='attention']/@class)") !== '',
        ];
    }

    /**
     * Record the mark of the teacher.
     *
     * @param \stdClass $checklist
     * @param int $itemid
     * @param int $mark
     */
    private function mark(\stdClass $checklist, int $itemid, int $mark): void {
        (new \checklist_class($checklist->cmid, $this->student->id))->update_teachermarks([$itemid => $mark], $this->teacher->id);
    }

    /**
     * The progress is about the required items the student is shown, whole and by section.
     */
    public function test_progress_counts_the_required_items_shown(): void {
        $checklist = $this->create_checklist($this->course, ['useritemsallowed' => 0]);
        $heading = ['itemoptional' => CHECKLIST_OPTIONAL_HEADING];
        $this->create_item($checklist, $heading + ['displaytext' => 'Papers']);
        $done = $this->create_item($checklist, ['displaytext' => 'Done']);
        $next = $this->create_item($checklist, ['displaytext' => 'Not done']);
        $this->create_item($checklist, ['displaytext' => 'Hidden', 'hidden' => CHECKLIST_HIDDEN_MANUAL]);
        $this->create_item($checklist, ['groupingid' => $this->create_grouping_for($this->course, [])]);
        $this->create_item($checklist, $heading + ['displaytext' => 'First week']);
        $optional = $this->create_item($checklist, ['itemoptional' => CHECKLIST_OPTIONAL_YES]);
        $this->create_item($checklist, ['displaytext' => 'Last']);
        $this->create_item($checklist, $heading + ['displaytext' => 'Extras']);
        $this->create_item($checklist, ['itemoptional' => CHECKLIST_OPTIONAL_YES]);
        $this->tick($done, $this->student);
        $this->tick($optional, $this->student);

        $page = $this->read_page($checklist);

        $this->assertSame(['1 of 3 required items done'], $this->texts($page, self::with_class('count')));
        $this->assertSame(['Optional items: 1 of 2'], $this->texts($page, self::with_class('headline') . '/p'));
        // The section with nothing required has no part in the bar, and is in the list.
        $this->assertSame(['Papers 1/2', 'First week 0/1'], $this->texts($page, self::with_class('barname')));
        $this->assertSame(['Papers', 'First week', 'Extras'], $this->texts($page, self::with_class('sectiontitle')));
        $this->assertSame('#checklist-item-' . $next, $page->evaluate('string(' . self::with_class('next') . '//a/@href)'));
    }

    /**
     * With the marks of a teacher, only a "Yes" is progress. What waits for the teacher is shown apart, and what the
     * teacher refused is the next thing to do, ticked or not.
     */
    public function test_only_the_yes_of_the_teacher_is_progress(): void {
        $checklist = $this->create_checklist($this->course, ['teacheredit' => CHECKLIST_MARKING_BOTH]);
        [$yes, $waiting, $no, $untouched] = array_map(function (string $text) use ($checklist): int {
            return $this->create_item($checklist, ['displaytext' => $text]);
        }, ['Accepted', 'Waiting', 'Refused', 'Untouched']);
        foreach ([$waiting, $no] as $itemid) {
            $this->tick($itemid, $this->student);
        }
        $this->mark($checklist, $yes, CHECKLIST_TEACHERMARK_YES);
        $this->mark($checklist, $no, CHECKLIST_TEACHERMARK_NO);

        $page = $this->read_page($checklist);

        $this->assertSame(['1 of 4 required items confirmed'], $this->texts($page, self::with_class('count')));
        $this->assertSame(['1 waiting for the teacher'], $this->texts($page, self::with_class('headline') . '/p'));
        $bar = "//*[@role='progressbar']";
        $this->assertSame('1 of 4, 1 waiting for the teacher', $page->evaluate("string($bar/@aria-valuetext)"));
        $this->assertSame('width: 25%', $page->evaluate('string(' . self::with_class('fill') . '/@style)'));
        $this->assertSame('width: 50%', $page->evaluate('string(' . self::with_class('reached') . '/@style)'));
        $this->assertSame(['Refused'], $this->texts($page, self::with_class('next') . '//a'));

        $labels = function (int $itemid) use ($page): array {
            return $this->texts($page, self::item($itemid) . self::with_class('status'));
        };
        $this->assertSame(['Confirmed by Zoe Teach'], $labels($yes));
        $this->assertSame(['Waiting for the teacher'], $labels($waiting));
        $this->assertSame(['Not confirmed by Zoe Teach'], $labels($no));
        $this->assertSame([], $labels($untouched));

        $left = array_map(function (\DOMNode $item): int {
            return (int)$item->getAttribute('data-id');
        }, iterator_to_array($page->query('//li[@data-left]')));
        $this->assertSame([$no, $untouched], $left);
        $this->assertSame(['All 4', 'To do 2', 'Done 2'], $this->texts($page, '//button[@data-filter]'));
    }

    /**
     * The student is told when only the teacher has something left to do.
     */
    public function test_the_student_has_done_their_part(): void {
        $checklist = $this->create_checklist($this->course, ['teacheredit' => CHECKLIST_MARKING_BOTH]);
        $first = $this->create_item($checklist);
        $second = $this->create_item($checklist);
        $told = function () use ($checklist): bool {
            return in_array(get_string('progressyourpart', 'mod_checklist'), $this->texts(
                $this->read_page($checklist),
                self::with_class('next')
            ));
        };
        $this->tick($first, $this->student);
        $this->assertFalse($told());
        $this->tick($second, $this->student);
        $this->assertTrue($told());
        $this->mark($checklist, $first, CHECKLIST_TEACHERMARK_YES);
        $this->mark($checklist, $second, CHECKLIST_TEACHERMARK_YES);
        $this->assertFalse($told());
    }

    /**
     * Numbers of sections, and whether the bar is split by them.
     *
     * @return array[]
     */
    public static function section_provider(): array {
        return ['None' => [0, false], 'One' => [1, false], 'Two' => [2, true], 'Five' => [5, true], 'Six' => [6, false]];
    }

    /**
     * The bar is split by section only while its parts can be read.
     *
     * @param int $sections
     * @param bool $split
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('section_provider')]
    public function test_the_bar_is_split_by_section(int $sections, bool $split): void {
        $checklist = $this->create_checklist($this->course);
        for ($i = 0; $i < max(1, $sections); $i++) {
            if ($sections) {
                $this->create_item($checklist, ['itemoptional' => CHECKLIST_OPTIONAL_HEADING]);
            }
            $this->create_item($checklist);
        }

        $page = $this->read_page($checklist);

        $this->assertCount($split ? $sections : 1, $page->query("//*[@role='progressbar']"));
        $this->assertCount($split ? 0 : 1, $page->query(self::with_class('percent')));
    }

    /**
     * A bar is full only when nothing is missing, and a list with no required item counts the optional ones.
     */
    public function test_percentages_and_lists_with_only_optional_items(): void {
        $checklist = $this->create_checklist($this->course);
        $items = [];
        for ($i = 0; $i < 3; $i++) {
            $items[] = $this->create_item($checklist, ['itemoptional' => CHECKLIST_OPTIONAL_YES]);
        }
        $this->tick($items[0], $this->student);
        $this->tick($items[1], $this->student);
        $page = $this->read_page($checklist);
        $this->assertSame(['2 of 3 optional items done'], $this->texts($page, self::with_class('count')));
        $this->assertSame(['66%'], $this->texts($page, self::with_class('percent')));
        $this->assertCount(0, $page->query(self::with_class('summary--complete')));

        $this->tick($items[2], $this->student);
        $page = $this->read_page($checklist);
        $this->assertSame(['100%'], $this->texts($page, self::with_class('percent')));
        $this->assertCount(1, $page->query(self::with_class('summary--complete')));
        $this->assertCount(0, $page->query(self::with_class('next')));
    }

    /**
     * Sections start at the outermost headings. An inner heading stays in the list, and the indents are counted from the
     * least indented item of the section.
     */
    public function test_sections_and_indents(): void {
        $checklist = $this->create_checklist($this->course, ['useritemsallowed' => 0]);
        $heading = ['itemoptional' => CHECKLIST_OPTIONAL_HEADING];
        $before = $this->create_item($checklist, ['displaytext' => 'Before']);
        $this->create_item($checklist, $heading + ['displaytext' => 'Outer', 'indent' => 1]);
        $first = $this->create_item($checklist, ['displaytext' => 'First', 'indent' => 2]);
        $inner = $this->create_item($checklist, $heading + ['displaytext' => 'Inner', 'indent' => 2]);
        $deep = $this->create_item($checklist, ['displaytext' => 'Deep', 'indent' => 4]);

        $page = $this->read_page($checklist);

        $this->assertSame(['Outer'], $this->texts($page, self::with_class('sectiontitle')));
        $this->assertSame(['Inner'], $this->texts($page, '//li[@data-heading]/h4'));
        $this->assertCount(2, $page->query("//*[@data-region='section']"));
        $this->assertSame(['General 0/1', 'Outer 0/2'], $this->texts($page, self::with_class('barname')));
        foreach ([$before => 0, $first => 0, $inner => 0, $deep => 2] as $itemid => $indent) {
            $style = $page->evaluate('string(' . self::item($itemid) . '/@style)');
            $this->assertSame("--mod_checklist-indent: $indent", $style);
        }
    }

    /**
     * Dates of items, from now, and their labels.
     *
     * @return array[]
     */
    public static function due_provider(): array {
        return [
            'The day after' => [-DAYSECS - 60, 'Late · was due', 'danger', 'late'],
            'The day itself' => [-HOURSECS, 'Due today', 'warning', 'soon'],
            'Soon' => [2 * DAYSECS, 'Due soon · ', 'warning', 'soon'],
            'Later' => [10 * DAYSECS, 'Due ', 'neutral', ''],
        ];
    }

    /**
     * An item is late only after its day, and says nothing about the date once it is done. A word and an icon say what
     * the tone says.
     *
     * @param int $offset
     * @param string $text
     * @param string $tone
     * @param string $attention
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('due_provider')]
    public function test_due_dates(int $offset, string $text, string $tone, string $attention): void {
        $checklist = $this->create_checklist($this->course);
        $itemid = $this->create_item($checklist, ['duetime' => time() + $offset]);

        $page = $this->read_page($checklist);
        $labels = $this->texts($page, self::item($itemid) . self::with_class("status--$tone"));
        $this->assertCount(1, $labels);
        $this->assertStringStartsWith($text, $labels[0]);
        $this->assertCount(1, $page->query(self::with_class('next') . self::with_class("status--$tone")));

        $this->assertSame([$attention, $attention !== ''], $this->read_attention($page, $itemid));

        $this->tick($itemid, $this->student);
        $page = $this->read_page($checklist);
        $this->assertCount(0, $page->query(self::with_class('status')));
        $this->assertSame(['', false], $this->read_attention($page, $itemid));
    }

    /**
     * What a teacher refused needs attention until it is accepted, ticked again or not. Being late comes first, since the
     * date does not move.
     */
    public function test_refused_items_need_attention(): void {
        $checklist = $this->create_checklist($this->course, ['teacheredit' => CHECKLIST_MARKING_BOTH]);
        $refused = $this->create_item($checklist);
        $late = $this->create_item($checklist, ['duetime' => time() - WEEKSECS]);
        $soon = $this->create_item($checklist, ['duetime' => time() + DAYSECS]);
        $waiting = $this->create_item($checklist, ['duetime' => time() - WEEKSECS]);
        foreach ([$refused, $late, $soon] as $itemid) {
            $this->mark($checklist, $itemid, CHECKLIST_TEACHERMARK_NO);
        }
        $this->tick($refused, $this->student);
        $this->tick($waiting, $this->student);

        $page = $this->read_page($checklist);

        $read = function (int $itemid) use (&$page): string {
            return $this->read_attention($page, $itemid)[0];
        };
        $this->assertSame(['refused', 'late', 'refused', ''], array_map($read, [$refused, $late, $soon, $waiting]));
        $this->mark($checklist, $refused, CHECKLIST_TEACHERMARK_YES);
        $page = $this->read_page($checklist);
        $this->assertSame('', $read($refused));
    }

    /**
     * The colour a teacher gave an item is named, for who does not see it.
     */
    public function test_the_colour_of_an_item_is_named(): void {
        $checklist = $this->create_checklist($this->course);
        $red = $this->create_item($checklist, ['colour' => 'red']);
        $plain = $this->create_item($checklist, ['colour' => 'black']);
        $page = $this->read_page($checklist);
        $marker = self::with_class('marker');
        $this->assertSame('Marked in red', $page->evaluate('string(' . self::item($red) . "$marker/@title)"));
        $this->assertSame(['(Marked in red)'], $this->texts($page, self::item($red) . $marker));
        $this->assertCount(0, $page->query(self::item($plain) . $marker));
    }

    /**
     * An item the site ticks says so, and its box is locked when the student may not tick it.
     */
    public function test_automatic_items(): void {
        global $DB;
        $page = self::getDataGenerator()->create_module('page', ['course' => $this->course->id]);
        $checklist = $this->create_checklist($this->course, ['autoupdate' => CHECKLIST_AUTOUPDATE_YES]);
        $itemid = $this->create_item($checklist, ['moduleid' => $page->cmid]);
        $plain = $this->create_item($checklist);
        $read = function (int $itemid) use ($checklist): array {
            $page = $this->read_page($checklist);
            return [
                $page->query("//input[@id='item$itemid' and @disabled]")->length,
                $this->texts($page, self::item($itemid) . self::with_class('hint')),
            ];
        };

        $this->assertSame([1, [get_string('itemautolocked', 'mod_checklist')]], $read($itemid));
        $this->assertSame([0, []], $read($plain));
        $DB->set_field('checklist', 'autoupdate', CHECKLIST_AUTOUPDATE_YES_OVERRIDE, ['id' => $checklist->id]);
        $this->assertSame([0, [get_string('itemauto', 'mod_checklist')]], $read($itemid));
        $DB->set_field('checklist', 'autoupdate', CHECKLIST_AUTOUPDATE_NO, ['id' => $checklist->id]);
        $this->assertSame([0, []], $read($itemid));
    }

    /**
     * What a user wrote is text on the page, wherever it is printed.
     */
    public function test_texts_are_escaped(): void {
        global $DB;
        $checklist = $this->create_checklist($this->course, [
            'useritemsallowed' => 1, 'teachercomments' => 1, 'studentcomments' => 1,
        ]);
        $text = 'R&D <img src=x onerror=alert(1)>';
        $itemid = $this->create_item($checklist, ['displaytext' => $text]);
        $own = $this->create_item($checklist, ['userid' => $this->student->id, 'displaytext' => "$text\nNote $text"]);
        $DB->insert_record('checklist_comment', [
            'itemid' => $itemid, 'userid' => $this->student->id, 'commentby' => $this->teacher->id, 'text' => $text,
        ]);
        $DB->insert_record('checklist_comment_student', [
            'itemid' => $itemid, 'usermodified' => $this->student->id, 'text' => $text, 'timecreated' => 1, 'timemodified' => 1,
        ]);

        $page = $this->read_page($checklist);

        $this->assertCount(0, $page->query('//img[@onerror]'));
        // Tags are taken out of the text of a shared item, as everywhere in Moodle.
        $this->assertSame(['R&D'], $this->texts($page, "//label[@for='item$itemid']"));
        $this->assertSame([$text], $this->texts($page, "//label[@for='item$own']"));
        $this->assertSame(["Note $text"], $this->texts($page, self::with_class('note')));
        // A student's comment is cleaned as it is read.
        $this->assertSame([$text, 'R&D'], $this->texts($page, "//*[@id='checklist-comments-$itemid']//p[not(@role)]"));
        $this->assertSame(['R&D'], $this->texts($page, '//textarea[@data-region="comment-field"]'));
    }

    /**
     * The comments and who may write one: the student on an item, or on a heading that already has a comment of theirs.
     */
    public function test_comments(): void {
        global $DB;
        $checklist = $this->create_checklist($this->course, ['teachercomments' => 1, 'studentcomments' => 1]);
        $heading = $this->create_item($checklist, ['itemoptional' => CHECKLIST_OPTIONAL_HEADING]);
        $commented = $this->create_item($checklist, ['itemoptional' => CHECKLIST_OPTIONAL_HEADING]);
        $itemid = $this->create_item($checklist);
        checklist_comment_student::update_or_create_student_comment($commented, 'About the section');
        $comment = $DB->insert_record('checklist_comment', [
            'itemid' => $itemid, 'userid' => $this->student->id, 'commentby' => $this->teacher->id, 'text' => 'Bring it',
        ]);

        $page = $this->read_page($checklist);
        $buttons = function (int $id) use (&$page): int {
            return $page->query(self::item($id) . "//button[@data-action='comment']")->length;
        };
        $this->assertSame([0, 1, 1], [$buttons($heading), $buttons($commented), $buttons($itemid)]);
        $this->assertSame(['Comment from Zoe Teach'], $this->texts($page, "//*[@id='checklist-comments-$itemid']//a"));
        $this->assertSame(1, $page->query("//*[@id='checklist-comments-$heading' and @hidden]")->length);

        // The commenter was erased, and then the comments were switched off.
        $DB->set_field('checklist_comment', 'commentby', 0, ['id' => $comment]);
        $page = $this->read_page($checklist);
        $this->assertCount(0, $page->query("//*[@id='checklist-comments-$itemid']//a"));
        $this->assertContains(get_string('commentteacher', 'mod_checklist'), $this->texts($page, self::with_class('commentby')));
        $DB->update_record('checklist', ['id' => $checklist->id, 'teachercomments' => 0, 'studentcomments' => 0]);
        $page = $this->read_page($checklist);
        $this->assertSame([0, 0, 0], [$buttons($heading), $buttons($commented), $buttons($itemid)]);
        $this->assertStringNotContainsString('Bring it', $page->document->textContent);
        $this->assertStringNotContainsString('About the section', $page->document->textContent);
    }

    /**
     * A student adds, changes and deletes their own items, which are all shown after the shared ones.
     */
    public function test_own_items(): void {
        global $DB;
        $checklist = $this->create_checklist($this->course, ['useritemsallowed' => 1]);
        $this->create_item($checklist);
        $post = function (array $fields) use ($checklist): void {
            $this->open_page($checklist, 'view', $this->student->id, $fields);
        };
        $own = function () use ($checklist): array {
            global $DB;
            return $DB->get_records_menu(
                'checklist_item',
                ['checklist' => $checklist->id, 'userid' => $this->student->id],
                'id',
                'id, displaytext'
            );
        };

        $post(['action' => 'additem', 'displaytext' => 'Buy a coat', 'displaytextnote' => 'Size M']);
        $post(['action' => 'additem', 'displaytext' => '  ', 'displaytextnote' => 'A note with no text']);
        $post(['action' => 'additem', 'displaytext' => 'Pack', 'displaytextnote' => '']);
        $this->assertSame(["Buy a coat\nSize M", 'Pack'], array_values($own()));
        [$coat, $pack] = array_keys($own());

        $page = $this->read_page($checklist);
        $this->assertSame(['Buy a coat', 'Pack'], $this->texts($page, "//*[@id='checklist-own']//label"));
        $this->assertSame(['Size M'], $this->texts($page, self::item($coat) . self::with_class('note')));
        $this->assertSame(['0 of 1 required items done'], $this->texts($page, self::with_class('count')));

        $post(['action' => 'updateitem', 'itemid' => $coat, 'displaytext' => 'Buy a hat', 'displaytextnote' => '']);
        $this->assertSame([$coat => 'Buy a hat', $pack => 'Pack'], $own());
        $post(['action' => 'deleteitem', 'itemid' => $pack]);
        $this->assertSame([$coat => 'Buy a hat'], $own());

        $DB->set_field('checklist', 'useritemsallowed', 0, ['id' => $checklist->id]);
        $post(['action' => 'additem', 'displaytext' => 'No more']);
        $this->assertSame([$coat => 'Buy a hat'], $own());
        $this->assertCount(0, $this->read_page($checklist)->query("//*[@id='checklist-own']"));
    }

    /**
     * After a change the browser is sent to the page, so that loading it again does not repeat the change.
     */
    public function test_a_change_is_not_repeated_by_a_reload(): void {
        $checklist = $this->create_checklist($this->course, ['useritemsallowed' => 1]);
        $this->create_item($checklist);
        foreach ([['action' => 'updatechecks'], ['action' => 'additem', 'displaytext' => 'Mine']] as $post) {
            $this->assertSame('', $this->open_page($checklist, 'view', $this->student->id, $post));
        }
        $this->assertNotSame('', $this->open_page($checklist, 'view', $this->student->id));
    }

    /**
     * The page of a student changes no item but their own, even for somebody who may edit the checklist.
     */
    public function test_only_own_items_are_changed(): void {
        global $DB;
        $role = self::getDataGenerator()->create_role();
        assign_capability('mod/checklist:edit', CAP_ALLOW, $role, \context_course::instance($this->course->id));
        role_assign($role, $this->student->id, \context_course::instance($this->course->id));
        $checklist = $this->create_checklist($this->course, ['useritemsallowed' => 1]);
        $shared = $this->create_item($checklist, ['displaytext' => 'Shared']);
        $foreign = $this->create_item($checklist, ['displaytext' => 'Foreign', 'userid' => $this->teacher->id]);
        $own = $this->create_item($checklist, ['displaytext' => 'Own', 'userid' => $this->student->id]);
        $this->assertTrue(has_capability('mod/checklist:edit', \context_module::instance($checklist->cmid)));
        $text = function (int $itemid) {
            global $DB;
            return $DB->get_field('checklist_item', 'displaytext', ['id' => $itemid]);
        };

        foreach ([$shared => 'Shared', $foreign => 'Foreign', $own => 'Changed'] as $itemid => $expected) {
            $this->open_page($checklist, 'view', $this->student->id, [
                'action' => 'updateitem', 'itemid' => $itemid, 'displaytext' => 'Changed',
            ]);
            $this->assertSame($expected, $text($itemid));
        }
        foreach ([$shared => 'Shared', $foreign => 'Foreign', $own => false] as $itemid => $expected) {
            $this->open_page($checklist, 'view', $this->student->id, ['action' => 'deleteitem', 'itemid' => $itemid]);
            $this->assertSame($expected, $text($itemid));
        }
    }

    /**
     * The form to change an item opens for an item of the student, and for no other.
     */
    public function test_edit_form_is_for_own_items(): void {
        $checklist = $this->create_checklist($this->course, ['useritemsallowed' => 1]);
        $shared = $this->create_item($checklist, ['displaytext' => 'Shared']);
        $foreign = $this->create_item($checklist, ['displaytext' => 'Foreign', 'userid' => $this->teacher->id]);
        $own = $this->create_item($checklist, ['displaytext' => "Own\nNote", 'userid' => $this->student->id]);
        $field = function (int $itemid) use ($checklist): string {
            $_GET['edititem'] = $itemid;
            try {
                return $this->read_page($checklist)->evaluate("string(//input[@id='checklist-own-text']/@value)");
            } finally {
                unset($_GET['edititem']);
            }
        };
        $this->assertSame('', $field($shared));
        $this->assertSame('', $field($foreign));
        $this->assertSame('Own', $field($own));
    }

    /**
     * After a save the script gets the state of the items it sent, and the progress.
     */
    public function test_answer_to_a_save(): void {
        $checklist = $this->create_checklist($this->course, ['teacheredit' => CHECKLIST_MARKING_BOTH]);
        $ticked = $this->create_item($checklist, ['duetime' => time() - WEEKSECS]);
        $other = $this->create_item($checklist);
        $hidden = $this->create_item($checklist, ['hidden' => CHECKLIST_HIDDEN_MANUAL]);
        $chk = new \checklist_class($checklist->cmid, $this->student->id);

        $chk->ajaxupdatechecks([$ticked => 1, $hidden => 1]);
        $answer = $chk->export_saved_checks([$ticked, $hidden]);

        $this->assertSame([$ticked], array_keys($answer['items']));
        $state = $answer['items'][$ticked];
        $this->assertTrue($state->checked);
        $this->assertFalse($state->done);
        $this->assertFalse($state->left);
        $this->assertSame(['', ''], [$state->attention, $state->attentionicon]);
        $this->assertSame(['Waiting for the teacher'], $this->texts($this->parse($state->details), self::with_class('status')));
        $summary = $this->parse($answer['summary']);
        $this->assertSame(['1 waiting for the teacher'], $this->texts($summary, self::with_class('headline') . '/p'));
        $this->assertSame("#checklist-item-$other", $summary->evaluate('string(//a/@href)'));
        $this->assertStringStartsWith('Saved at', $answer['saved']);
    }

    /**
     * A teacher with no list of their own sees what a student sees before starting, and changes nothing.
     */
    public function test_preview(): void {
        $checklist = $this->create_checklist($this->course, ['useritemsallowed' => 1, 'studentcomments' => 1]);
        $itemid = $this->create_item($checklist);
        $this->create_item($checklist, ['groupingid' => $this->create_grouping_for($this->course, [])]);
        $this->setUser($this->teacher);

        $page = $this->parse($this->open_page($checklist, 'view'));

        $this->assertContains(get_string('previewnotice', 'mod_checklist'), $this->texts($page, "//*[@role='alert' or @class]"));
        $this->assertSame(['0 of 2 required items done'], $this->texts($page, self::with_class('count')));
        $this->assertCount(1, $page->query("//input[@id='item$itemid' and @disabled]"));
        $root = "//*[@data-region='checklist']";
        $this->assertCount(0, $page->query("$root//form | $root//button | $root//*[@id='checklist-own']"));
    }

    /**
     * The activity report shows the list of the student to somebody else, with nothing to change.
     */
    public function test_activity_report(): void {
        $checklist = $this->create_checklist($this->course, ['studentcomments' => 1, 'teacheredit' => CHECKLIST_MARKING_BOTH]);
        $itemid = $this->create_item($checklist);
        $this->tick($itemid, $this->student);
        checklist_comment_student::update_or_create_student_comment($itemid, 'My comment');
        $this->setUser($this->teacher);

        $page = $this->parse((new \checklist_class($checklist->cmid, $this->student->id))->user_complete());

        $this->assertCount(1, $page->query("//input[@id='item$itemid' and @disabled and @checked]"));
        $this->assertCount(0, $page->query('//form | //button | //textarea'));
        $this->assertSame([get_string('commentstudent', 'mod_checklist')], $this->texts($page, self::with_class('commentby')));
        // The words to the student are for the student.
        $this->assertCount(0, $page->query(self::with_class('next')));
    }

    /**
     * When only teachers mark there is no box for the shared items, and the student still ticks their own.
     */
    public function test_only_teachers_mark(): void {
        $checklist = $this->create_checklist($this->course, [
            'teacheredit' => CHECKLIST_MARKING_TEACHER, 'useritemsallowed' => 1,
        ]);
        $itemid = $this->create_item($checklist);
        $own = $this->create_item($checklist, ['userid' => $this->student->id]);

        $page = $this->read_page($checklist);

        $this->assertCount(0, $page->query("//input[@id='item$itemid']"));
        $this->assertSame([get_string('markpending', 'mod_checklist')], $this->texts($page, self::item($itemid) .
            self::with_class('status')));
        $this->assertCount(1, $page->query("//input[@id='item$own' and not(@disabled)]"));
    }

    /**
     * An empty list says so, and the student can still write their own items.
     */
    public function test_empty_list(): void {
        $checklist = $this->create_checklist($this->course, ['useritemsallowed' => 1]);
        $page = $this->read_page($checklist);
        $this->assertSame([get_string('noitems', 'mod_checklist')], $this->texts($page, self::with_class('empty')));
        $this->assertCount(0, $page->query("//*[@data-region='summary']"));
        $this->assertCount(1, $page->query("//input[@id='checklist-own-text']"));
    }
}
