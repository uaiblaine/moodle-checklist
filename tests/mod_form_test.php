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
 * Tests for the completion rule of the settings form
 *
 * @package   mod_checklist
 * @copyright 2026 Anderson Blaine
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_checklist;

/**
 * Tests for the completion rule of the settings form
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_checklist_mod_form::class)]
final class mod_form_test extends \advanced_testcase {
    /**
     * The form with and without the suffix the default completion page gives to its fields.
     *
     * @return array[]
     */
    public static function suffix_provider(): array {
        return ['Activity settings' => [''], 'Default activity completion' => ['_checklist']];
    }

    /**
     * The completion rule is read from the fields the page has.
     *
     * @param string $suffix
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('suffix_provider')]
    public function test_completion_rule_reads_the_fields_of_the_page(string $suffix): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/checklist/mod_form.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = self::getDataGenerator()->create_course(['enablecompletion' => 1]);
        $PAGE->set_course($course);
        // As the default completion page creates it, in core_completion\manager::get_module_form().
        [, , , $cm, $data] = prepare_new_moduleinfo_data($course, 'checklist', 0, $suffix);
        $data->add = 'checklist';
        $data->return = 0;
        $form = new \mod_checklist_mod_form($data, 0, $cm, $course);
        $form->set_suffix($suffix);
        // The fields are disabled by the checkbox of the same page.
        $mform = (new \ReflectionProperty(\moodleform::class, '_form'))->getValue($form);
        $mform->_dependencies = [];
        $form->add_completion_rules();
        $this->assertEquals(
            ['completionpercent' . $suffix, 'completionpercenttype' . $suffix],
            $mform->_dependencies['completionpercentenabled' . $suffix]['notchecked'][1] ?? []
        );
        $enabled = function (array $fields) use ($form, $suffix): bool {
            $data = [];
            foreach ($fields as $name => $value) {
                $data[$name . $suffix] = $value;
            }
            return $form->completion_rule_enabled($data);
        };

        $this->assertTrue($enabled(['completionpercentenabled' => 1, 'completionpercent' => 80]));
        $this->assertFalse($enabled(['completionpercentenabled' => 1, 'completionpercent' => 0]));
        $this->assertFalse($enabled(['completionpercent' => 80]));

        // What is saved when the rule is not ticked, or the completion is not automatic.
        $process = function (array $fields) use ($form, $suffix): int {
            $data = new \stdClass();
            foreach ($fields as $name => $value) {
                $data->{$name . $suffix} = $value;
            }
            $form->data_postprocessing($data);
            return $data->{'completionpercent' . $suffix};
        };
        $rule = ['completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionpercent' => 80, 'completionpercentenabled' => 1];
        $this->assertSame(80, $process($rule));
        $this->assertSame(0, $process(['completionpercentenabled' => 0] + $rule));
        $this->assertSame(0, $process(['completion' => COMPLETION_TRACKING_MANUAL] + $rule));

        // What the page starts with.
        $defaults = ['completionpercent' . $suffix => 40];
        $form->data_preprocessing($defaults);
        $this->assertSame(1, $defaults['completionpercentenabled' . $suffix]);
        $this->assertSame(40, $defaults['completionpercent' . $suffix]);
    }
}
