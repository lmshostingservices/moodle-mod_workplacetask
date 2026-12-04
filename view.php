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
 * Workplace task view page: student status/evidence, or the grader's submission list.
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

$PAGE->set_url('/mod/workplacetask/view.php', ['id' => $cm->id]);
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/workplacetask:view', $context);

workplacetask_view($task, $course, $cm, $context);

$PAGE->set_title(format_string($task->name));
$PAGE->set_heading(format_string($course->fullname));

$cangrade = has_capability('mod/workplacetask:grade', $context);
$cansubmit = has_capability('mod/workplacetask:submit', $context, null, false);

echo $OUTPUT->header();

echo html_writer::start_div('wt-container');

// Task details.
echo html_writer::start_div('wt-task-panel');
if (!empty($task->competency_code)) {
    $comp = get_string('competency', 'workplacetask') . ': ' . s($task->competency_code);
    if (!empty($task->competency_name)) {
        $comp .= ' — ' . s($task->competency_name);
    }
    echo html_writer::div($comp, 'wt-competency-tag mb-2');
}
echo $OUTPUT->heading(get_string('instructions', 'workplacetask'), $PAGE->activityheader->get_heading_level(3));
if (trim((string)$task->instructions) !== '') {
    echo html_writer::div(format_text($task->instructions, FORMAT_MOODLE, ['context' => $context]), 'wt-task-instructions');
} else {
    echo html_writer::tag('p', get_string('noinstructions', 'workplacetask'), ['class' => 'text-muted']);
}
echo html_writer::end_div();

// Student view.
if ($cansubmit) {
    $submission = $DB->get_record('workplacetask_submission', ['workplacetaskid' => $task->id, 'userid' => $USER->id]);
    $status = $submission ? $submission->status : WORKPLACETASK_STATUS_NOTSUBMITTED;

    echo html_writer::start_div('wt-submission-panel');
    echo $OUTPUT->heading(get_string('taskstatus', 'workplacetask'), $PAGE->activityheader->get_heading_level(3));
    echo \mod_workplacetask\local\ui::status_badge($status);

    if (
        $submission && in_array($status, [WORKPLACETASK_STATUS_SATISFACTORY, WORKPLACETASK_STATUS_NOTYETSATISFACTORY])
            && trim((string)$submission->manager_comment) !== ''
    ) {
        $grader = $submission->graderid ? core_user::get_user($submission->graderid) : null;
        $gradername = $grader ? fullname($grader) : get_string('unknownuser');
        $boxclass = $status === WORKPLACETASK_STATUS_SATISFACTORY ? 'alert alert-success' : 'alert alert-warning';
        echo html_writer::start_div("wt-feedback-box mt-3 $boxclass");
        echo html_writer::tag('h4', get_string('managercomment', 'workplacetask') . ' (' . s($gradername) . ')', ['class' => 'h6']);
        echo html_writer::div(format_text($submission->manager_comment, FORMAT_PLAIN, ['context' => $context]));
        echo html_writer::end_div();
    }

    if ($submission && $status !== WORKPLACETASK_STATUS_NOTSUBMITTED) {
        if (trim((string)$submission->student_comment) !== '') {
            echo html_writer::tag('h4', get_string('yourcomment', 'workplacetask'), ['class' => 'h6 mt-3']);
            echo html_writer::div(s($submission->student_comment), 'wt-student-comment');
        }
        echo html_writer::tag('h4', get_string('evidenceuploaded', 'workplacetask'), ['class' => 'h6 mt-3']);
        echo \mod_workplacetask\local\ui::evidence_list($context, $submission);
        echo \mod_workplacetask\local\ui::attempt_history(
            $context,
            \mod_workplacetask\local\api::get_attempts((int)$submission->id)
        );
    }

    $cansubmitnow = \mod_workplacetask\local\api::can_submit($task, $submission ?: null);
    if ($cansubmitnow) {
        $label = $status === WORKPLACETASK_STATUS_NOTYETSATISFACTORY
            ? get_string('resubmitevidence', 'workplacetask') : get_string('submitevidence', 'workplacetask');
        echo html_writer::div($OUTPUT->single_button(
            new moodle_url('/mod/workplacetask/submit.php', ['id' => $cm->id]),
            $label,
            'get',
            ['type' => single_button::BUTTON_PRIMARY]
        ), 'mt-3');
    } else if ($status === WORKPLACETASK_STATUS_NOTYETSATISFACTORY) {
        echo $OUTPUT->notification(get_string('resubmissionnotallowed', 'workplacetask'), 'info', false);
    }
    echo html_writer::end_div();
}

// Grader view.
if ($cangrade) {
    echo html_writer::start_div('wt-submission-panel');
    echo $OUTPUT->heading(get_string('submissions', 'workplacetask'), $PAGE->activityheader->get_heading_level(3));

    $groupmode = groups_get_activity_groupmode($cm);
    $url = new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]);
    if ($groupmode) {
        echo groups_print_activity_menu($cm, $url, true);
    }
    $groupid = $groupmode ? groups_get_activity_group($cm, true) : 0;

    $students = [];
    if (!$groupmode || $groupid || has_capability('moodle/site:accessallgroups', $context)) {
        $students = get_enrolled_users(
            $context,
            'mod/workplacetask:submit',
            $groupid,
            'u.*',
            'u.lastname ASC, u.firstname ASC',
            0,
            0,
            true
        );
    }
    $submissions = $DB->get_records('workplacetask_submission', ['workplacetaskid' => $task->id], '', '*');
    $byuser = [];
    foreach ($submissions as $sub) {
        $byuser[$sub->userid] = $sub;
    }

    $counts = array_fill_keys(['notsubmitted', 'submitted', 'satisfactory', 'notyetsatisfactory'], 0);
    $table = new html_table();
    $table->attributes['class'] = 'generaltable wt-submissions-table';
    $table->head = [
        get_string('student', 'workplacetask'),
        get_string('submitted', 'workplacetask'),
        get_string('status', 'workplacetask'),
        get_string('actions', 'workplacetask'),
    ];
    foreach ($students as $student) {
        $sub = $byuser[$student->id] ?? null;
        $status = $sub ? $sub->status : WORKPLACETASK_STATUS_NOTSUBMITTED;
        $counts[$status] = ($counts[$status] ?? 0) + 1;
        $action = '';
        if ($sub && $status !== WORKPLACETASK_STATUS_NOTSUBMITTED) {
            $label = $status === WORKPLACETASK_STATUS_SUBMITTED
                ? get_string('viewsignoff', 'workplacetask') : get_string('viewsubmission', 'workplacetask');
            $action = html_writer::link(
                new moodle_url(
                    '/mod/workplacetask/signoff.php',
                    ['id' => $cm->id, 'submissionid' => $sub->id]
                ),
                $label,
                ['class' => 'btn btn-sm ' . ($status === WORKPLACETASK_STATUS_SUBMITTED ? 'btn-primary' : 'btn-secondary')]
            );
        }
        $table->data[] = [
            fullname($student),
            ($sub && $sub->timemodified) ? userdate($sub->timemodified, get_string('strftimedatetimeshort', 'langconfig')) : '-',
            \mod_workplacetask\local\ui::status_badge($status),
            $action,
        ];
    }

    $summary = [];
    foreach ($counts as $status => $n) {
        $summary[] = get_string('status_' . $status, 'workplacetask') . ': ' . $n;
    }
    echo html_writer::tag('p', implode(' | ', $summary), ['class' => 'wt-summary text-muted']);

    if ($table->data) {
        echo html_writer::table($table);
    } else {
        echo html_writer::tag('p', get_string('nostudents', 'workplacetask'), ['class' => 'text-muted']);
    }
    echo html_writer::end_div();
}

echo html_writer::end_div();
echo $OUTPUT->footer();
