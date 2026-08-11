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

function workplacetask_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:                return true;
        case FEATURE_SHOW_DESCRIPTION:         return true;
        case FEATURE_GRADE_HAS_GRADE:          return true;
        case FEATURE_BACKUP_MOODLE2:           return false;
        case FEATURE_COMPLETION_TRACKS_VIEWS:  return false;
        case FEATURE_COMPLETION_HAS_RULES:     return true;
        default:                               return null;
    }
}

function workplacetask_add_instance($data, $mform = null) {
    global $DB;
    $data->timecreated  = time();
    $data->timemodified = time();
    $data->id = $DB->insert_record('workplacetask', $data);
    workplacetask_grade_item_update($data);
    return $data->id;
}

function workplacetask_update_instance($data, $mform = null) {
    global $DB;
    $data->timemodified = time();
    $data->id = $data->instance;
    $DB->update_record('workplacetask', $data);
    workplacetask_grade_item_update($data);
    return true;
}

function workplacetask_delete_instance($id) {
    global $DB;
    if (!$task = $DB->get_record('workplacetask', ['id' => $id])) {
        return false;
    }
    // Delete submissions.
    $submissions = $DB->get_records('workplacetask_submission', ['workplacetaskid' => $id]);
    $fs = get_file_storage();
    foreach ($submissions as $sub) {
        $context = context_module::instance(
            $DB->get_field_sql(
                'SELECT cm.id FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module
                 WHERE m.name = ? AND cm.instance = ?',
                ['workplacetask', $id]
            ) ?: 0
        );
        if ($context) {
            $fs->delete_area_files($context->id, 'mod_workplacetask', 'submission_evidence', $sub->id);
        }
    }
    $DB->delete_records('workplacetask_submission', ['workplacetaskid' => $id]);
    $DB->delete_records('workplacetask', ['id' => $id]);
    workplacetask_grade_item_delete($id);
    return true;
}

function workplacetask_grade_item_update($task, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $params = [
        'itemname'  => $task->name,
        'gradetype' => GRADE_TYPE_VALUE,
        'grademax'  => 1,
        'grademin'  => 0,
    ];

    if (isset($task->cmidnumber)) {
        $params['idnumber'] = $task->cmidnumber;
    }

    if ($grades === 'reset') {
        $params['reset'] = true;
        $grades = null;
    }

    return grade_update('mod/workplacetask', $task->course, 'mod', 'workplacetask', $task->id, 0, $grades, $params);
}

function workplacetask_grade_item_delete($taskid) {
    global $CFG, $DB;
    require_once($CFG->libdir . '/gradelib.php');
    $task = $DB->get_record('workplacetask', ['id' => $taskid]);
    if (!$task) {
        return false;
    }
    return grade_update('mod/workplacetask', $task->course, 'mod', 'workplacetask', $taskid, 0, null, ['deleted' => 1]);
}

function workplacetask_update_grades($task, $userid = 0, $nullifnone = true) {
    global $CFG, $DB;
    require_once($CFG->libdir . '/gradelib.php');

    $sql = 'SELECT s.userid,
                   CASE WHEN s.status = ? THEN 1.0 ELSE 0.0 END AS rawgrade,
                   s.timegraded AS dategraded,
                   s.timemodified AS datesubmitted
              FROM {workplacetask_submission} s
             WHERE s.workplacetaskid = ?';
    $params = ['satisfactory', $task->id];

    if ($userid) {
        $sql .= ' AND s.userid = ?';
        $params[] = $userid;
    }

    $grades = [];
    $rs = $DB->get_recordset_sql($sql, $params);
    foreach ($rs as $row) {
        $grades[$row->userid] = (object)[
            'userid'       => $row->userid,
            'rawgrade'     => $row->rawgrade,
            'dategraded'   => $row->dategraded,
            'datesubmitted' => $row->datesubmitted,
        ];
    }
    $rs->close();

    if (!$grades && $nullifnone) {
        if ($userid) {
            $grades[$userid] = (object)['userid' => $userid, 'rawgrade' => null];
        }
    }

    if ($grades) {
        return workplacetask_grade_item_update($task, $grades);
    }
    return true;
}

function workplacetask_get_completion_state($course, $cm, $userid, $type) {
    global $DB;
    $submission = $DB->get_record('workplacetask_submission', [
        'workplacetaskid' => $cm->instance,
        'userid'          => $userid,
    ]);
    return ($submission && $submission->status === 'satisfactory');
}

function workplacetask_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB, $USER;

    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }

    require_login($course, true, $cm);

    if ($filearea !== 'submission_evidence') {
        return false;
    }

    $submissionid = (int) array_shift($args);
    $submission   = $DB->get_record('workplacetask_submission', ['id' => $submissionid]);
    if (!$submission) {
        return false;
    }

    // Allow the submitting student or anyone who can grade.
    $cangrade = has_capability('mod/workplacetask:grade', $context);
    if (!$cangrade && $submission->userid != $USER->id) {
        return false;
    }

    $fs   = get_file_storage();
    $path = implode('/', $args);
    $file = $fs->get_file($context->id, 'mod_workplacetask', 'submission_evidence', $submissionid, '/', $path);
    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, 0, 0, $forcedownload, $options);
}

// ── Notifications ─────────────────────────────────────────────────────────────

function workplacetask_notify_graders($task, $submission, $course, $cm) {
    global $DB, $USER;

    $context = context_module::instance($cm->id);
    $graders = get_users_by_capability($context, 'mod/workplacetask:grade', 'u.id, u.firstname, u.lastname, u.email, u.mailformat, u.username', 'u.lastname ASC', '', '', '', '', false);

    $student = $DB->get_record('user', ['id' => $submission->userid]);
    $url     = new moodle_url('/mod/workplacetask/signoff.php', ['id' => $cm->id, 'submissionid' => $submission->id]);

    foreach ($graders as $grader) {
        $a = (object)[
            'managername' => fullname($grader),
            'studentname' => fullname($student),
            'taskname'    => $task->name,
            'link'        => $url->out(false),
        ];
        $msg = new \core\message\message();
        $msg->component         = 'mod_workplacetask';
        $msg->name              = 'submission_notification';
        $msg->userfrom          = $student;
        $msg->userto            = $grader;
        $msg->subject           = get_string('managernotify_subject', 'workplacetask', $a);
        $msg->fullmessage       = get_string('managernotify_body', 'workplacetask', $a);
        $msg->fullmessageformat = FORMAT_PLAIN;
        $msg->fullmessagehtml   = '';
        $msg->smallmessage      = get_string('managernotify_subject', 'workplacetask', $a);
        $msg->notification      = 1;
        $msg->contexturl        = $url->out(false);
        $msg->contexturlname    = $task->name;
        message_send($msg);
    }
}

function workplacetask_notify_student($task, $submission, $grader, $cm) {
    global $DB;

    $student = $DB->get_record('user', ['id' => $submission->userid]);
    $url     = new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]);

    $a = (object)[
        'studentname' => fullname($student),
        'managername' => fullname($grader),
        'taskname'    => $task->name,
        'feedback'    => $submission->manager_comment ?: '',
        'link'        => $url->out(false),
    ];

    $key = ($submission->status === 'satisfactory') ? 'studentnotify_body_s' : 'studentnotify_body_nys';

    $msg = new \core\message\message();
    $msg->component         = 'mod_workplacetask';
    $msg->name              = 'grading_notification';
    $msg->userfrom          = $grader;
    $msg->userto            = $student;
    $msg->subject           = get_string('studentnotify_subject', 'workplacetask', $a);
    $msg->fullmessage       = get_string($key, 'workplacetask', $a);
    $msg->fullmessageformat = FORMAT_PLAIN;
    $msg->fullmessagehtml   = '';
    $msg->smallmessage      = get_string('studentnotify_subject', 'workplacetask', $a);
    $msg->notification      = 1;
    $msg->contexturl        = $url->out(false);
    $msg->contexturlname    = $task->name;
    message_send($msg);
}
