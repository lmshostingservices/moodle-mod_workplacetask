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
 * Activity settings form for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Activity settings form.
 */
class mod_workplacetask_mod_form extends moodleform_mod {
    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->standard_intro_elements();

        $mform->addElement('header', 'taskdetails', get_string('taskdetails', 'workplacetask'));
        $mform->addElement('textarea', 'instructions', get_string('instructions', 'workplacetask'), ['rows' => 6, 'cols' => 60]);
        // Rendered through format_text(), which cleans it.
        $mform->setType('instructions', PARAM_RAW);
        $mform->addHelpButton('instructions', 'instructions', 'workplacetask');

        $mform->addElement('header', 'competencyheader', get_string('competencyheader', 'workplacetask'));
        $mform->addElement('text', 'competency_code', get_string('competency_code', 'workplacetask'), ['size' => '20']);
        $mform->setType('competency_code', PARAM_TEXT);
        $mform->addRule('competency_code', get_string('maximumchars', '', 50), 'maxlength', 50, 'client');
        $mform->addHelpButton('competency_code', 'competency_code', 'workplacetask');
        $mform->addElement('text', 'competency_name', get_string('competency_name', 'workplacetask'), ['size' => '64']);
        $mform->setType('competency_name', PARAM_TEXT);
        $mform->addRule('competency_name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('competency_name', 'competency_name', 'workplacetask');

        $mform->addElement('header', 'submissionsettings', get_string('submissionsettings', 'workplacetask'));
        $mform->addElement('advcheckbox', 'allow_resubmission', get_string('allow_resubmission', 'workplacetask'));
        $mform->setDefault('allow_resubmission', 1);
        $mform->addHelpButton('allow_resubmission', 'allow_resubmission', 'workplacetask');
        $options = array_combine(range(1, 20), range(1, 20));
        $mform->addElement('select', 'maxfiles', get_string('maxfiles', 'workplacetask'), $options);
        $mform->setDefault('maxfiles', 5);
        $mform->addHelpButton('maxfiles', 'maxfiles', 'workplacetask');

        $this->standard_grading_coursemodule_elements();
        $mform->setDefault('grade', 1);

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Adds the "complete on Satisfactory sign-off" rule.
     *
     * @return array Element names
     */
    public function add_completion_rules() {
        $mform = $this->_form;
        $el = 'completionsatisfactory' . $this->get_suffix();
        $mform->addElement('checkbox', $el, '', get_string('completionsatisfactory', 'workplacetask'));
        $mform->setDefault($el, 1);
        $mform->addHelpButton($el, 'completionsatisfactory', 'workplacetask');
        return [$el];
    }

    /**
     * Whether the custom rule is enabled.
     *
     * @param array $data
     * @return bool
     */
    public function completion_rule_enabled($data) {
        return !empty($data['completionsatisfactory' . $this->get_suffix()]);
    }

    /**
     * Clears the custom rule when automatic completion is switched off.
     *
     * @param stdClass $data
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        if (!empty($data->completionunlocked)) {
            $suffix = $this->get_suffix();
            $completion = $data->{'completion' . $suffix} ?? null;
            if (empty($data->{'completionsatisfactory' . $suffix}) || $completion != COMPLETION_TRACKING_AUTOMATIC) {
                $data->{'completionsatisfactory' . $suffix} = 0;
            }
        }
    }
}
