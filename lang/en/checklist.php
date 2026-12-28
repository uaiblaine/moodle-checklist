<?php
// This file is part of the Checklist plugin for Moodle - http://moodle.org/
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
 * Strings for component 'checklist', language 'en'
 *
 * @package   mod_checklist
 * @copyright 2021 Davo Smith
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['addcomments'] = 'Add comments';
$string['additem'] = 'Add';
$string['additemhere'] = 'Insert new item after this one';
$string['allowmodulelinks'] = 'Allow module links';
$string['anygrade'] = 'Any';
$string['anygrouping'] = 'Any grouping';
$string['autopopulate'] = 'Show course modules in checklist';
$string['autopopulate_help'] = 'Whether the checklist lists the activities and resources of the course by itself.

* **No**: the checklist holds only the items you add.
* **Current section**: adds an item for each activity or resource in the section where the checklist is.
* **Whole course**: adds an item for each activity or resource in the course sections, under a heading for each section. The general section at the top of the course is left out.

**When to use each one**

* You write your own list of tasks: **No**.
* The checklist follows one topic or week: **Current section**.
* The checklist follows the student through the whole course: **Whole course**.

**Example**: with **Current section**, an assignment you add to that section later shows up in the checklist the next time the checklist is opened.

* Labels and the checklist itself are not listed.
* The list follows the course: renamed, moved, hidden and deleted activities are updated in the checklist.
* To leave an activity out, hide its item on the "Edit checklist" page.
* To remove the added items, choose **No**, save, and then use "Remove course module items" on the "Edit checklist" page.';
$string['autoupdate'] = 'Check-off when modules complete';
$string['autoupdate2'] = 'Check-off when courses or modules complete';
$string['autoupdate2_help'] = 'Whether completing an activity or a course marks its item in the checklist.

* **No**: nothing is marked automatically.
* **Yes, cannot override**: the item is marked automatically and that mark cannot be changed by hand.
* **Yes, can override**: the item is marked automatically and can still be marked or unmarked by hand.

**When to use each one**

* Students tick everything themselves: **No**.
* The checklist must show only what was really done: **Yes, cannot override**.
* Some work happens outside Moodle, or you want to correct marks: **Yes, can override**.

**Example**: with **Yes, cannot override**, an item linked to the course "Workplace safety" is marked when the student completes that course, and the student cannot tick it before that.

* The mark given is the student\'s. With "Updates by" set to "Teacher only", it is the teacher\'s.
* When an activity has completion tracking, its item follows that completion. A failed grade does not count. A student mark is removed if the completion is removed, a teacher mark stays.
* Without completion tracking, an action in the activity marks the item, such as viewing a resource, submitting an assignment or a quiz attempt, or posting in a forum.
* Items are linked to activities by "Show course modules in checklist".
* An item linked to a course is marked when that course is completed, if the course has completion tracking. The mark is not removed automatically.';
$string['autoupdate_help'] = 'Whether completing an activity marks its item in the checklist.

* **No**: nothing is marked automatically.
* **Yes, cannot override**: the item is marked automatically and that mark cannot be changed by hand.
* **Yes, can override**: the item is marked automatically and can still be marked or unmarked by hand.

**When to use each one**

* Students tick everything themselves: **No**.
* The checklist must show only what was really done: **Yes, cannot override**.
* Some work happens outside Moodle, or you want to correct marks: **Yes, can override**.

**Example**: with **Yes, cannot override**, the item "Quiz 1" is marked when the student submits the quiz, and the student cannot tick it before that.

* The mark given is the student\'s. With "Updates by" set to "Teacher only", it is the teacher\'s.
* When an activity has completion tracking, its item follows that completion. A failed grade does not count. A student mark is removed if the completion is removed, a teacher mark stays.
* Without completion tracking, an action in the activity marks the item, such as viewing a resource, submitting an assignment or a quiz attempt, or posting in a forum.
* Only items added by "Show course modules in checklist" are linked to activities, so this setting is off while that one is "No".';
$string['autoupdatenote'] = 'It is the \'student\' mark that is automatically updated - no updates will be displayed for \'Teacher only\' checklists';
$string['autoupdatewarning_both'] = 'There are items on this list that will be automatically updated (as students complete the related activity). However, as this is a \'student and teacher\' checklist the progress bars will not update until a teacher agrees the marks given.';
$string['autoupdatewarning_student'] = 'There are items on this list that will be automatically updated (as students complete the related activity).';
$string['autoupdatewarning_teacher'] = 'There are items on this list that will be automatically updated (as students complete the related activity).';
$string['calendardescription'] = 'This event was added by the checklist: {$a}';
$string['canceledititem'] = 'Cancel';
$string['changetextcolour'] = 'Next text colour';
$string['checkeditemsdeleted'] = 'Checked items deleted';
$string['checklist'] = 'checklist';
$string['checklist:addinstance'] = 'Add a new checklist';
$string['checklist:edit'] = 'Create and edit checklists';
$string['checklist:emailoncomplete'] = 'Receive completion emails';
$string['checklist:preview'] = 'Preview a checklist';
$string['checklist:updatelocked'] = 'Update locked checklist marks';
$string['checklist:updateother'] = 'Update students\' checklist marks';
$string['checklist:updateown'] = 'Update your checklist marks';
$string['checklist:viewmenteereports'] = 'View mentee progress (only)';
$string['checklist:viewreports'] = 'View students\' progress';
$string['checklistautoupdate'] = 'Allow checklists to automatically update';
$string['checklistfor'] = 'Checklist for';
$string['checklistintro'] = 'Introduction';
$string['checklistsettings'] = 'Settings';
$string['checks'] = 'Check marks';
$string['choosecourse'] = 'Choose course...';
$string['commentautosave'] = 'Saved when you leave this field';
$string['commentfrom'] = 'Comment from {$a}';
$string['commenton'] = 'Comment on {$a}';
$string['comments'] = 'Comments';
$string['commentsaved'] = 'Comment saved';
$string['commentstudent'] = 'Student\'s comment';
$string['commentteacher'] = 'Teacher\'s comment';
$string['commentyours'] = 'Your comment';
$string['completiondetail:items'] = 'Check-off items: {$a}';
$string['completiondetail:percent'] = 'Check-off items: {$a}%';
$string['completionpercent'] = 'Amount of items that should be checked-off:';
$string['completionpercentgroup'] = 'Require checked-off';
$string['completionpercentgroup_help'] = 'The student completes this activity only after enough checklist items are marked.

* **Percent of items**: the number is the share of the items that must be marked, from 1 to 100.
* **Items**: the number is how many items must be marked.

**When to use each one**

* The list may grow or shrink, as when it lists the course activities: **Percent of items**.
* The list is fixed and a set number of tasks is enough: **Items**.

**Example**: with 80 and **Percent of items**, a checklist with 10 required items needs 8 of them marked.

* Only required items count. Optional items, headings and hidden items do not.
* With "Updates by" set to "Student only", the student\'s marks count. Otherwise only the teacher\'s "Yes" marks count.
* With **Items**, a number higher than the number of required items can never be reached.';
$string['configchecklistautoupdate'] = 'Before allowing this you must make a few changes to the core Moodle code, please see mod/checklist/README.txt for details';
$string['confirmdeleteitem'] = 'Are you sure you want to permanently delete this checklist item?';
$string['deleteitem'] = 'Delete this item';
$string['duedatesoncalendar'] = 'Add due dates to calendar';
$string['duelate'] = 'Late · was due {$a}';
$string['duelateshort'] = 'Late · {$a}';
$string['dueon'] = 'Due {$a}';
$string['duesoon'] = 'Due soon · {$a}';
$string['duetoday'] = 'Due today';
$string['edit'] = 'Edit checklist';
$string['editchecks'] = 'Edit checks';
$string['editdatesstart'] = 'Edit dates';
$string['editdatesstop'] = 'Stop editing dates';
$string['edititem'] = 'Edit this item';
$string['emailoncomplete'] = 'Email when checklist is complete:';
$string['emailoncomplete_help'] = 'Who receives an email when a student completes the checklist.

* **No**: no email is sent.
* **Student only**: the student who completed it.
* **Teacher only**: the teachers who have the capability "Receive completion emails" in this checklist, by default teachers and non-editing teachers.
* **Student and teacher**: both.

**When to use each one**

* Nobody needs to act when a student finishes: **No**.
* The student should have a confirmation: **Student only**.
* A teacher has a next step, such as issuing a document: **Teacher only**.
* Both of the above: **Student and teacher**.

**Example**: with **Teacher only** in a course with separate groups, the teachers of the student\'s group are told when the student marks the last required item.

* The checklist is complete when all its required items are marked: by the student when "Updates by" is "Student only", otherwise with the teacher\'s "Yes".
* The percentage or number set in the completion conditions of the activity is not used here.';
$string['emailoncompletebody'] = 'User {$a->user} has completed checklist \'{$a->checklist}\' in the course \'{$a->coursename}\'
View the checklist here:';
$string['emailoncompletebodyown'] = 'You have completed checklist \'{$a->checklist}\' in the course \'{$a->coursename}\'
View the checklist here:';
$string['emailoncompletesubject'] = 'User {$a->user} has completed checklist \'{$a->checklist}\'';
$string['emailoncompletesubjectown'] = 'You have completed checklist \'{$a->checklist}\'';
$string['enterurl'] = 'Enter URL...';
$string['errorchecklistitemnotvalid'] = 'Checklist item id does not belong to this course module!';
$string['eventchecklistcomplete'] = 'Checklist complete';
$string['eventchecklistupdated'] = 'Checklist updated';
$string['eventeditpageviewed'] = 'Edit page viewed';
$string['eventreportviewed'] = 'Report viewed';
$string['eventstudentchecksupdated'] = 'Student checks updated';
$string['eventteacherchecksupdated'] = 'Teacher checks updated';
$string['export'] = 'Export items';
$string['filterdone'] = 'Done';
$string['filterlabel'] = 'Items to show';
$string['filterleft'] = 'To do';
$string['forceupdate'] = 'Update checks for all automatic items';
$string['gradetocomplete'] = 'Grade to complete:';
$string['grouping'] = 'Visible to grouping';
$string['guestsno'] = 'You do not have permission to view this checklist';
$string['headingitem'] = 'This item is a heading - it will not have a checkbox beside it';
$string['import'] = 'Import items';
$string['importfile'] = 'Choose file to import';
$string['importfromcourse'] = 'Whole course';
$string['importfromsection'] = 'Current section';
$string['indentitem'] = 'Indent item';
$string['invalidaction'] = 'Invalid action';
$string['itemauto'] = 'Ticked for you when you complete it';
$string['itemautolocked'] = 'Ticked for you when you complete it. You cannot tick it yourself.';
$string['itemcomplete'] = 'Completed';
$string['items'] = 'Checklist items';
$string['itemstype'] = 'Items';
$string['linkcourses'] = 'Allow linking items to courses';
$string['linkcourses_desc'] = 'When enabled, checklist items can be linked to courses within Moodle - being marked as complete when the associated course is completed. Enabling this may have some performance implications when editing checklist items on sites with a large number of courses.';
$string['linkto'] = 'Link to';
$string['linktocourse'] = 'Course associated with this item';
$string['linktomodule'] = 'Activity associated with this item';
$string['linktourl'] = 'Link associated with this item';
$string['lockteachermarks'] = 'Lock teacher marks';
$string['lockteachermarks_help'] = 'Whether a teacher can still change a "Yes" mark after saving it.

* **No**: teachers can change any mark at any time.
* **Yes**: a saved "Yes" mark is locked. Only people with the capability "Update locked checklist marks" can change it, by default teachers with editing rights and managers.

**When to use each one**

* Marks are reviewed and corrected along the course: **No**.
* A "Yes" is a sign-off, such as for a practical skill seen by the teacher: **Yes**.

**Example**: with **Yes**, a non-editing teacher who saves "Yes" for "Demonstrates hand washing" cannot take it back.

* This setting has no effect when "Updates by" is "Student only".';
$string['lockteachermarkswarning'] = 'Note: Once you have saved these marks, you will be unable to change any \'Yes\' marks';
$string['markconfirmed'] = 'Confirmed';
$string['markconfirmedby'] = 'Confirmed by {$a}';
$string['markergreen'] = 'Marked in green';
$string['markerorange'] = 'Marked in orange';
$string['markerpurple'] = 'Marked in teal';
$string['markerred'] = 'Marked in red';
$string['marknotconfirmed'] = 'Not confirmed';
$string['marknotconfirmedby'] = 'Not confirmed by {$a}';
$string['markoptional'] = 'Optional';
$string['markpending'] = 'Not marked yet';
$string['markwaiting'] = 'Waiting for the teacher';
$string['missinguser'] = 'User does not exist';
$string['modulename'] = 'Checklist';
$string['modulename_help'] = '###### Key features
- Create checklists, to-do lists, or task lists for students
- Monitor student progress as they tick off items
- Indent items and mark them as optional
- Students can add private items and notes to their checklist
- Display progress visually with a progress bar and export to gradebook

###### Ways to use it
- Organize course tasks and track completion
- Help students manage assignments and deadlines
- Add optional tasks for extra credit or enrichment
- Import course activities and auto-check as completed
- Use comments and notes for personalized feedback
';
$string['modulename_link'] = 'mod/checklist/view';
$string['modulename_summary'] = 'A checklist / todo list / task list activity for students to work through';
$string['modulenameplural'] = 'Checklists';
$string['moveitemdown'] = 'Move item down';
$string['moveitemup'] = 'Move item up';
$string['nextitem'] = 'Next';
$string['noitems'] = 'No items in the checklist';
$string['onlyenrolled'] = 'Only active users';
$string['onlyenrolleddesc'] = 'When selected, only users with active enrolments are shown in checklists (deselect to return to the old behaviour)';
$string['openitem'] = 'Open';
$string['openlinkinnewwindow'] = 'Open in new window?';
$string['optionalhide'] = 'Hide optional items';
$string['optionalitem'] = 'This item is optional';
$string['optionalshow'] = 'Show optional items';
$string['or'] = 'OR';
$string['ownitemaddnote'] = 'Add a note';
$string['ownitemnew'] = 'Add an item for yourself';
$string['ownitemnote'] = 'Note';
$string['ownitems'] = 'My items';
$string['ownitems_desc'] = 'Only you see these items. They do not count towards your progress.';
$string['ownitemtext'] = 'Item';
$string['percent'] = 'Percent of items';
$string['percentcomplete'] = 'Required items';
$string['percentcompleteall'] = 'All items';
$string['pluginadministration'] = 'Checklist administration';
$string['pluginname'] = 'Checklist';
$string['preview'] = 'Preview';
$string['previewnotice'] = 'This is what a student sees before starting. Nothing can be ticked here.';
$string['privacy:metadata:checklist_check'] = 'Information about which checklist items have been checked off by the user (or checked off by a teacher for the user) on a given checklist';
$string['privacy:metadata:checklist_check:item'] = 'The ID of the checklist item that has been checked-off';
$string['privacy:metadata:checklist_check:teacherid'] = 'The ID of the teacher who last updated the status of this item';
$string['privacy:metadata:checklist_check:teachermark'] = 'The status allocated to this item, for the user, by a teacher';
$string['privacy:metadata:checklist_check:teachertimestamp'] = 'The time when the teacher last allocated a status to this item';
$string['privacy:metadata:checklist_check:userid'] = 'The ID of the user who has checked-off the item (or, if marked by a teacher, the user it was checked-off for)';
$string['privacy:metadata:checklist_check:usertimestamp'] = 'The time when the user last checked-off the item (0 if the item is currently unchecked)';
$string['privacy:metadata:checklist_comment'] = 'Information about comments that have been made by a teacher about the user\'s progress on a given checklist';
$string['privacy:metadata:checklist_comment:commentby'] = 'The ID of the user (teacher) that made this comment';
$string['privacy:metadata:checklist_comment:itemid'] = 'The ID of the checklist item that the comment relates to';
$string['privacy:metadata:checklist_comment:text'] = 'The text of the comment';
$string['privacy:metadata:checklist_comment:userid'] = 'The ID of the user (student) that this comment relates to';
$string['privacy:metadata:checklist_comment_student'] = 'Comments that have been made by a student on a given checklist';
$string['privacy:metadata:checklist_comment_student:itemid'] = 'The ID of the checklist item that the comment relates to';
$string['privacy:metadata:checklist_comment_student:text'] = 'The text of the comment';
$string['privacy:metadata:checklist_comment_student:timecreated'] = 'The time when the comment was first made';
$string['privacy:metadata:checklist_comment_student:timemodified'] = 'The time when the comment was last changed';
$string['privacy:metadata:checklist_comment_student:usermodified'] = 'The ID of the user (student) that made this comment';
$string['privacy:metadata:checklist_comp_notification'] = 'Track which users have already completed all the items on their checklist, so that emails are not sent out again';
$string['privacy:metadata:checklist_comp_notification:checklistid'] = 'The ID of the checklist';
$string['privacy:metadata:checklist_comp_notification:iscomplete'] = '1 completed and 0 not completed';
$string['privacy:metadata:checklist_comp_notification:timenotified'] = 'The time when an email was last sent about the user completing the checklist';
$string['privacy:metadata:checklist_comp_notification:userid'] = 'The ID of the user who completed the checklist';
$string['privacy:metadata:checklist_item'] = 'Information about private items the user has added to the given checklist';
$string['privacy:metadata:checklist_item:checklist'] = 'The ID of the checklist this private item was added to';
$string['privacy:metadata:checklist_item:displaytext'] = 'The text of the private checklist item';
$string['privacy:metadata:checklist_item:userid'] = 'The ID of the user who created this private item (0 for items that are created by a teacher and shown to all users)';
$string['progress'] = 'Progress';
$string['progresscount'] = '{$a->done} of {$a->total}';
$string['progressoptional'] = 'Optional items: {$a->done} of {$a->total}';
$string['progressoptionalconfirmed'] = '{$a->done} of {$a->total} optional items confirmed';
$string['progressoptionaldone'] = '{$a->done} of {$a->total} optional items done';
$string['progressrequiredconfirmed'] = '{$a->done} of {$a->total} required items confirmed';
$string['progressrequireddone'] = '{$a->done} of {$a->total} required items done';
$string['progresswaiting'] = '{$a} waiting for the teacher';
$string['progressyourpart'] = 'You have done your part. Your teacher still has to confirm it.';
$string['removeauto'] = 'Remove course module items';
$string['report'] = 'View progress';
$string['reporttablesummary'] = 'Table showing the items on the checklist that each student has completed';
$string['requireditem'] = 'This item is required - it must be completed';
$string['resetchecklistprogress'] = 'Reset checklist progress and user items';
$string['savechecks'] = 'Save';
$string['showcolorchooser'] = 'Display color chooser';
$string['showcolorchooserdesc'] = 'Displays the color chooser of the list elements in edit.php';
$string['showfulldetails'] = 'Show full details';
$string['showhidechecked'] = 'Show/hide selected items';
$string['showprogressbars'] = 'Show progress bars';
$string['student_comment_created'] = 'Student comment created';
$string['student_comment_updated'] = 'Student comment updated';
$string['student_comment_updated_desc'] = 'The user with id {$a->userid} has updated a comment in the checklist with course module id {$a->cmid} to have text \'{$a->commenttext}\'';
$string['studentcomments'] = 'User can add their own comments to checklist items';
$string['teacheralongsidecheck'] = 'Student and teacher';
$string['teachercomments'] = 'Teachers can add comments';
$string['teacherdate'] = 'Date a teacher last updated this item';
$string['teacheredit'] = 'Updates by';
$string['teacherid'] = 'The teacher who last updated this mark';
$string['teachermarkno'] = 'Teacher states that you have NOT completed this';
$string['teachermarkundecided'] = 'Teacher has not yet marked this';
$string['teachermarkyes'] = 'Teacher states that you have completed this';
$string['teachernoteditcheck'] = 'Student only';
$string['teacheroverwritecheck'] = 'Teacher only';
$string['theme'] = 'Checklist display theme';
$string['ticksautosave'] = 'Your ticks are saved as you make them';
$string['ticksnotsaved'] = 'Not saved. Check your connection and tick it again.';
$string['tickssaved'] = 'Saved at {$a}';
$string['togglecolumn'] = 'Toggle column';
$string['toggledates'] = 'Toggle names & dates';
$string['togglerow'] = 'Toggle Row';
$string['unindentitem'] = 'Unindent item';
$string['updatecompletescore'] = 'Save completion grades';
$string['updateitem'] = 'Update';
$string['userdate'] = 'Date the user last updated this item';
$string['useritemsallowed'] = 'User can add their own items';
$string['useritemsdeleted'] = 'User items deleted';
$string['view'] = 'View checklist';
$string['viewall'] = 'View all students';
$string['viewallcancel'] = 'Cancel';
$string['viewallsave'] = 'Save';
$string['viewsinglereport'] = 'View progress for this user';
$string['viewsingleupdate'] = 'Update progress for this user';
$string['yesnooverride'] = 'Yes, cannot override';
$string['yesoverride'] = 'Yes, can override';
