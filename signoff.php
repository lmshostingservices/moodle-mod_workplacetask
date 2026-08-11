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
require_once($CFG->libdir . '/completionlib.php');

$id           = required_param('id', PARAM_INT);
$submissionid = required_param('submissionid', PARAM_INT);

$cm         = get_coursemodule_from_id('workplacetask', $id, 0, false, MUST_EXIST);
$course     = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$task       = $DB->get_record('workplacetask', ['id' => $cm->instance], '*', MUST_EXIST);
$submission = $DB->get_record('workplacetask_submission', ['id' => $submissionid, 'workplacetaskid' => $task->id], '*', MUST_EXIST);
$student    = $DB->get_record('user', ['id' => $submission->userid], '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/workplacetask:grade', $context);

// ── Inline sign-off form ───────────────────────────────────────────────────────
class workplacetask_signoff_form extends moodleform {
    public function definition() {
        $mform        = $this->_form;
        $cmid         = $this->_customdata['cmid'];
        $submissionid = $this->_customdata['submissionid'];

        $mform->addElement('hidden', 'id', $cmid);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'submissionid', $submissionid);
        $mform->setType('submissionid', PARAM_INT);

        $options = [
            'satisfactory'       => get_string('satisfactory', 'workplacetask'),
            'notyetsatisfactory' => get_string('notyetsatisfactory', 'workplacetask'),
        ];
        $mform->addElement('select', 'decision', get_string('decision', 'workplacetask'), $options);
        $mform->addRule('decision', null, 'required', null, 'client');

        $mform->addElement('textarea', 'manager_comment',
            get_string('managercomment', 'workplacetask'),
            ['rows' => 5, 'cols' => 60, 'placeholder' => get_string('managercomment_help', 'workplacetask')]
        );
        $mform->setType('manager_comment', PARAM_TEXT);
        $mform->addHelpButton('manager_comment', 'managercomment', 'workplacetask');

        $this->add_action_buttons(true, get_string('signoff', 'workplacetask'));
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if ($data['decision'] === 'notyetsatisfactory' && empty(trim($data['manager_comment']))) {
            $errors['manager_comment'] = get_string('required');
        }
        return $errors;
    }
}

$url   = new moodle_url('/mod/workplacetask/signoff.php', ['id' => $cm->id, 'submissionid' => $submission->id]);
$mform = new workplacetask_signoff_form($url, ['cmid' => $cm->id, 'submissionid' => $submission->id]);
$mform->set_data(['decision' => 'satisfactory', 'manager_comment' => '']);

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]));

} elseif ($data = $mform->get_data()) {

    $now = time();

    $submission->status          = $data->decision;
    $submission->manager_comment = trim($data->manager_comment);
    $submission->graderid        = $USER->id;
    $submission->timegraded      = $now;
    $submission->timemodified    = $now;
    $DB->update_record('workplacetask_submission', $submission);

    // Update grade.
    $grade = ($data->decision === 'satisfactory') ? 1.0 : 0.0;
    $gradeitem = (object)[
        'userid'    => $submission->userid,
        'rawgrade'  => $grade,
    ];
    workplacetask_grade_item_update($task, [$submission->userid => $gradeitem]);

    // Trigger completion if satisfactory.
    if ($data->decision === 'satisfactory') {
        $completion = new completion_info($course);
        if ($completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
            $completion->update_state($cm, COMPLETION_COMPLETE, $submission->userid);
        }
    }

    // Fire event.
    $event = \mod_workplacetask\event\submission_graded::create([
        'objectid'      => $submission->id,
        'context'       => $context,
        'relateduserid' => $submission->userid,
    ]);
    $event->trigger();

    // Notify student.
    workplacetask_notify_student($task, $submission, $USER, $cm);

    redirect(new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]),
        get_string('signoffsuccess', 'workplacetask'), null, \core\output\notification::NOTIFY_SUCCESS);
}

// ── Render page ────────────────────────────────────────────────────────────────
$PAGE->set_url($url);
$PAGE->set_title(format_string($task->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->requires->css('/mod/workplacetask/styles.css');

$heading = get_string('signoffheading', 'workplacetask', fullname($student));

echo $OUTPUT->header();
echo $OUTPUT->heading($heading);

echo '<div class="wt-container">';

// Back link
echo '<p>' . html_writer::link(new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]),
    '&larr; ' . get_string('backtoview', 'workplacetask')) . '</p>';

// Task instructions (collapsed for reference)
echo '<div class="wt-task-panel">';
echo '<strong>' . format_string($task->name) . '</strong>';
if (!empty($task->competency_code)) {
    echo ' &nbsp;<span class="wt-competency-tag">' . s($task->competency_code) . '</span>';
}
if (!empty($task->instructions)) {
    echo '<div class="wt-task-instructions" style="margin-top:0.5rem;font-size:0.9rem;">'
        . format_text($task->instructions, FORMAT_MOODLE) . '</div>';
}
echo '</div>';

// Student submission details
echo '<div class="wt-submission-panel">';
echo '<table style="width:100%;font-size:0.9rem;margin-bottom:1rem;">';
echo '<tr><td style="width:140px;color:#6c757d;padding:0.3rem 0;">' . get_string('submittedby', 'workplacetask') . '</td>';
echo '<td><strong>' . fullname($student) . '</strong></td></tr>';
if ($submission->timemodified) {
    echo '<tr><td style="color:#6c757d;padding:0.3rem 0;">' . get_string('submitteddate', 'workplacetask') . '</td>';
    echo '<td>' . userdate($submission->timemodified, get_string('strftimedatetimeshort', 'langconfig')) . '</td></tr>';
}
echo '<tr><td style="color:#6c757d;padding:0.3rem 0;">' . get_string('status', 'workplacetask') . '</td>';
echo '<td><span class="wt-status-badge wt-status-' . $submission->status . '">' . get_string('status_' . $submission->status, 'workplacetask') . '</span></td></tr>';
echo '</table>';

// Student's description
echo '<h4>' . get_string('studentcomment', 'workplacetask') . '</h4>';
if (!empty($submission->student_comment)) {
    echo '<div class="wt-student-comment">' . s($submission->student_comment) . '</div>';
} else {
    echo '<p class="text-muted">—</p>';
}

// Evidence files
echo '<h4 style="margin-top:1.25rem;">' . get_string('evidenceuploaded', 'workplacetask') . '</h4>';
$fs    = get_file_storage();
$files = $fs->get_area_files($context->id, 'mod_workplacetask', 'submission_evidence', $submission->id, 'filename', false);
if ($files) {
    echo '<ul class="wt-evidence-list">';
    foreach ($files as $f) {
        $fileurl = moodle_url::make_pluginfile_url($context->id, 'mod_workplacetask', 'submission_evidence', $submission->id, '/', $f->get_filename());
        echo '<li><span class="wt-evidence-icon">&#128206;</span>';
        echo '<a href="' . $fileurl . '" target="_blank">' . s($f->get_filename()) . '</a>';
        echo ' <small style="color:#6c757d;">(' . display_size($f->get_filesize()) . ')</small>';
        echo '</li>';
    }
    echo '</ul>';
} else {
    echo '<p class="text-muted">' . get_string('noevidence', 'workplacetask') . '</p>';
}

// Previous manager feedback (if resubmission)
if (!empty($submission->manager_comment) && $submission->status === 'notyetsatisfactory') {
    echo '<div class="wt-feedback-box" style="margin-top:1rem;">';
    echo '<h4>' . get_string('managercomment', 'workplacetask') . ' (previous)</h4>';
    echo '<p>' . s($submission->manager_comment) . '</p>';
    echo '</div>';
}

echo '</div>'; // .wt-submission-panel

// Sign-off form (only if not already satisfactory)
if ($submission->status !== 'satisfactory') {
    echo '<div class="wt-submission-panel">';
    $mform->display();
    echo '</div>';
} else {
    echo $OUTPUT->notification(get_string('alreadysatisfactory', 'workplacetask'), 'notifysuccess');
}

echo '</div>'; // .wt-container
echo $OUTPUT->footer();
