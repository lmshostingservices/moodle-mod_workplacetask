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
 * Student evidence submission form.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit_form extends \moodleform {
    /**
     * Form definition.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id', $this->_customdata['cmid']);
        $mform->setType('id', PARAM_INT);

        $mform->addElement(
            'textarea',
            'student_comment',
            get_string('yourcomment', 'workplacetask'),
            ['rows' => 6, 'cols' => 60]
        );
        // Plain text, escaped on output. PARAM_TEXT would strip anything after a '<' (e.g. "temp <5C").
        $mform->setType('student_comment', PARAM_RAW);
        $mform->addRule('student_comment', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('student_comment', 'yourcomment', 'workplacetask');

        $mform->addElement(
            'filemanager',
            'evidencefiles',
            get_string('evidencefiles', 'workplacetask'),
            null,
            self::file_options($this->_customdata['maxfiles'], $this->_customdata['course'] ?? null)
        );
        $mform->addHelpButton('evidencefiles', 'evidencefiles', 'workplacetask');

        $mform->addElement(
            'advcheckbox',
            'declaration',
            get_string('declaration', 'workplacetask'),
            get_string('declarationtext', 'workplacetask')
        );

        $this->add_action_buttons(true, $this->_customdata['submitlabel']);
    }

    /**
     * File manager options.
     *
     * @param int $maxfiles
     * @param \stdClass|null $course Used to apply the course upload limit
     * @return array
     */
    public static function file_options(int $maxfiles, ?\stdClass $course = null): array {
        global $CFG;
        return [
            'subdirs' => 0,
            'maxfiles' => $maxfiles,
            'maxbytes' => get_max_upload_file_size($CFG->maxbytes, $course->maxbytes ?? 0),
            'accepted_types' => '*',
        ];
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
        if (trim($data['student_comment'] ?? '') === '') {
            $errors['student_comment'] = get_string('required');
        }
        $draftinfo = file_get_draft_area_info((int)($data['evidencefiles'] ?? 0));
        if (empty($draftinfo['filecount'])) {
            $errors['evidencefiles'] = get_string('evidencerequired', 'workplacetask');
        }
        if (empty($data['declaration'])) {
            $errors['declaration'] = get_string('declaration_required', 'workplacetask');
        }
        return $errors;
    }
}
