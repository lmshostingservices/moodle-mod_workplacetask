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
 * Library of functions for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Submission status: nothing submitted yet. */
define('WORKPLACETASK_STATUS_NOTSUBMITTED', 'notsubmitted');
/** Submission status: submitted, awaiting sign-off. */
define('WORKPLACETASK_STATUS_SUBMITTED', 'submitted');
/** Submission status: signed off Satisfactory. */
define('WORKPLACETASK_STATUS_SATISFACTORY', 'satisfactory');
/** Submission status: signed off Not Yet Satisfactory. */
define('WORKPLACETASK_STATUS_NOTYETSATISFACTORY', 'notyetsatisfactory');

/**
 * Declares which Moodle features this module supports.
 *
 * @param string $feature FEATURE_xx constant
 * @return mixed True/false if supported, a string for FEATURE_MOD_PURPOSE, null if unknown
 */
function workplacetask_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_BACKUP_MOODLE2:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_COMPLETION_HAS_RULES:
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
            return true;
        case FEATURE_GRADE_OUTCOMES:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_ASSESSMENT;
        default:
            return null;
    }
}

/**
 * Adds a new instance.
 *
 * @param stdClass $data Form data
 * @param mod_workplacetask_mod_form|null $mform
 * @return int New instance id
 */
function workplacetask_add_instance($data, $mform = null) {
    global $DB;
    $data->timecreated = time();
    $data->timemodified = $data->timecreated;
    $data->completionsatisfactory = empty($data->completionsatisfactory) ? 0 : 1;
    $data->id = $DB->insert_record('workplacetask', $data);
    workplacetask_grade_item_update($data);
    return $data->id;
}

/**
 * Updates an existing instance.
 *
 * @param stdClass $data Form data
 * @param mod_workplacetask_mod_form|null $mform
 * @return bool
 */
function workplacetask_update_instance($data, $mform = null) {
    global $DB;
    $data->timemodified = time();
    $data->id = $data->instance;
    $data->completionsatisfactory = empty($data->completionsatisfactory) ? 0 : 1;
    $DB->update_record('workplacetask', $data);

    $task = $DB->get_record('workplacetask', ['id' => $data->id], '*', MUST_EXIST);
    if (isset($data->cmidnumber)) {
        $task->cmidnumber = $data->cmidnumber;
    }
    workplacetask_grade_item_update($task);
    // Grade type/max may have changed: rewrite every user's grade from their sign-off status.
    workplacetask_update_grades($task, 0, false);
    return true;
}

/**
 * Deletes an instance and all its data.
 *
 * @param int $id Instance id
 * @return bool
 */
function workplacetask_delete_instance($id) {
    global $DB;
    if (!$task = $DB->get_record('workplacetask', ['id' => $id])) {
        return false;
    }
    // Remove the grade item while the instance record still exists (it needs course + name).
    workplacetask_grade_item_delete($task);

    if ($cm = get_coursemodule_from_instance('workplacetask', $id, $task->course, false, IGNORE_MISSING)) {
        $context = context_module::instance($cm->id);
        get_file_storage()->delete_area_files($context->id, 'mod_workplacetask', 'submission_evidence');
        get_file_storage()->delete_area_files($context->id, 'mod_workplacetask', 'attempt_evidence');
    }
    workplacetask_delete_attempts($id);
    $DB->delete_records('workplacetask_submission', ['workplacetaskid' => $id]);
    $DB->delete_records('workplacetask', ['id' => $id]);
    return true;
}

/**
 * Deletes the assessment history rows of every submission in an instance (files are removed by the caller).
 *
 * @param int $taskid
 */
function workplacetask_delete_attempts(int $taskid): void {
    global $DB;
    $DB->delete_records_select(
        'workplacetask_attempt',
        'submissionid IN (SELECT id FROM {workplacetask_submission} WHERE workplacetaskid = ?)',
        [$taskid]
    );
}

/**
 * Work out the grade value that represents a sign-off status for this instance.
 *
 * Satisfactory = maximum grade (or top scale item); Not Yet Satisfactory = 0 (or bottom scale item).
 *
 * @param stdClass $task Instance record
 * @param string $status Submission status
 * @return float|null Null when the status carries no grade
 */
function workplacetask_status_to_grade(stdClass $task, string $status): ?float {
    global $DB;
    if (empty($task->grade)) {
        return null;
    }
    if ($status !== WORKPLACETASK_STATUS_SATISFACTORY && $status !== WORKPLACETASK_STATUS_NOTYETSATISFACTORY) {
        return null;
    }
    if ($task->grade > 0) {
        return $status === WORKPLACETASK_STATUS_SATISFACTORY ? (float)$task->grade : 0.0;
    }
    // Scale: items are numbered 1..n.
    $scale = $DB->get_field('scale', 'scale', ['id' => -$task->grade]);
    if ($scale === false) {
        return null;
    }
    $count = count(explode(',', $scale));
    return $status === WORKPLACETASK_STATUS_SATISFACTORY ? (float)$count : 1.0;
}

/**
 * Creates or updates the grade item.
 *
 * @param stdClass $task Instance record (with optional cmidnumber)
 * @param array|string|null $grades Grades array, 'reset', or null
 * @return int GRADE_UPDATE_OK etc.
 */
function workplacetask_grade_item_update($task, $grades = null) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $params = ['itemname' => $task->name];
    if (isset($task->cmidnumber)) {
        $params['idnumber'] = $task->cmidnumber;
    }

    if ($task->grade > 0) {
        $params['gradetype'] = GRADE_TYPE_VALUE;
        $params['grademax'] = $task->grade;
        $params['grademin'] = 0;
    } else if ($task->grade < 0) {
        $params['gradetype'] = GRADE_TYPE_SCALE;
        $params['scaleid'] = -$task->grade;
    } else {
        $params['gradetype'] = GRADE_TYPE_NONE;
    }

    if ($grades === 'reset') {
        $params['reset'] = true;
        $grades = null;
    }

    return grade_update('mod/workplacetask', $task->course, 'mod', 'workplacetask', $task->id, 0, $grades, $params);
}

/**
 * Deletes the grade item.
 *
 * @param stdClass $task Instance record
 * @return int
 */
function workplacetask_grade_item_delete($task) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');
    return grade_update('mod/workplacetask', $task->course, 'mod', 'workplacetask', $task->id, 0, null, ['deleted' => 1]);
}

/**
 * Get user grades derived from sign-off status.
 *
 * @param stdClass $task Instance record
 * @param int $userid 0 for all users
 * @return array userid => grade object
 */
function workplacetask_get_user_grades($task, $userid = 0) {
    global $DB;
    $params = ['taskid' => $task->id];
    $sql = 'SELECT id, userid, status, graderid, timegraded, timemodified
              FROM {workplacetask_submission}
             WHERE workplacetaskid = :taskid';
    if ($userid) {
        $sql .= ' AND userid = :userid';
        $params['userid'] = $userid;
    }
    $grades = [];
    foreach ($DB->get_records_sql($sql, $params) as $sub) {
        $grades[$sub->userid] = (object)[
            'userid' => $sub->userid,
            'rawgrade' => workplacetask_status_to_grade($task, $sub->status),
            'usermodified' => $sub->graderid,
            'dategraded' => $sub->timegraded,
            'datesubmitted' => $sub->timemodified,
        ];
    }
    return $grades;
}

/**
 * Pushes grades to the gradebook.
 *
 * @param stdClass $task Instance record
 * @param int $userid 0 for all users
 * @param bool $nullifnone Write a null grade if the user has no submission
 */
function workplacetask_update_grades($task, $userid = 0, $nullifnone = true) {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    if (empty($task->grade)) {
        workplacetask_grade_item_update($task);
        return;
    }
    if ($grades = workplacetask_get_user_grades($task, $userid)) {
        workplacetask_grade_item_update($task, $grades);
    } else if ($userid && $nullifnone) {
        workplacetask_grade_item_update($task, [$userid => (object)['userid' => $userid, 'rawgrade' => null]]);
    } else {
        workplacetask_grade_item_update($task);
    }
}

/**
 * Supplies the custom completion rules to the course module cache.
 *
 * @param stdClass $coursemodule
 * @return cached_cm_info|false
 */
function workplacetask_get_coursemodule_info($coursemodule) {
    global $DB;
    $task = $DB->get_record(
        'workplacetask',
        ['id' => $coursemodule->instance],
        'id, name, intro, introformat, completionsatisfactory'
    );
    if (!$task) {
        return false;
    }
    $result = new cached_cm_info();
    $result->name = $task->name;
    if ($coursemodule->showdescription) {
        $result->content = format_module_intro('workplacetask', $task, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $result->customdata['customcompletionrules']['completionsatisfactory'] = $task->completionsatisfactory;
    }
    return $result;
}

/**
 * Lists the active completion rules for the course page.
 *
 * @param cm_info|stdClass $cm
 * @return array
 */
function mod_workplacetask_get_completion_active_rule_descriptions($cm) {
    if (empty($cm->customdata['customcompletionrules']) || $cm->completion != COMPLETION_TRACKING_AUTOMATIC) {
        return [];
    }
    $descriptions = [];
    if (!empty($cm->customdata['customcompletionrules']['completionsatisfactory'])) {
        $descriptions[] = get_string('completionsatisfactory_desc', 'workplacetask');
    }
    return $descriptions;
}

/**
 * Marks the activity viewed and fires the viewed event.
 *
 * @param stdClass $task
 * @param stdClass $course
 * @param cm_info|stdClass $cm
 * @param context_module $context
 */
function workplacetask_view($task, $course, $cm, $context) {
    global $CFG;
    require_once($CFG->libdir . '/completionlib.php');

    $event = \mod_workplacetask\event\course_module_viewed::create([
        'objectid' => $task->id,
        'context' => $context,
    ]);
    $event->add_record_snapshot('course', $course);
    $event->add_record_snapshot('workplacetask', $task);
    $event->trigger();

    $completion = new completion_info($course);
    $completion->set_module_viewed($cm);
}

/**
 * Serves submission evidence files.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool False if file not found / not allowed, does not return otherwise
 */
function workplacetask_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB, $USER;

    if ($context->contextlevel != CONTEXT_MODULE || !in_array($filearea, ['submission_evidence', 'attempt_evidence'], true)) {
        return false;
    }
    require_login($course, true, $cm);
    require_capability('mod/workplacetask:view', $context);

    $itemid = (int)array_shift($args);
    if ($filearea === 'attempt_evidence') {
        $submission = $DB->get_record_sql(
            'SELECT s.*
               FROM {workplacetask_submission} s
               JOIN {workplacetask_attempt} a ON a.submissionid = s.id
              WHERE a.id = :attemptid AND s.workplacetaskid = :taskid',
            ['attemptid' => $itemid, 'taskid' => $cm->instance]
        );
    } else {
        $submission = $DB->get_record('workplacetask_submission', ['id' => $itemid, 'workplacetaskid' => $cm->instance]);
    }
    if (!$submission) {
        return false;
    }
    if ($submission->userid != $USER->id) {
        if (!has_capability('mod/workplacetask:grade', $context)) {
            return false;
        }
        if (!workplacetask_can_access_user($cm, $course, $submission->userid)) {
            return false;
        }
    }

    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    $file = get_file_storage()->get_file(
        $context->id,
        'mod_workplacetask',
        $filearea,
        $itemid,
        $filepath,
        $filename
    );
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, 0, 0, true, $options);
}

/**
 * Whether the current user may see/sign off another user's work given the activity group mode.
 *
 * @param cm_info|stdClass $cm
 * @param stdClass $course
 * @param int $userid The student
 * @return bool
 */
function workplacetask_can_access_user($cm, $course, int $userid): bool {
    global $USER;
    if ($userid == $USER->id) {
        return true;
    }
    $context = context_module::instance($cm->id);
    if (
        groups_get_activity_groupmode($cm, $course) != SEPARATEGROUPS
            || has_capability('moodle/site:accessallgroups', $context)
    ) {
        return true;
    }
    $mine = groups_get_all_groups($course->id, $USER->id, $cm->groupingid, 'g.id');
    $theirs = groups_get_all_groups($course->id, $userid, $cm->groupingid, 'g.id');
    return (bool)array_intersect_key($mine, $theirs);
}

/**
 * Builds the form fields for course reset.
 *
 * @param MoodleQuickForm $mform
 */
function workplacetask_reset_course_form_definition(&$mform) {
    $mform->addElement('header', 'workplacetaskheader', get_string('modulenameplural', 'workplacetask'));
    $mform->addElement(
        'advcheckbox',
        'reset_workplacetask_submissions',
        get_string('resetsubmissions', 'workplacetask')
    );
}

/**
 * Course reset form defaults.
 *
 * @param stdClass $course
 * @return array
 */
function workplacetask_reset_course_form_defaults($course) {
    return ['reset_workplacetask_submissions' => 1];
}

/**
 * Resets user data in the course.
 *
 * @param stdClass $data Reset form data
 * @return array Status array
 */
function workplacetask_reset_userdata($data) {
    global $DB;
    $status = [];
    $component = get_string('modulenameplural', 'workplacetask');

    if (!empty($data->reset_workplacetask_submissions)) {
        $tasks = $DB->get_records('workplacetask', ['course' => $data->courseid]);
        $fs = get_file_storage();
        foreach ($tasks as $task) {
            if ($cm = get_coursemodule_from_instance('workplacetask', $task->id, $data->courseid, false, IGNORE_MISSING)) {
                $ctxid = context_module::instance($cm->id)->id;
                $fs->delete_area_files($ctxid, 'mod_workplacetask', 'submission_evidence');
                $fs->delete_area_files($ctxid, 'mod_workplacetask', 'attempt_evidence');
            }
            workplacetask_delete_attempts($task->id);
            $DB->delete_records('workplacetask_submission', ['workplacetaskid' => $task->id]);
            if (empty($data->reset_gradebook_grades)) {
                workplacetask_grade_item_update($task, 'reset');
            }
        }
        $status[] = ['component' => $component, 'item' => get_string('resetsubmissions', 'workplacetask'), 'error' => false];
    }
    return $status;
}

/**
 * Resets gradebook entries (called by core when grades are reset).
 *
 * @param int $courseid
 * @param string $type
 */
function workplacetask_reset_gradebook($courseid, $type = '') {
    global $DB;
    foreach ($DB->get_records('workplacetask', ['course' => $courseid]) as $task) {
        workplacetask_grade_item_update($task, 'reset');
    }
}

/**
 * Sends the "evidence submitted" notification to every grader who can see this student.
 *
 * @param stdClass $task
 * @param stdClass $submission
 * @param stdClass $course
 * @param cm_info|stdClass $cm
 */
function workplacetask_notify_graders($task, $submission, $course, $cm) {
    global $DB;

    $context = context_module::instance($cm->id);
    $student = $DB->get_record('user', ['id' => $submission->userid], '*', MUST_EXIST);
    $url = new moodle_url('/mod/workplacetask/signoff.php', ['id' => $cm->id, 'submissionid' => $submission->id]);

    $graders = get_enrolled_users($context, 'mod/workplacetask:grade', 0, 'u.*', null, 0, 0, true);
    $groupmode = groups_get_activity_groupmode($cm, $course);
    $studentgroups = groups_get_all_groups($course->id, $student->id, $cm->groupingid, 'g.id');

    foreach ($graders as $grader) {
        if ($grader->id == $student->id) {
            continue;
        }
        if ($groupmode == SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups', $context, $grader)) {
            $gradergroups = groups_get_all_groups($course->id, $grader->id, $cm->groupingid, 'g.id');
            if (!array_intersect_key($gradergroups, $studentgroups)) {
                continue;
            }
        }
        $a = (object)[
            'managername' => fullname($grader),
            'studentname' => fullname($student),
            'taskname' => format_string($task->name, true, ['context' => $context, 'escape' => false]),
            'link' => $url->out(false),
        ];
        $msg = new \core\message\message();
        $msg->courseid = $course->id;
        $msg->component = 'mod_workplacetask';
        $msg->name = 'submission_notification';
        $msg->userfrom = core_user::get_noreply_user();
        $msg->userto = $grader;
        $msg->subject = get_string('managernotify_subject', 'workplacetask', $a);
        $msg->fullmessage = get_string('managernotify_body', 'workplacetask', $a);
        $msg->fullmessageformat = FORMAT_PLAIN;
        $msg->fullmessagehtml = text_to_html(s($msg->fullmessage), false, false, true);
        $msg->smallmessage = $msg->subject;
        $msg->notification = 1;
        $msg->contexturl = $url->out(false);
        $msg->contexturlname = $a->taskname;
        message_send($msg);
    }
}

/**
 * Sends the sign-off outcome notification to the student.
 *
 * @param stdClass $task
 * @param stdClass $submission
 * @param stdClass $grader
 * @param cm_info|stdClass $cm
 */
function workplacetask_notify_student($task, $submission, $grader, $cm) {
    global $DB;

    $context = context_module::instance($cm->id);
    $student = $DB->get_record('user', ['id' => $submission->userid], '*', MUST_EXIST);
    $url = new moodle_url('/mod/workplacetask/view.php', ['id' => $cm->id]);

    $a = (object)[
        'studentname' => fullname($student),
        'managername' => fullname($grader),
        'taskname' => format_string($task->name, true, ['context' => $context, 'escape' => false]),
        'feedback' => (string)$submission->manager_comment,
        'link' => $url->out(false),
    ];
    $key = ($submission->status === WORKPLACETASK_STATUS_SATISFACTORY) ? 'studentnotify_body_s' : 'studentnotify_body_nys';

    $msg = new \core\message\message();
    $msg->courseid = $cm->course;
    $msg->component = 'mod_workplacetask';
    $msg->name = 'grading_notification';
    $msg->userfrom = $grader;
    $msg->userto = $student;
    $msg->subject = get_string('studentnotify_subject', 'workplacetask', $a);
    $msg->fullmessage = get_string($key, 'workplacetask', $a);
    $msg->fullmessageformat = FORMAT_PLAIN;
    $msg->fullmessagehtml = text_to_html(s($msg->fullmessage), false, false, true);
    $msg->smallmessage = $msg->subject;
    $msg->notification = 1;
    $msg->contexturl = $url->out(false);
    $msg->contexturlname = $a->taskname;
    message_send($msg);
}
