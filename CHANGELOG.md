# Changelog

All notable changes of this fork are documented in this file. Upstream
([davosmith/moodle-checklist](https://github.com/davosmith/moodle-checklist)) keeps its history in
its README and git log.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## Unreleased

Fork of upstream `master` at 776907f (version 2026092500, release 4.1.0.9).

### Added

- CI through the moodle-an-hochschulen reusable workflow (`uaiblaine/moodle-workflows`), one job for
  Moodle 5.3, replacing upstream's own workflow.
- `LICENSE`, `.gitattributes` release hygiene, `.gitignore`, `phpcs.xml`, `.phpcsignore` and
  `.moodle-plugin-ci.yml` (upstream's Mustache lint exception for the Moodle App templates).
- `README.md`, replacing `README.txt`.
- `tests/marketplace_readiness_test.php` (plugins directory rules), and tests and mutation gates for
  every rule below.
- `lang/pt_br`.
- On the student's page: a panel with the progress by section and the next item to do, a filter (*All*,
  *To do*, *Done*), who confirmed or refused each item, and what still waits for the teacher.
- Unique index on `checklist_check` (`item`, `userid`), with an upgrade step that first merges the
  checks recorded twice (the latest tick and the latest teacher mark are kept), and indexes for the
  privacy queries.

### Changed

- Moodle 5.3 only: `$plugin->requires = 2026100500`, `$plugin->supported = [503, 503]`.
- Items can be linked to a visible course only by a user who can enter it and may see its completion
  report (`report/completion:view`). A link that is already there stays when the item is edited.
- The help texts of the settings say what each option does, when to use it, and give an example.
- The web services use the `core_external` classes and validate their parameters and context.
- The text inputs of the list and edit pages carry `form-control`; the branches for Moodle below 5.0
  in the renderer methods touched are gone.
- Every selector of `styles.css` is scoped to the plugin, through `:where()`, so their specificity is
  unchanged. The renderer adds the `mod_checklist` class to the list, the edit list and the external
  progress bar, which is now wrapped in a `div`.

- The student's page is redesigned, for desktop, phone and dark mode, with the colours of the theme. It
  serves the teacher's preview and the activity report too. The teacher's pages keep the old look.
  - The progress counts the required items; the optional ones are a line of text. The bar has one part per
    section when the list has two to five sections with required items.
  - The text colours of the items are a named mark after the text, which keeps a readable colour.
  - Items that are late, refused by a teacher or due soon stand out by a bar, a step in, an icon, a word and
    a light ground, so that nobody depends on telling colours apart.
  - The student's own items are together at the end of the list, with a field to add one always there;
    before, each was below the item it was added to, and hidden with it.
  - The comment field opens from a button, instead of being open on every item and heading.
  - A tick that could not be saved is taken back, and the item says so. A tick made while the page is
    still loading is saved too.
  - After adding, changing or deleting an own item, reloading the page no longer repeats it.
  - The page works without JavaScript, except comments, the filter and deleting from the list.
- `updatechecks.php` answers in JSON, with the new state of the items and the progress.
- An item is late after its day, not during it, on every page and in the Moodle App.

### Removed

- The scripts `mod_checklist/update_checklist` and `mod_checklist/student_comment`, replaced by
  `mod_checklist/student_page`.
- The site settings `showmymoodle`, `showcompletemymoodle` and `showupdateablemymoodle`, their
  strings and `checklist_print_overview()`: Moodle no longer calls it.

### Fixed

- When only teachers mark, a student can tick their own items on the page, as the web services already let
  them.
- The student's page no longer changes a shared item for somebody who may also edit the checklist.
- The names of the completion email capability in the help text and a typo in a setting description.
- Three wrong code comments.
- **Privacy:** comments made by students, completion notifications, and the marks and comments a
  teacher made are now found, exported and deleted. A deleted teacher's marks and comments stay on the
  student's list without their author. Deleting the users of a checklist with no items no longer fails.
- Comments are deleted with their item, and student comments by the course reset. The upgrade removes
  the ones already left behind.
- Editing an item no longer drops its link to a course that is hidden or that the editor cannot link
  to, which also cleared the ticks of every student.
- A deleted linked course no longer breaks the student page, the report and the saving of marks.
- The *linkcourses* setting is respected by the CSV import and when a course is completed.
- Items limited to a grouping, and hidden items, are treated the same everywhere: the Moodle App no
  longer shows them, nobody can tick, mark or comment on them, and they have no calendar event (the
  upgrade removes the existing ones).
- Students cannot store a tick when only teachers mark. Saving the list without JavaScript no longer
  unticks items it did not show.
- Grades and completion follow when a student's last ticked item is deleted or hidden.
- *Save and next* shows the next student with their own groupings.
- Backup, restore and duplication keep the grouping of an item and the completion notifications, so a
  restore neither shows limited items to everybody nor sends completion emails again. A restored item
  is linked to a course only under the rule of the form.
- Completion emails reach the teachers who can access all groups when the student is in no group, and
  no longer go to suspended users.
- A completed activity that becomes incomplete no longer erases who gave the teacher mark.
- In the Moodle App, the text of items and comments is passed as data, never as template code.
- The report shows between 1 and 100 students a page, and the session key is no longer sent in the
  address when ticks are saved.
- The completion rule is saved from the default activity completion page.
