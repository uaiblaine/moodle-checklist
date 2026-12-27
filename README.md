# Checklist (mod_checklist)

An activity module in which a teacher writes a list of tasks and students work through it, ticking
items off. Teachers can follow each student's progress, mark items themselves, and comment on them.

This is a fork of [davosmith/moodle-checklist](https://github.com/davosmith/moodle-checklist) by
Davo Smith, kept for **Moodle 5.3 only**. See [Credits](#credits).

## What it does

- A checklist per activity. Items can be indented, coloured, marked optional or turned into headings,
  given a due date (optionally shown on the course calendar), limited to a grouping, or linked to an
  activity, a URL or (if the administrator allows it) a course.
- The list can fill itself with the activities of the current section or of the whole course
  (*Show course modules in checklist*), and can check items off when the linked activity or course is
  completed. Where an activity has completion tracking, completion decides; otherwise an event of that
  activity (for example a submission or a view) does. Only the student's mark is updated, except on a
  teacher-only checklist, where the teacher mark is.
- Marking by students, by teachers or by both. Teacher marks can be locked once saved as "Yes".
- Students can add private items and notes to their own list (when the activity allows it) and can
  comment on items (when the activity allows it). Teachers can comment on a student's items.
- Progress bars for required items and for all items, a progress report with every student, a
  grade in the gradebook (a maximum grade of 0 removes the grade item), completion by percentage or by
  number of items checked off, and an email when a checklist is completed (to the student, the
  teachers or both).
- Import and export of the items as CSV, backup and restore, course reset.

## Activity settings

Name and introduction; *User can add their own items*; *User can add their own comments to checklist
items*; *Updates by* (student only, teacher only, student and teacher); *Add due dates to calendar*;
*Teachers can add comments*; *Maximum grade*; *Email when checklist is complete*; *Show course modules
in checklist*; *Check-off when modules complete* (with or without override); *Lock teacher marks*; and
the *Require checked-off* completion rule (percent of items or number of items).

## Site settings

*Site administration > Plugins > Activity modules > Checklist*:

| Setting | Default | What it does |
|---|---|---|
| `mod_checklist/linkcourses` (*Allow linking items to courses*) | off | Items can be linked to courses and are checked off on course completion. May be slow when editing on sites with many courses. |
| `mod_checklist/onlyenrolled` (*Only active users*) | on | Reports and grades cover only users with an active enrolment; off, they cover everybody who has `mod/checklist:updateown`. |
| `mod_checklist/showcolorchooser` (*Display color chooser*) | on | Shows the colour button on the edit page. |

## Groups and groupings

- **Groupings:** an item can be limited to one grouping. Only members of a group in that grouping see
  it, and it counts towards their progress and grade only.
- **Groups:** the report has the activity's group menu. In separate groups mode a teacher without
  *Access all groups* sees only the students of their own groups.
- With a group mode set, the completion email goes to the teachers who hold the capability in the
  student's groups; if the student is in no group, to those who can access all groups.

## Capabilities

| Capability | Allows | Given by default to |
|---|---|---|
| `mod/checklist:addinstance` | Adding a checklist to a course | editing teacher, manager |
| `mod/checklist:updateown` | Ticking your own checklist (students) | student |
| `mod/checklist:updateother` | Marking another user's checklist | non-editing teacher, editing teacher, manager |
| `mod/checklist:updatelocked` | Changing locked teacher marks | editing teacher, manager |
| `mod/checklist:preview` | Previewing a checklist | non-editing teacher, editing teacher, manager |
| `mod/checklist:viewreports` | Seeing students' progress | non-editing teacher, editing teacher, manager |
| `mod/checklist:viewmenteereports` | Seeing the progress of your mentees only (users in whose user context you hold a role) | nobody |
| `mod/checklist:edit` | Creating and editing the items, import and export | editing teacher, manager |
| `mod/checklist:emailoncomplete` | Receiving the completion email | non-editing teacher, editing teacher |

## Data the plugin keeps

| Table | What it holds |
|---|---|
| `checklist` | One row per activity: name, introduction and settings. |
| `checklist_item` | The items. A teacher's item has no user; a private item holds the id of the student who wrote it and the text. |
| `checklist_check` | Per user and item: the student's tick and its time, the teacher mark, its time and the teacher who set it. |
| `checklist_comment` | A teacher's comment on one user's item, with the teacher's id. |
| `checklist_comment_student` | A student's comment on an item, with its times. |
| `checklist_comp_notification` | Per user and checklist: whether it was complete at the last calculation and when a completion email was sent. |

Rows are kept until the activity or course is deleted, the course is reset (*Reset checklist progress
and user items*) or a privacy request removes them; the plugin has no scheduled clean-up. The plugin also writes grades to the gradebook, events to the
log and, for due dates, events to the course calendar.

### Privacy

The plugin implements Moodle's Privacy API: it declares the five tables above that hold personal data
and supports the export and deletion of a user's data. A student's export has their items, ticks,
marks, comments (their own and their teachers') and when they were last told that the list was
complete. A teacher's export has the marks and comments they gave. When a teacher's data is deleted,
those marks and comments stay on the student's list without the teacher's name.

## Web services and AJAX

| Function | Used by | Purpose |
|---|---|---|
| `mod_checklist_update_item_state` | Web AJAX and the Moodle App (official mobile service) | Tick or untick one of your own items. |
| `mod_checklist_update_student_comment` | Web AJAX | Save your comment on an item. |

The web page also saves ticks through the plugin's own AJAX script, `updatechecks.php`. Both require
`mod/checklist:updateown`. The plugin makes no request to any external service.

## Moodle App

The app shows the checklist inside the course, with the progress bars, due dates, links, teacher marks
and comments, and lets students tick items. Adding private items, writing comments, teacher marking,
editing and the reports are web only. The app needs the site's mobile services enabled.

## Installation

1. Copy the plugin into the `mod/checklist` directory of the site (under `public/` on Moodle 5.3), or
   install its zip from *Site administration > Plugins > Install plugins*.
2. Log in as an administrator and complete the upgrade (*Site administration > Notifications*).

Grade recalculation after items are edited runs in an ad hoc task, so cron must be running. There are
no other post-install steps and no dependencies.

Upstream's companion plugins, the [checklist block](https://moodle.org/plugins/block_checklist) and the
[checklist grade export](https://moodle.org/plugins/gradeexport_checklist), are separate and optional;
this fork has not been tested with them.

## Using it

1. Turn editing on in a course and add a *Checklist* activity.
2. Add items on the edit page: type the text and press *Add*; use the icons to toggle an item between
   required, optional and heading, edit it, indent it, move it, delete it or insert one below it.
3. *Preview* shows the students' view; *View progress* shows how they are doing.
4. To mark a student's list, open *View progress*, click the magnifying glass beside the name, choose
   Yes or No for each item and save. *Add comments* opens the comment boxes.

If automatic updates do not tick items, check that the checklist is not teacher only when you expect the
student mark to change.

## Credits

Checklist is written by **Davo Smith** (moodle@davosmith.co.uk), with custom development enquiries to
[Synergy Learning](http://www.synergy-learning.com). The change history up to the fork point is in
[upstream's README](https://github.com/davosmith/moodle-checklist/blob/master/README.txt) and git log.
Upstream thanks, and so does this fork:

- Julia M Jenkins (AJAX script definition)
- Aaron Wells (iOS display issues)
- Luca Bösch (icon fix)
- Andrew Hancox ("checklist updated" event)
- Dani and Pau from Moodle HQ (Moodle App support, started at the Global Moodle Moot)
- opitz (completion rules on Moodle 4.3)
- alexmorrisnz (AMD conversion, several checklists on a page)
- wiktorwandochowicz (group selector)
- Kristian (student comments)
- Peter Mayer (setting to disable the colour picker)
- Stefan Topfstedt ("open link in new window")
- Tony Butler (showing and hiding several items at once, PostgreSQL compatibility)
- Syxton (hiding checklists from "My home", report headings)
- Simon Bertoli (toggle row and column buttons in the report)
- Andriy Semenets (completion emails, Russian and Ukrainian translations)
- Longfei Yu (completion email bug report and fix)
- Luiggi Sansonetti (French translation)

## License

GNU GPL v3 or later; see [LICENSE](LICENSE).
