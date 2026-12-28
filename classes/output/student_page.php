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
 * The checklist as its student sees it.
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use mod_checklist\local\checklist_item;
use moodle_url;
use stdClass;

/**
 * The student's page: the progress, the items by section and the student's own items.
 *
 * It also serves the preview of a teacher and the activity report of a user, which change nothing.
 * The texts are plain: the templates escape them.
 */
class student_page implements renderable, templatable {
    /** The student's own list, which they can change. */
    const MODE_OWN = 'own';
    /** What a student will see, for somebody with no list of their own. */
    const MODE_PREVIEW = 'preview';
    /** The list of a user, in the activity report. */
    const MODE_REPORT = 'report';

    /** The bar is split by section from this number of sections with items that count... */
    const MIN_BAR_SECTIONS = 2;
    /** ...up to this one: more parts than this are too narrow to read. */
    const MAX_BAR_SECTIONS = 5;

    /** The icons of the reasons {@see self::get_attention()}: each has a shape of its own, for who does not see the tones. */
    const ICONS = [
        'late' => 'fa fa-triangle-exclamation',
        'refused' => 'fa-regular fa-circle-xmark',
        'soon' => 'fa-regular fa-clock',
    ];

    /** @var stdClass the checklist record */
    protected $checklist;
    /** @var int */
    protected $cmid;
    /** @var checklist_item[] the shared items that are shown to the student, in order */
    protected $items;
    /** @var checklist_item[] the student's own items, in order */
    protected $ownitems;
    /** @var string one of the MODE_ constants */
    protected $mode;
    /** @var bool */
    protected $canaddown;
    /** @var int the id of the student's own item being edited, 0 for none */
    protected $editid;
    /** @var bool put the cursor in the field of a new item */
    protected $focusnew;
    /** @var bool[] by item id: is it ticked by the site? A linked course costs a query to ask. */
    protected $automatic = [];

    /**
     * Constructor.
     *
     * @param stdClass $checklist
     * @param int $cmid
     * @param checklist_item[] $items the shared items, with the student's marks and comments
     * @param checklist_item[] $ownitems
     * @param bool|int[] $groupings the groupings of the student, false to show the items of them all
     * @param string $mode one of the MODE_ constants
     * @param bool $canaddown
     * @param int $editid the id of the student's own item being edited, 0 for none
     * @param bool $focusnew put the cursor in the field of a new item
     */
    public function __construct(
        stdClass $checklist,
        int $cmid,
        array $items,
        array $ownitems,
        $groupings,
        string $mode,
        bool $canaddown = false,
        int $editid = 0,
        bool $focusnew = false
    ) {
        $this->checklist = $checklist;
        $this->cmid = $cmid;
        $this->items = array_filter($items, function (checklist_item $item) use ($groupings): bool {
            return $item->is_shown($groupings);
        });
        $this->ownitems = $ownitems;
        $this->mode = $mode;
        $this->canaddown = $canaddown && $mode == self::MODE_OWN;
        $this->editid = isset($ownitems[$editid]) && $this->canaddown ? $editid : 0;
        $this->focusnew = $focusnew;
    }

    /**
     * Does the student tick the shared items?
     * @return bool
     */
    protected function students_tick(): bool {
        return $this->checklist->teacheredit != CHECKLIST_MARKING_TEACHER;
    }

    /**
     * Do teachers mark the shared items? Then only their "Yes" counts.
     * @return bool
     */
    protected function teachers_mark(): bool {
        return $this->checklist->teacheredit != CHECKLIST_MARKING_STUDENT;
    }

    /**
     * Is the item done, for the progress, the grade and the completion?
     * @param checklist_item $item
     * @return bool
     */
    protected function is_done(checklist_item $item): bool {
        return $item->is_checked($this->teachers_mark());
    }

    /**
     * Has the student ticked the item, with no answer from a teacher so far?
     * @param checklist_item $item
     * @return bool
     */
    protected function is_waiting(checklist_item $item): bool {
        return $this->students_tick() && $this->teachers_mark() && !$item->userid && $item->is_checked_student()
            && $item->teachermark == CHECKLIST_TEACHERMARK_UNDECIDED;
    }

    /**
     * Is there something left for the student to do in the item?
     * @param checklist_item $item
     * @return bool
     */
    protected function is_left(checklist_item $item): bool {
        return !$this->is_done($item) && !$this->is_waiting($item);
    }

    /**
     * Is the item ticked by the site, when the student completes what it links to?
     * @param checklist_item $item
     * @return bool
     */
    protected function is_automatic(checklist_item $item): bool {
        if ($item->userid || $item->is_heading() || $this->checklist->autoupdate == CHECKLIST_AUTOUPDATE_NO) {
            return false;
        }
        return $this->automatic[$item->id] ??= $item->is_auto_item();
    }

    /**
     * The items by section. A section starts at each heading of the outermost level; what comes before the first one has
     * a section with no heading.
     * @return stdClass[] objects with heading (checklist_item|null) and items (checklist_item[], inner headings included)
     */
    protected function get_sections(): array {
        $levels = [];
        foreach ($this->items as $item) {
            if ($item->is_heading()) {
                $levels[] = (int)$item->indent;
            }
        }
        $outermost = $levels ? min($levels) : 0;

        $sections = [];
        $section = null;
        foreach ($this->items as $item) {
            $starts = $item->is_heading() && $item->indent == $outermost;
            if (!$section || $starts) {
                $section = (object)['heading' => $starts ? $item : null, 'items' => []];
                $sections[] = $section;
            }
            if (!$starts) {
                $section->items[] = $item;
            }
        }
        return $sections;
    }

    /**
     * The items the progress is about: the required ones or, in a list with none, the optional ones.
     * @param checklist_item[] $items
     * @param bool $required
     * @return checklist_item[]
     */
    protected function filter_counted(array $items, bool $required): array {
        return array_filter($items, function (checklist_item $item) use ($required): bool {
            return $required ? $item->is_required() : $item->is_optional();
        });
    }

    /**
     * How many of the items are done, and how many wait for a teacher.
     * @param checklist_item[] $items
     * @return stdClass with total, done, waiting and their shares of the total, as whole percentages
     */
    protected function count_progress(array $items): stdClass {
        $total = count($items);
        $done = count(array_filter($items, [$this, 'is_done']));
        $waiting = count(array_filter($items, [$this, 'is_waiting']));
        return (object)[
            'total' => $total,
            'done' => $done,
            'waiting' => $waiting,
            'complete' => $total && $done == $total,
            // Rounded down, so that the bar is full only when nothing is missing.
            'donepercent' => $total ? intdiv($done * 100, $total) : 0,
            'reachedpercent' => $total ? intdiv(($done + $waiting) * 100, $total) : 0,
        ];
    }

    /**
     * Words for the progress of a bar, for assistive technology.
     * @param stdClass $progress {@see self::count_progress()}
     * @return string
     */
    protected function describe_progress(stdClass $progress): string {
        $text = get_string('progresscount', 'mod_checklist', $progress);
        if ($progress->waiting) {
            $text .= ', ' . get_string('progresswaiting', 'mod_checklist', $progress->waiting);
        }
        return $text;
    }

    /**
     * The panel with the progress and the next item.
     * @return stdClass|null null if there is nothing to count
     */
    public function export_summary(): ?stdClass {
        $required = (bool)$this->filter_counted($this->items, true);
        $counted = $this->filter_counted($this->items, $required);
        if (!$counted) {
            return null;
        }
        $progress = $this->count_progress($counted);

        if ($required) {
            $headline = $this->teachers_mark() ? 'progressrequiredconfirmed' : 'progressrequireddone';
        } else {
            $headline = $this->teachers_mark() ? 'progressoptionalconfirmed' : 'progressoptionaldone';
        }

        $asides = [];
        if ($progress->waiting) {
            $asides[] = get_string('progresswaiting', 'mod_checklist', $progress->waiting);
        }
        $optional = $required ? $this->filter_counted($this->items, false) : [];
        if ($optional) {
            $asides[] = get_string('progressoptional', 'mod_checklist', $this->count_progress($optional));
        }

        $bars = [];
        foreach ($this->get_sections() as $section) {
            $sectionitems = $this->filter_counted($section->items, $required);
            if (!$sectionitems) {
                continue;
            }
            $bar = $this->count_progress($sectionitems);
            $bar->name = $section->heading ? $this->get_text($section->heading) : get_string('general');
            $bar->description = $this->describe_progress($bar);
            $bars[] = $bar;
        }
        $bysection = count($bars) >= self::MIN_BAR_SECTIONS && count($bars) <= self::MAX_BAR_SECTIONS;
        $progress->description = $this->describe_progress($progress);

        return (object)[
            'cmid' => $this->cmid,
            'complete' => $progress->complete,
            'headline' => get_string($headline, 'mod_checklist', $progress),
            'aside' => implode(' · ', $asides),
            'hasaside' => (bool)$asides,
            'sections' => $bysection ? $bars : [],
            'hassections' => $bysection,
            'single' => $bysection ? null : $progress,
            'next' => $this->export_next($counted),
            'waitsforteacher' => $this->mode == self::MODE_OWN && $progress->waiting && !$progress->complete
                && !array_filter($counted, [$this, 'is_left']),
        ];
    }

    /**
     * The first item the student still has to do.
     * @param checklist_item[] $counted the items the progress is about
     * @return stdClass|null
     */
    protected function export_next(array $counted): ?stdClass {
        if ($this->mode == self::MODE_REPORT) {
            return null;
        }
        foreach ($counted as $item) {
            if ($this->is_left($item)) {
                $due = $this->export_due($item, true);
                return (object)['id' => (int)$item->id, 'text' => $this->get_text($item), 'due' => $due, 'hasdue' => (bool)$due];
            }
        }
        return null;
    }

    /**
     * The text of an item, plain.
     * @param checklist_item $item
     * @return string
     */
    protected function get_text(checklist_item $item): string {
        if ($item->userid) {
            // The first line of a student's own item is its text, the rest is a note.
            return explode("\n", $item->displaytext, 2)[0];
        }
        return format_string($item->displaytext, true, ['escape' => false]);
    }

    /**
     * Why an item left to the student needs their attention.
     * @param checklist_item $item
     * @return string late, refused (by a teacher) or soon, '' for no reason
     */
    protected function get_attention(checklist_item $item): string {
        if ($item->is_heading() || !$this->is_left($item)) {
            return '';
        }
        if ($item->is_overdue()) {
            return 'late';
        }
        if ($this->teachers_mark() && !$item->userid && $item->teachermark == CHECKLIST_TEACHERMARK_NO) {
            return 'refused';
        }
        return $this->is_due_soon($item) ? 'soon' : '';
    }

    /**
     * Is the date of the item today, or in the next days?
     * @param checklist_item $item
     * @return bool
     */
    protected function is_due_soon(checklist_item $item): bool {
        return $item->duetime && !$item->is_overdue() && $item->duetime <= time() + checklist_item::DUE_SOON;
    }

    /**
     * The label with the date an item is due. The word says what the tone and the icon say.
     * @param checklist_item $item
     * @param bool $short leave out what the word already says
     * @return stdClass|null
     */
    protected function export_due(checklist_item $item, bool $short = false): ?stdClass {
        if (!$item->duetime) {
            return null;
        }
        $date = userdate($item->duetime, get_string('strftimedatemonthabbr', 'langconfig'));
        if ($item->is_overdue()) {
            $text = get_string($short ? 'duelateshort' : 'duelate', 'mod_checklist', $date);
            return self::export_label('danger', self::ICONS['late'], $text);
        }
        if ($item->duetime <= time()) {
            return self::export_label('warning', self::ICONS['soon'], get_string('duetoday', 'mod_checklist'));
        }
        if ($this->is_due_soon($item)) {
            return self::export_label('warning', self::ICONS['soon'], get_string('duesoon', 'mod_checklist', $date));
        }
        return self::export_label('neutral', 'fa-regular fa-calendar', get_string('dueon', 'mod_checklist', $date));
    }

    /**
     * A status label.
     * @param string $tone neutral, info, success, warning or danger
     * @param string $icon the classes of a Font Awesome icon, '' for none
     * @param string $text
     * @return stdClass
     */
    protected static function export_label(string $tone, string $icon, string $text): stdClass {
        return (object)['tone' => $tone, 'icon' => $icon, 'text' => $text];
    }

    /**
     * The label with what teachers said about an item.
     * @param checklist_item $item
     * @return stdClass|null
     */
    protected function export_mark(checklist_item $item): ?stdClass {
        if (!$this->teachers_mark() || $item->userid || $item->is_heading()) {
            return null;
        }
        $name = (string)$item->get_teachername();
        switch ($item->teachermark) {
            case CHECKLIST_TEACHERMARK_YES:
                $text = $name === '' ? get_string('markconfirmed', 'mod_checklist')
                    : get_string('markconfirmedby', 'mod_checklist', $name);
                return self::export_label('success', 'fa-regular fa-circle-check', $text);
            case CHECKLIST_TEACHERMARK_NO:
                $text = $name === '' ? get_string('marknotconfirmed', 'mod_checklist')
                    : get_string('marknotconfirmedby', 'mod_checklist', $name);
                return self::export_label('danger', self::ICONS['refused'], $text);
        }
        if ($this->is_waiting($item)) {
            return self::export_label('info', 'fa fa-hourglass-half', get_string('markwaiting', 'mod_checklist'));
        }
        return $this->students_tick() ? null : self::export_label('neutral', '', get_string('markpending', 'mod_checklist'));
    }

    /**
     * What is said below the text of an item. It changes when the item is ticked.
     * @param checklist_item $item
     * @return stdClass
     */
    public function export_details(checklist_item $item): stdClass {
        $labels = [];
        if ($item->is_heading() || $this->is_left($item)) {
            $labels[] = $this->export_due($item);
        }
        if (!$item->userid && $item->is_optional()) {
            $labels[] = self::export_label('neutral', '', get_string('markoptional', 'mod_checklist'));
        }
        $labels[] = $this->export_mark($item);
        $labels = array_values(array_filter($labels));

        $hint = '';
        if ($this->is_automatic($item)) {
            $locked = $this->students_tick() && $this->checklist->autoupdate == CHECKLIST_AUTOUPDATE_YES;
            $hint = get_string($locked ? 'itemautolocked' : 'itemauto', 'mod_checklist');
        }

        $note = $item->userid ? trim(explode("\n", $item->displaytext, 2)[1] ?? '') : '';

        return (object)[
            'id' => (int)$item->id,
            'labels' => $labels,
            'hint' => $hint,
            'note' => $note,
            'empty' => !$labels && $hint === '' && $note === '',
        ];
    }

    /**
     * The link of an item.
     * @param checklist_item $item
     * @return stdClass|null
     */
    protected function export_link(checklist_item $item): ?stdClass {
        $url = $item->get_link_url();
        if (!$url) {
            return null;
        }
        return (object)[
            'url' => $url->out(false),
            'newwindow' => $item->get_link_type() == checklist_item::LINK_URL && $item->openlinkinnewwindow,
        ];
    }

    /**
     * The comments of an item.
     * @param checklist_item $item
     * @return stdClass
     */
    protected function export_comments(checklist_item $item): stdClass {
        $teacher = null;
        $comment = $this->checklist->teachercomments ? $item->get_comment() : null;
        if ($comment && (string)$comment->text !== '') {
            $name = $comment->commentby ? (string)$comment->get_commentby_name() : '';
            $teacher = (object)[
                'label' => $name === '' ? get_string('commentteacher', 'mod_checklist')
                    : get_string('commentfrom', 'mod_checklist', $name),
                'url' => $name === '' ? '' : $comment->get_commentby_url()->out(false),
                'text' => $comment->text,
            ];
        }

        $comment = $this->checklist->studentcomments ? $item->get_student_comment() : null;
        $text = $comment ? (string)$comment->get('text') : '';
        $own = $this->mode == self::MODE_OWN;
        return (object)[
            'teacher' => $teacher,
            'student' => $text,
            'hasstudent' => $text !== '',
            'studentlabel' => get_string($own ? 'commentyours' : 'commentstudent', 'mod_checklist'),
            // A heading is not something to do: only a comment it already has can be changed.
            'cancomment' => $own && $this->checklist->studentcomments && !$item->userid
                && (!$item->is_heading() || $text !== ''),
            'fieldlabel' => get_string('commenton', 'mod_checklist', $this->get_text($item)),
            'empty' => !$teacher && $text === '',
        ];
    }

    /**
     * One item, or a heading.
     * @param checklist_item $item
     * @param int $baseindent the indent of the items at the edge of the list
     * @return stdClass
     */
    protected function export_item(checklist_item $item, int $baseindent = 0): stdClass {
        $own = (bool)$item->userid;
        $hasbox = !$item->is_heading() && ($own || $this->students_tick());
        $markers = [
            'red' => get_string('markerred', 'mod_checklist'),
            'orange' => get_string('markerorange', 'mod_checklist'),
            'green' => get_string('markergreen', 'mod_checklist'),
            'purple' => get_string('markerpurple', 'mod_checklist'),
        ];
        $attention = $this->get_attention($item);
        $text = $this->get_text($item);

        return (object)[
            'id' => (int)$item->id,
            'text' => $text,
            'heading' => $item->is_heading(),
            'indent' => max(0, min((int)$item->indent - $baseindent, CHECKLIST_MAX_INDENT)),
            'marker' => isset($markers[$item->colour]) ? $item->colour : '',
            'markertext' => $markers[$item->colour] ?? '',
            'hasbox' => $hasbox,
            'checked' => $item->is_checked_student(),
            'disabled' => $this->mode != self::MODE_OWN
                || ($this->checklist->autoupdate == CHECKLIST_AUTOUPDATE_YES && $this->is_automatic($item)),
            'markicon' => [
                CHECKLIST_TEACHERMARK_YES => 'check', CHECKLIST_TEACHERMARK_NO => 'xmark',
            ][$item->teachermark] ?? '',
            'done' => !$item->is_heading() && $this->is_done($item),
            'left' => !$item->is_heading() && $this->is_left($item),
            'attention' => $attention,
            'attentionicon' => self::ICONS[$attention] ?? '',
            'details' => $this->export_details($item),
            'link' => $own ? null : $this->export_link($item),
            'comments' => $this->export_comments($item),
            'canedit' => $own && $this->canaddown,
            'editurl' => $own ? $this->get_url(['edititem' => $item->id], 'checklist-own')->out(false) : '',
        ];
    }

    /**
     * The address of the page.
     * @param array $params
     * @param string|null $anchor
     * @return moodle_url
     */
    protected function get_url(array $params = [], ?string $anchor = null): moodle_url {
        return new moodle_url('/mod/checklist/view.php', ['id' => $this->cmid] + $params, $anchor);
    }

    /**
     * The state of some items after a save, for the script of the page.
     * @param int[] $itemids
     * @return stdClass[] by item id: checked, done, left, attention with its icon, and details {@see self::export_details()}
     */
    public function export_states(array $itemids): array {
        $states = [];
        foreach (array_intersect_key($this->items + $this->ownitems, array_flip($itemids)) as $id => $item) {
            if ($item->is_heading()) {
                continue;
            }
            $states[$id] = (object)[
                'checked' => $item->is_checked_student(),
                'done' => $this->is_done($item),
                'left' => $this->is_left($item),
                'attention' => $this->get_attention($item),
                'attentionicon' => self::ICONS[$this->get_attention($item)] ?? '',
                'details' => $this->export_details($item),
            ];
        }
        return $states;
    }

    /**
     * The choices of which items to show.
     * @return stdClass[]
     */
    protected function export_filters(): array {
        $items = array_filter($this->items + $this->ownitems, function (checklist_item $item): bool {
            return !$item->is_heading();
        });
        $left = count(array_filter($items, [$this, 'is_left']));
        return [
            (object)[
                'value' => 'all', 'label' => get_string('all'), 'count' => count($items), 'checked' => true, 'empty' => false,
            ],
            (object)[
                'value' => 'left', 'label' => get_string('filterleft', 'mod_checklist'), 'count' => $left, 'checked' => false,
                'empty' => !$left,
            ],
            (object)[
                'value' => 'done', 'label' => get_string('filterdone', 'mod_checklist'), 'count' => count($items) - $left,
                'checked' => false, 'empty' => $left == count($items),
            ],
        ];
    }

    /**
     * The student's own items.
     * @return stdClass|null null if there are none and none can be added
     */
    protected function export_own(): ?stdClass {
        if (!$this->canaddown && !$this->ownitems) {
            return null;
        }
        $edit = null;
        if ($this->editid) {
            $item = $this->ownitems[$this->editid];
            $edit = (object)[
                'id' => (int)$item->id,
                'text' => $this->get_text($item),
                'note' => trim(explode("\n", $item->displaytext, 2)[1] ?? ''),
                'cancelurl' => $this->get_url([], 'checklist-own')->out(false),
            ];
        }
        return (object)[
            'items' => array_values(array_map(function (checklist_item $item): stdClass {
                return $this->export_item($item);
            }, $this->ownitems)),
            'hasitems' => (bool)$this->ownitems,
            'canadd' => $this->canaddown,
            'edit' => $edit,
            'focusnew' => $this->focusnew,
        ];
    }

    #[\Override]
    public function export_for_template(renderer_base $output): stdClass {
        $sections = [];
        foreach ($this->get_sections() as $section) {
            // Imported items are one step inside their heading: the list itself already says so.
            $indents = array_map(function (checklist_item $item): int {
                return (int)$item->indent;
            }, $section->items);
            $baseindent = $indents ? min($indents) : 0;
            $sections[] = (object)[
                'heading' => $section->heading ? $this->export_item($section->heading) : null,
                'items' => array_map(function (checklist_item $item) use ($baseindent): stdClass {
                    return $this->export_item($item, $baseindent);
                }, $section->items),
                'hasitems' => (bool)$section->items,
            ];
        }
        $interactive = $this->mode == self::MODE_OWN;
        $own = $this->export_own();

        return (object)[
            'cmid' => $this->cmid,
            'url' => $this->get_url()->out(false),
            'sesskey' => $interactive ? sesskey() : '',
            'interactive' => $interactive,
            'cansave' => $interactive && ($this->students_tick() || $this->ownitems),
            'preview' => $this->mode == self::MODE_PREVIEW,
            'summary' => $this->export_summary(),
            'filters' => $interactive ? $this->export_filters() : [],
            'showfilters' => $interactive && ($this->items || $this->ownitems),
            'sections' => $sections,
            'empty' => !$this->items,
            'own' => $own,
        ];
    }
}
