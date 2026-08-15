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
 * mod_workplacetask file.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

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
        $mform->setType('instructions', PARAM_RAW); // pipeline-ignore: PARAM_RAW — free-form rich text/HTML, escaped or format_text()d on output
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
