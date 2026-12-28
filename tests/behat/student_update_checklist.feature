@mod @mod_checklist @checklist
Feature: A student can update their progress in a checklist

  Background:
    Given the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "users" exist:
      | username | firstname | lastname | email            |
      | teacher1 | Teacher   | 1        | teacher1@asd.com |
      | student1 | Student   | 1        | student1@asd.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following "activities" exist:
      | activity  | course | name           | intro               | teacheredit | useritemsallowed |
      | checklist | C1     | Test checklist | This is a checklist | 0           | 1                |
    And the following items exist in checklist "Test checklist":
      | text                      | required |
      | Checklist required item 1 | required |
      | Checklist required item 2 | required |
      | Checklist required item 3 | required |
      | Checklist optional item 4 | optional |
      | Checklist optional item 5 | optional |

  @javascript
  Scenario: When a student ticks/unticks items on a checklist their progress is updated
    When I am on the "Test checklist" "checklist activity" page logged in as "student1"
    Then I should see "0 of 3 required items done" in the "[data-region='summary']" "css_element"
    And I should see "Optional items: 0 of 2" in the "[data-region='summary']" "css_element"
    And I should see "Checklist required item 1" in the "[data-region='summary']" "css_element"
    When I click on "Checklist required item 1" "checkbox"
    Then I should see "1 of 3 required items done" in the "[data-region='summary']" "css_element"
    And I should see "33%" in the "[data-region='summary']" "css_element"
    And I should see "Checklist required item 2" in the "[data-region='summary']" "css_element"
    And I should see "Saved at"
    # The text of an item ticks it as well.
    When I click on "Checklist required item 3" "text" in the "Checklist required item 3" "list_item"
    Then I should see "2 of 3 required items done" in the "[data-region='summary']" "css_element"
    When I click on "Checklist required item 1" "checkbox"
    Then I should see "1 of 3 required items done" in the "[data-region='summary']" "css_element"
    When I click on "Checklist optional item 4" "checkbox"
    Then I should see "Optional items: 1 of 2" in the "[data-region='summary']" "css_element"
    And I should see "1 of 3 required items done" in the "[data-region='summary']" "css_element"

  @javascript
  Scenario: When a student updates their progress and then returns to the page their progress is remembered
    Given I am on the "Test checklist" "checklist activity" page logged in as "student1"
    When I click on "Checklist required item 1" "checkbox"
    And I click on "Checklist required item 3" "checkbox"
    And I click on "Checklist optional item 4" "checkbox"
    And I am on the "Test checklist" "checklist activity" page
    Then the following fields match these values:
      | Checklist required item 1 | 1 |
      | Checklist required item 2 | 0 |
      | Checklist required item 3 | 1 |
      | Checklist optional item 4 | 1 |
      | Checklist optional item 5 | 0 |
    And I should see "2 of 3 required items done"

  Scenario: A student saves their progress with a button when the browser runs no scripts
    Given I am on the "Test checklist" "checklist activity" page logged in as "student1"
    When I set the field "Checklist required item 2" to "1"
    And I press "Save"
    Then I should see "1 of 3 required items done"
    And the field "Checklist required item 2" matches value "1"

  @javascript
  Scenario: A tick that cannot be saved is taken back and the student is told
    Given I am on the "Test checklist" "checklist activity" page logged in as "student1"
    And the connection is lost on the checklist page
    When I click on "Checklist required item 1" "checkbox"
    Then I should see "Not saved" in the "Checklist required item 1" "list_item"
    And the field "Checklist required item 1" matches value "0"
    And I should see "0 of 3 required items done"
    And I should not see "Not saved" in the "Checklist required item 2" "list_item"

  @javascript
  Scenario: A student filters the items
    Given the following items are checked off in checklist "Test checklist" for user "student1":
      | itemtext                  | studentmark |
      | Checklist required item 2 | yes         |
    And I am on the "Test checklist" "checklist activity" page logged in as "student1"
    When I click on "To do" "button"
    Then "Checklist required item 1" "checkbox" should be visible
    And "Checklist required item 2" "checkbox" should not be visible
    # A ticked item stays until a filter is chosen again.
    When I click on "Checklist required item 1" "checkbox"
    Then I should see "2 of 3 required items done"
    And "Checklist required item 1" "checkbox" should be visible
    When I click on "Done" "button"
    Then "Checklist required item 1" "checkbox" should be visible
    And "Checklist required item 2" "checkbox" should be visible
    And "Checklist required item 3" "checkbox" should not be visible

  @javascript
  Scenario: When a student updates their progress then the teacher can see that progress
    Given I am on the "Test checklist" "checklist activity" page logged in as "student1"
    When I click on "Checklist required item 1" "checkbox"
    And I click on "Checklist required item 3" "checkbox"
    And I click on "Checklist optional item 4" "checkbox"
    And I log out
    And I am on the "Test checklist" "checklist activity" page logged in as "teacher1"
    When I follow "View progress"
    Then ".level0-checked.c1" "css_element" should exist in the "Student 1" "table_row"
    And ".level0-checked.c3" "css_element" should exist in the "Student 1" "table_row"
    And ".level0-checked.c4" "css_element" should exist in the "Student 1" "table_row"
    And ".level0-checked.c2" "css_element" should not exist in the "Student 1" "table_row"
    And ".level0-checked.c5" "css_element" should not exist in the "Student 1" "table_row"

  @javascript
  Scenario: Checklists can mark themselves as complete.
    Given I log in as "admin"
    And I set the following administration settings values:
      | enablecompletion | 1 |
    And I log out
    And I log in as "teacher1"
    And I am on "Course 1" course homepage
    And I navigate to "Settings" in current page administration
    And I expand all fieldsets
    And I set the field "Enable completion tracking" to "Yes"
    And I press "Save and display"
    And I am on the "Test checklist" "checklist activity" page
    And I navigate to "Settings" in current page administration
    And I expand all fieldsets
    And I enable automatic completion tracking for the checklist
    And I set the field "completionusegrade" to "1"
    And I set the field "completionpercentenabled" to "1"
    And I set the field "completionpercent" to "100"
    And I press "Save and return to course"
    And "Student 1" user has not completed "Test checklist" activity
    And I log out
    When I am on the "Test checklist" "checklist activity" page logged in as "student1"
    And I click on "Checklist required item 1" "checkbox"
    And I click on "Checklist required item 2" "checkbox"
    And I click on "Checklist required item 3" "checkbox"
    And I should see "3 of 3 required items done"
    And I log out
    And I log in as "teacher1"
    And I am on "Course 1" course homepage
    Then "Student 1" user has completed "Test checklist" activity

  Scenario: Students can add and update their own items
    Given I am on the "Test checklist" "checklist activity" page logged in as "student1"
    When I set the following fields to these values:
      | Add an item for yourself | Custom item 1    |
      | Note                     | Some explanation |
    And I press "Add"
    And I set the field "Add an item for yourself" to "Custom item 2"
    And I press "Add"
    Then I should see "Some explanation" in the "Custom item 1" "list_item"
    And I should see "Custom item 2"
    And "Checklist optional item 5" "list_item" should appear before "Custom item 1" "list_item"
    And I should see "0 of 3 required items done"
    When I click on "Edit this item: Custom item 1" "link"
    And I set the following fields to these values:
      | Item | Changed item 1  |
      | Note | New explanation |
    And I press "Save changes"
    Then I should see "New explanation" in the "Changed item 1" "list_item"
    And I should not see "Custom item 1"

  @javascript
  Scenario: Students tick and delete their own items
    Given I am on the "Test checklist" "checklist activity" page logged in as "student1"
    And I set the field "Add an item for yourself" to "Custom item 1"
    And I press "Add"
    When I click on "Custom item 1" "checkbox"
    And I should see "Saved at"
    And I reload the page
    Then the field "Custom item 1" matches value "1"
    And I should see "0 of 3 required items done"
    When I click on "Delete this item: Custom item 1" "button"
    And I click on "Cancel" "button" in the "Delete this item" "dialogue"
    Then I should see "Custom item 1"
    When I click on "Delete this item: Custom item 1" "button"
    And I click on "Delete" "button" in the "Delete this item" "dialogue"
    Then I should not see "Custom item 1"
    And I should see "Checklist required item 1"
