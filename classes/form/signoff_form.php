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

namespace mod_workplacetask\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Manager/teacher sign-off form.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signoff_form extends \moodleform {
    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id', $this->_customdata['cmid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'submissionid', $this->_customdata['submissionid']);
        $mform->setType('submissionid', PARAM_INT);
        // What the assessor was looking at; the sign-off is refused if it has changed since.
        $mform->addElement('hidden', 'attemptid', $this->_customdata['attemptid'] ?? 0);
        $mform->setType('attemptid', PARAM_INT);
        $mform->addElement('hidden', 'expectedstatus', $this->_customdata['status'] ?? '');
        $mform->setType('expectedstatus', PARAM_ALPHA);

        $options = [
            '' => get_string('choosedots'),
            'satisfactory' => get_string('satisfactory', 'workplacetask'),
            'notyetsatisfactory' => get_string('notyetsatisfactory', 'workplacetask'),
        ];
        $mform->addElement('select', 'decision', get_string('decision', 'workplacetask'), $options);
        $mform->setType('decision', PARAM_ALPHA);
        $mform->addRule('decision', null, 'required', null, 'client');

        $mform->addElement(
            'textarea',
            'manager_comment',
            get_string('managercomment', 'workplacetask'),
            ['rows' => 5, 'cols' => 60]
        );
        // Plain text, escaped on output. PARAM_TEXT would strip anything after a '<'.
        $mform->setType('manager_comment', PARAM_RAW);
        $mform->addHelpButton('manager_comment', 'managercomment', 'workplacetask');

        $this->add_action_buttons(true, get_string('signoff', 'workplacetask'));
    }

    /**
     * Server-side validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!in_array($data['decision'] ?? '', ['satisfactory', 'notyetsatisfactory'], true)) {
            $errors['decision'] = get_string('required');
        }
        if (($data['decision'] ?? '') === 'notyetsatisfactory' && trim($data['manager_comment'] ?? '') === '') {
            $errors['manager_comment'] = get_string('feedbackrequired', 'workplacetask');
        }
        return $errors;
    }
}
