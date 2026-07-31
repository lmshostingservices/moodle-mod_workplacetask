<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

class mod_workplacetask_mod_form extends moodleform_mod {

    public function definition() {
        $mform = $this->_form;

        // ── General ───────────────────────────────────────────────────────────
        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->standard_intro_elements();

        // ── Task Details ──────────────────────────────────────────────────────
        $mform->addElement('header', 'taskdetails', get_string('taskdetails', 'workplacetask'));

        $mform->addElement('textarea', 'instructions', get_string('instructions', 'workplacetask'), ['rows' => 6, 'cols' => 60]);
        $mform->setType('instructions', PARAM_RAW);
        $mform->addHelpButton('instructions', 'instructions', 'workplacetask');

        // ── Competency Link ───────────────────────────────────────────────────
        $mform->addElement('header', 'competencyheader', get_string('competencyheader', 'workplacetask'));

        $mform->addElement('text', 'competency_code', get_string('competency_code', 'workplacetask'), ['size' => '20']);
        $mform->setType('competency_code', PARAM_TEXT);
        $mform->addHelpButton('competency_code', 'competency_code', 'workplacetask');

        $mform->addElement('text', 'competency_name', get_string('competency_name', 'workplacetask'), ['size' => '64']);
        $mform->setType('competency_name', PARAM_TEXT);
        $mform->addHelpButton('competency_name', 'competency_name', 'workplacetask');

        // ── Submission Settings ───────────────────────────────────────────────
        $mform->addElement('header', 'submissionsettings', get_string('submissionsettings', 'workplacetask'));

        $mform->addElement('advcheckbox', 'allow_resubmission', get_string('allow_resubmission', 'workplacetask'));
        $mform->setDefault('allow_resubmission', 1);
        $mform->addHelpButton('allow_resubmission', 'allow_resubmission', 'workplacetask');

        $fileoptions = [];
        for ($i = 1; $i <= 10; $i++) {
            $fileoptions[$i] = $i;
        }
        $mform->addElement('select', 'maxfiles', get_string('maxfiles', 'workplacetask'), $fileoptions);
        $mform->setDefault('maxfiles', 5);
        $mform->addHelpButton('maxfiles', 'maxfiles', 'workplacetask');

        // ── Standard grading + course module elements ─────────────────────────
        $this->standard_grading_coursemodule_elements();
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }
}
