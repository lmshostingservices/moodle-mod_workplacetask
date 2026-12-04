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
 * Student evidence submission page.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'workplacetask');
$task = $DB->get_record('workplacetask', ['id' => $cm->instance], '*', MUST_EXIST);

$url = new moodle_url('/mod/workplacetask/submit.php', ['id' => $cm->id]);
$PAGE->set_url($url);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/workplacetask:submit', $context);

$viewurl = new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]);
$submission = $DB->get_record('workplacetask_submission', ['workplacetaskid' => $task->id, 'userid' => $USER->id]);
$status = $submission ? $submission->status : WORKPLACETASK_STATUS_NOTSUBMITTED;

// Enforce the same rules the view page uses to show the button.
if ($status === WORKPLACETASK_STATUS_SATISFACTORY) {
    redirect($viewurl, get_string('alreadysatisfactory', 'workplacetask'), null, \core\output\notification::NOTIFY_INFO);
}
if ($status === WORKPLACETASK_STATUS_SUBMITTED) {
    redirect($viewurl, get_string('awaitingsignoff', 'workplacetask'), null, \core\output\notification::NOTIFY_INFO);
}
if ($status === WORKPLACETASK_STATUS_NOTYETSATISFACTORY && empty($task->allow_resubmission)) {
    redirect($viewurl, get_string('resubmissionnotallowed', 'workplacetask'), null, \core\output\notification::NOTIFY_WARNING);
}
$isresubmit = ($status === WORKPLACETASK_STATUS_NOTYETSATISFACTORY);

$fileoptions = \mod_workplacetask\form\submit_form::file_options((int)$task->maxfiles, $course);
$mform = new \mod_workplacetask\form\submit_form($url, [
    'cmid' => $cm->id,
    'maxfiles' => (int)$task->maxfiles,
    'course' => $course,
    'submitlabel' => get_string($isresubmit ? 'resubmitevidence' : 'submitevidence', 'workplacetask'),
]);

$draftitemid = file_get_submitted_draft_itemid('evidencefiles');
file_prepare_draft_area(
    $draftitemid,
    $context->id,
    'mod_workplacetask',
    'submission_evidence',
    $submission ? $submission->id : null,
    $fileoptions
);
$mform->set_data([
    'student_comment' => $submission ? $submission->student_comment : '',
    'evidencefiles' => $draftitemid,
]);

if ($mform->is_cancelled()) {
    redirect($viewurl);
} else if ($data = $mform->get_data()) {
    try {
        \mod_workplacetask\local\api::submit(
            $task,
            $cm,
            $course,
            $USER->id,
            $data->student_comment,
            $data->evidencefiles,
            time()
        );
    } catch (moodle_exception $e) {
        // Typically a double-click or a second tab: the first submission already went through.
        if (in_array($e->errorcode, ['awaitingsignoff', 'alreadysatisfactory', 'resubmissionnotallowed'], true)) {
            redirect($viewurl, get_string($e->errorcode, 'workplacetask'), null, \core\output\notification::NOTIFY_WARNING);
        }
        throw $e;
    }
    redirect(
        $viewurl,
        get_string($isresubmit ? 'resubmitsuccess' : 'submitsuccess', 'workplacetask'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$PAGE->set_title(format_string($task->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->set_description('');

echo $OUTPUT->header();
echo html_writer::start_div('wt-container');

echo html_writer::start_div('wt-task-panel');
echo $OUTPUT->heading(get_string('instructions', 'workplacetask'), $PAGE->activityheader->get_heading_level(3));
if (trim((string)$task->instructions) !== '') {
    echo html_writer::div(format_text($task->instructions, FORMAT_MOODLE, ['context' => $context]), 'wt-task-instructions');
} else {
    echo html_writer::tag('p', get_string('noinstructions', 'workplacetask'), ['class' => 'text-muted']);
}
echo html_writer::end_div();

if ($isresubmit && trim((string)$submission->manager_comment) !== '') {
    echo $OUTPUT->notification(
        get_string('previousfeedback', 'workplacetask') . ': ' . s($submission->manager_comment),
        'warning',
        false
    );
}

$mform->display();

echo html_writer::end_div();
echo $OUTPUT->footer();
