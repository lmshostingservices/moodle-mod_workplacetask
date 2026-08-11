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

require_once('../../config.php');
require_once($CFG->libdir . '/formslib.php');

$id = required_param('id', PARAM_INT);

$cm     = get_coursemodule_from_id('workplacetask', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$task   = $DB->get_record('workplacetask', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/workplacetask:submit', $context);

// Check the student isn't already satisfactory.
$submission = $DB->get_record('workplacetask_submission', [
    'workplacetaskid' => $task->id,
    'userid'          => $USER->id,
]);
if ($submission && $submission->status === 'satisfactory') {
    redirect(new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]),
        get_string('alreadysatisfactory', 'workplacetask'), null, \core\output\notification::NOTIFY_INFO);
}

// ── Inline form class ─────────────────────────────────────────────────────────
class workplacetask_submit_form extends moodleform {
    public function definition() {
        $mform    = $this->_form;
        $cmid     = $this->_customdata['cmid'];
        $maxfiles = $this->_customdata['maxfiles'];

        $mform->addElement('hidden', 'id', $cmid);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('textarea', 'student_comment',
            get_string('yourcomment', 'workplacetask'),
            ['rows' => 6, 'cols' => 60, 'placeholder' => get_string('yourcomment_help', 'workplacetask')]
        );
        $mform->setType('student_comment', PARAM_TEXT);
        $mform->addRule('student_comment', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('student_comment', 'yourcomment', 'workplacetask');

        $mform->addElement('filemanager', 'evidencefiles',
            get_string('evidencefiles', 'workplacetask'), null,
            ['subdirs' => 0, 'maxfiles' => $maxfiles, 'accepted_types' => ['*']]
        );
        $mform->addHelpButton('evidencefiles', 'evidencefiles', 'workplacetask');

        $mform->addElement('advcheckbox', 'declaration', get_string('declaration', 'workplacetask'),
            get_string('declarationtext', 'workplacetask'));
        $mform->addRule('declaration', get_string('declaration_required', 'workplacetask'), 'required', null, 'client');

        $this->add_action_buttons(true, get_string('submitevidence', 'workplacetask'));
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['declaration'])) {
            $errors['declaration'] = get_string('declaration_required', 'workplacetask');
        }
        return $errors;
    }
}

$url = new moodle_url('/mod/workplacetask/submit.php', ['id' => $cm->id]);
$mform = new workplacetask_submit_form($url, ['cmid' => $cm->id, 'maxfiles' => $task->maxfiles]);

// Prepare draft file area
$draftitemid = file_get_submitted_draft_itemid('evidencefiles');
$existingsubid = $submission ? $submission->id : null;
file_prepare_draft_area($draftitemid, $context->id, 'mod_workplacetask', 'submission_evidence',
    $existingsubid, ['subdirs' => 0, 'maxfiles' => $task->maxfiles]);

$mform->set_data([
    'student_comment' => $submission ? $submission->student_comment : '',
    'evidencefiles'   => $draftitemid,
]);

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]));

} elseif ($data = $mform->get_data()) {

    $now = time();

    if ($submission) {
        $submission->status          = 'submitted';
        $submission->student_comment = $data->student_comment;
        $submission->manager_comment = null;
        $submission->graderid        = null;
        $submission->timegraded      = null;
        $submission->timemodified    = $now;
        $DB->update_record('workplacetask_submission', $submission);
    } else {
        $submission = new stdClass();
        $submission->workplacetaskid = $task->id;
        $submission->userid          = $USER->id;
        $submission->status          = 'submitted';
        $submission->student_comment = $data->student_comment;
        $submission->timecreated     = $now;
        $submission->timemodified    = $now;
        $submission->id              = $DB->insert_record('workplacetask_submission', $submission);
    }

    // Save uploaded files.
    file_save_draft_area_files($data->evidencefiles, $context->id, 'mod_workplacetask',
        'submission_evidence', $submission->id,
        ['subdirs' => 0, 'maxfiles' => $task->maxfiles]);

    // Fire event.
    $event = \mod_workplacetask\event\submission_submitted::create([
        'objectid'      => $submission->id,
        'context'       => $context,
        'relateduserid' => $USER->id,
    ]);
    $event->trigger();

    // Notify graders.
    workplacetask_notify_graders($task, $submission, $course, $cm);

    $isresubmit = ($submission->timemodified > $submission->timecreated + 2);
    $successmsg = $isresubmit
        ? get_string('resubmitsuccess', 'workplacetask')
        : get_string('submitsuccess', 'workplacetask');

    redirect(new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]),
        $successmsg, null, \core\output\notification::NOTIFY_SUCCESS);
}

// ── Render page ───────────────────────────────────────────────────────────────
$PAGE->set_url($url);
$PAGE->set_title(format_string($task->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->requires->css('/mod/workplacetask/styles.css');

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($task->name));

echo '<div class="wt-container">';

// Show task instructions panel
echo '<div class="wt-task-panel">';
echo '<h3>' . get_string('instructions', 'workplacetask') . '</h3>';
if (!empty($task->instructions)) {
    echo '<div class="wt-task-instructions">' . format_text($task->instructions, FORMAT_MOODLE) . '</div>';
} else {
    echo '<p class="text-muted">' . get_string('noinstructions', 'workplacetask') . '</p>';
}
echo '</div>';

$mform->display();

echo '</div>';
echo $OUTPUT->footer();
