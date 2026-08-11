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
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);

$cm      = get_coursemodule_from_id('workplacetask', $id, 0, false, MUST_EXIST);
$course  = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
$task    = $DB->get_record('workplacetask', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/workplacetask:view', $context);

// Trigger viewed event.
$event = \mod_workplacetask\event\course_module_viewed::create([
    'objectid' => $task->id,
    'context'  => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('workplacetask', $task);
$event->trigger();

$completion = new completion_info($course);
$completion->set_module_viewed($cm);

$PAGE->set_url('/mod/workplacetask/view.php', ['id' => $id]);
$PAGE->set_title(format_string($task->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);
$PAGE->requires->css('/mod/workplacetask/styles.css');

$cangrade  = has_capability('mod/workplacetask:grade', $context);
$cansubmit = has_capability('mod/workplacetask:submit', $context);

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($task->name));

echo '<div class="wt-container">';

// ── Task description panel ────────────────────────────────────────────────────
echo '<div class="wt-task-panel">';
if (!empty($task->intro)) {
    echo format_module_intro('workplacetask', $task, $cm->id);
}
if (!empty($task->instructions)) {
    echo '<h3>' . get_string('instructions', 'workplacetask') . '</h3>';
    echo '<div class="wt-task-instructions">' . format_text($task->instructions, FORMAT_MOODLE) . '</div>';
} else {
    echo '<p class="text-muted">' . get_string('noinstructions', 'workplacetask') . '</p>';
}
if (!empty($task->competency_code)) {
    echo '<div class="wt-competency-tag">';
    echo get_string('competency', 'workplacetask') . ': ' . s($task->competency_code);
    if (!empty($task->competency_name)) {
        echo ' — ' . s($task->competency_name);
    }
    echo '</div>';
}
echo '</div>';

// ── STUDENT VIEW ─────────────────────────────────────────────────────────────
if ($cansubmit && !$cangrade) {
    $submission = $DB->get_record('workplacetask_submission', [
        'workplacetaskid' => $task->id,
        'userid'          => $USER->id,
    ]);

    $status = $submission ? $submission->status : 'notsubmitted';

    // Status banner
    $statuslabel = get_string('status_' . $status, 'workplacetask');
    echo '<div class="wt-submission-panel">';
    echo '<h3>' . get_string('taskstatus', 'workplacetask') . '</h3>';
    echo '<div class="wt-status-badge wt-status-' . $status . '">' . $statuslabel . '</div>';

    // Show manager feedback if graded
    if ($submission && !empty($submission->manager_comment) && in_array($status, ['satisfactory', 'notyetsatisfactory'])) {
        $grader = $DB->get_record('user', ['id' => $submission->graderid]);
        $gradername = $grader ? fullname($grader) : get_string('unknownuser');
        $fbclass = ($status === 'satisfactory') ? 'satisfactory' : '';
        echo '<div class="wt-feedback-box ' . $fbclass . '">';
        echo '<h4>' . get_string('managercomment', 'workplacetask') . ' (' . s($gradername) . ')</h4>';
        echo '<p>' . format_text($submission->manager_comment, FORMAT_MOODLE) . '</p>';
        echo '</div>';
    }

    // Submit / resubmit button
    $canresubmit = ($status === 'notsubmitted')
        || ($status === 'notyetsatisfactory' && !empty($task->allow_resubmission));

    if ($status === 'satisfactory') {
        // Show uploaded evidence
        $fs    = get_file_storage();
        $files = $fs->get_area_files($context->id, 'mod_workplacetask', 'submission_evidence', $submission->id, 'filename', false);
        if ($files) {
            echo '<h4 style="margin-top:1rem;">' . get_string('evidenceuploaded', 'workplacetask') . '</h4>';
            echo '<ul class="wt-evidence-list">';
            foreach ($files as $f) {
                $url = moodle_url::make_pluginfile_url($context->id, 'mod_workplacetask', 'submission_evidence', $submission->id, '/', $f->get_filename());
                echo '<li><span class="wt-evidence-icon">&#128206;</span><a href="' . $url . '" target="_blank">' . s($f->get_filename()) . '</a></li>';
            }
            echo '</ul>';
        }
    } elseif ($canresubmit) {
        $submitlabel = ($status === 'notyetsatisfactory') ? get_string('resubmitevidence', 'workplacetask') : get_string('submitevidence', 'workplacetask');
        $submiturl   = new moodle_url('/mod/workplacetask/submit.php', ['id' => $cm->id]);
        echo '<div style="margin-top:1rem;">';
        echo '<a href="' . $submiturl . '" class="btn btn-primary">' . $submitlabel . '</a>';
        echo '</div>';
    } elseif ($status === 'submitted') {
        // Show what was submitted while awaiting sign-off
        if (!empty($submission->student_comment)) {
            echo '<h4 style="margin-top:1rem;">' . get_string('yourcomment', 'workplacetask') . '</h4>';
            echo '<div class="wt-student-comment">' . s($submission->student_comment) . '</div>';
        }
        $fs    = get_file_storage();
        $files = $fs->get_area_files($context->id, 'mod_workplacetask', 'submission_evidence', $submission->id, 'filename', false);
        if ($files) {
            echo '<h4 style="margin-top:1rem;">' . get_string('evidenceuploaded', 'workplacetask') . '</h4>';
            echo '<ul class="wt-evidence-list">';
            foreach ($files as $f) {
                $url = moodle_url::make_pluginfile_url($context->id, 'mod_workplacetask', 'submission_evidence', $submission->id, '/', $f->get_filename());
                echo '<li><span class="wt-evidence-icon">&#128206;</span><a href="' . $url . '" target="_blank">' . s($f->get_filename()) . '</a></li>';
            }
            echo '</ul>';
        }
    }

    echo '</div>'; // .wt-submission-panel
}

// ── TEACHER / MANAGER VIEW ────────────────────────────────────────────────────
if ($cangrade) {
    echo '<div class="wt-submission-panel">';
    echo '<h3>' . get_string('submissions', 'workplacetask') . '</h3>';

    $sql = 'SELECT s.*, ' . $DB->sql_fullname('u.firstname', 'u.lastname') . ' AS studentname,
                   u.email
              FROM {workplacetask_submission} s
              JOIN {user} u ON u.id = s.userid
             WHERE s.workplacetaskid = ?
             ORDER BY s.timemodified DESC';
    $submissions = $DB->get_records_sql($sql, [$task->id]);

    if (empty($submissions)) {
        echo '<p class="text-muted">' . get_string('nosubmissions', 'workplacetask') . '</p>';
    } else {
        echo '<table class="wt-submissions-table">';
        echo '<thead><tr>';
        echo '<th>' . get_string('student', 'workplacetask') . '</th>';
        echo '<th>' . get_string('submitted', 'workplacetask') . '</th>';
        echo '<th>' . get_string('status', 'workplacetask') . '</th>';
        echo '<th>' . get_string('actions', 'workplacetask') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($submissions as $sub) {
            $statuslabel = get_string('status_' . $sub->status, 'workplacetask');
            $signoffurl  = new moodle_url('/mod/workplacetask/signoff.php', ['id' => $cm->id, 'submissionid' => $sub->id]);

            echo '<tr>';
            echo '<td>' . s($sub->studentname) . '</td>';
            echo '<td>' . ($sub->timemodified ? userdate($sub->timemodified, get_string('strftimedatetimeshort', 'langconfig')) : '—') . '</td>';
            echo '<td><span class="wt-status-badge wt-status-' . $sub->status . '">' . $statuslabel . '</span></td>';
            echo '<td><a href="' . $signoffurl . '" class="btn btn-sm btn-secondary">';
            if ($sub->status === 'submitted') {
                echo get_string('viewsignoff', 'workplacetask');
            } else {
                echo get_string('viewsubmission', 'workplacetask');
            }
            echo '</a></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }
    echo '</div>';
}

echo '</div>'; // .wt-container
echo $OUTPUT->footer();
