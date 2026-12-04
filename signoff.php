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
 * Manager/teacher sign-off page for a single submission.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT);
$submissionid = required_param('submissionid', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'workplacetask');
$task = $DB->get_record('workplacetask', ['id' => $cm->instance], '*', MUST_EXIST);

$url = new moodle_url('/mod/workplacetask/signoff.php', ['id' => $cm->id, 'submissionid' => $submissionid]);
$PAGE->set_url($url);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/workplacetask:grade', $context);

$submission = $DB->get_record(
    'workplacetask_submission',
    ['id' => $submissionid, 'workplacetaskid' => $task->id],
    '*',
    MUST_EXIST
);
$student = core_user::get_user($submission->userid, '*', MUST_EXIST);
$viewurl = new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]);

if (!workplacetask_can_access_user($cm, $course, $student->id)) {
    throw new moodle_exception('notingroup', 'workplacetask', $viewurl);
}

$blocker = \mod_workplacetask\local\api::signoff_blocker($submission, (int)$USER->id);
$cansignoff = ($blocker === null);
$attempts = \mod_workplacetask\local\api::get_attempts((int)$submission->id);
$current = $attempts ? $attempts[0] : null;

$mform = new \mod_workplacetask\form\signoff_form($url, [
    'cmid' => $cm->id,
    'submissionid' => $submission->id,
    'attemptid' => $current ? $current->id : 0,
    'status' => $submission->status,
]);
$mform->set_data(['decision' => '', 'manager_comment' => '']);

if ($mform->is_cancelled()) {
    redirect($viewurl);
} else if ($cansignoff && ($data = $mform->get_data())) {
    try {
        \mod_workplacetask\local\api::signoff(
            $task,
            $cm,
            $course,
            $submission,
            $data->decision,
            $data->manager_comment,
            $USER,
            (int)$data->attemptid,
            $data->expectedstatus
        );
    } catch (moodle_exception $e) {
        if (in_array($e->errorcode, ['signoffstale', 'alreadysatisfactory', 'nothingtosignoff'], true)) {
            redirect($url, get_string($e->errorcode, 'workplacetask'), null, \core\output\notification::NOTIFY_ERROR);
        }
        throw $e;
    }
    redirect($viewurl, get_string('signoffsuccess', 'workplacetask'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->set_title(format_string($task->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->set_description('');

echo $OUTPUT->header();
echo $OUTPUT->heading(
    get_string('signoffheading', 'workplacetask', fullname($student)),
    $PAGE->activityheader->get_heading_level()
);

echo html_writer::start_div('wt-container');
echo html_writer::tag('p', html_writer::link($viewurl, get_string('backtoview', 'workplacetask')));

echo html_writer::start_div('wt-task-panel');
if (!empty($task->competency_code)) {
    echo html_writer::div(s($task->competency_code) .
        (!empty($task->competency_name) ? ' — ' . s($task->competency_name) : ''), 'wt-competency-tag mb-2');
}
if (trim((string)$task->instructions) !== '') {
    echo html_writer::div(format_text($task->instructions, FORMAT_MOODLE, ['context' => $context]), 'wt-task-instructions');
}
echo html_writer::end_div();

echo html_writer::start_div('wt-submission-panel');
$details = new html_table();
$details->attributes['class'] = 'generaltable wt-details';
$details->data = [
    [get_string('submittedby', 'workplacetask'), fullname($student)],
    [get_string('submitteddate', 'workplacetask'), $submission->timemodified
        ? userdate($submission->timemodified, get_string('strftimedatetimeshort', 'langconfig')) : '-'],
    [get_string('status', 'workplacetask'), \mod_workplacetask\local\ui::status_badge($submission->status)],
];
echo html_writer::table($details);

echo html_writer::tag('h4', get_string('studentcomment', 'workplacetask'), ['class' => 'h6']);
if (trim((string)$submission->student_comment) !== '') {
    echo html_writer::div(s($submission->student_comment), 'wt-student-comment');
} else {
    echo html_writer::tag('p', '-', ['class' => 'text-muted']);
}

echo html_writer::tag('h4', get_string('evidenceuploaded', 'workplacetask'), ['class' => 'h6 mt-3']);
echo \mod_workplacetask\local\ui::evidence_list($context, $submission);

if (trim((string)$submission->manager_comment) !== '') {
    $label = $submission->status === WORKPLACETASK_STATUS_SUBMITTED
        ? get_string('previousfeedback', 'workplacetask') : get_string('managercomment', 'workplacetask');
    echo html_writer::start_div('wt-feedback-box alert alert-secondary mt-3');
    echo html_writer::tag('h4', $label, ['class' => 'h6']);
    echo html_writer::div(format_text($submission->manager_comment, FORMAT_PLAIN, ['context' => $context]));
    echo html_writer::end_div();
}
echo html_writer::end_div();

echo \mod_workplacetask\local\ui::attempt_history($context, $attempts, count($attempts) <= 1);

if ($cansignoff) {
    echo html_writer::start_div('wt-submission-panel');
    if ($submission->status === WORKPLACETASK_STATUS_NOTYETSATISFACTORY) {
        echo $OUTPUT->notification(get_string('revisedecision', 'workplacetask'), 'info', false);
    }
    $mform->display();
    echo html_writer::end_div();
} else if ($blocker === 'alreadysatisfactory') {
    echo $OUTPUT->notification(get_string('alreadysatisfactory', 'workplacetask'), 'success', false);
} else {
    echo $OUTPUT->notification(get_string($blocker, 'workplacetask'), 'warning', false);
}

echo html_writer::end_div();
echo $OUTPUT->footer();
