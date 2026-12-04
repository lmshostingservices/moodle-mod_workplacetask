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

namespace mod_workplacetask\local;

use context_module;
use moodle_exception;
use stdClass;

/**
 * Business logic for submitting evidence and recording sign-offs.
 *
 * Every submission and every decision is kept in {workplacetask_attempt} so the full assessment
 * record (evidence, declaration, assessor, feedback, dates) survives resubmission.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class api {
    /** @var int Seconds to wait for the per-student lock. */
    public const LOCK_TIMEOUT = 10;

    /**
     * Whether the student may (re)submit evidence now.
     *
     * @param stdClass $task
     * @param stdClass|null $submission
     * @return bool
     */
    public static function can_submit(stdClass $task, ?stdClass $submission): bool {
        return self::submit_blocker($task, $submission) === null;
    }

    /**
     * Why the student cannot submit now, as a language string key, or null if they can.
     *
     * @param stdClass $task
     * @param stdClass|null $submission
     * @return string|null
     */
    public static function submit_blocker(stdClass $task, ?stdClass $submission): ?string {
        $status = $submission ? $submission->status : WORKPLACETASK_STATUS_NOTSUBMITTED;
        switch ($status) {
            case WORKPLACETASK_STATUS_NOTSUBMITTED:
                return null;
            case WORKPLACETASK_STATUS_NOTYETSATISFACTORY:
                return empty($task->allow_resubmission) ? 'resubmissionnotallowed' : null;
            case WORKPLACETASK_STATUS_SUBMITTED:
                return 'awaitingsignoff';
            default:
                return 'alreadysatisfactory';
        }
    }

    /**
     * Whether a sign-off can be recorded for this submission.
     *
     * A submission awaiting sign-off can be decided. A Not Yet Satisfactory decision can be revised
     * by an assessor (for example after observing the task in person); the revision is logged.
     * A Satisfactory decision is final.
     *
     * @param stdClass $submission
     * @return bool
     */
    public static function can_signoff(stdClass $submission): bool {
        return self::signoff_blocker($submission) === null;
    }

    /**
     * Why this submission cannot be signed off, as a language string key, or null if it can.
     *
     * @param stdClass $submission
     * @param int|null $graderid If given, also refuse when the grader is the student
     * @return string|null
     */
    public static function signoff_blocker(stdClass $submission, ?int $graderid = null): ?string {
        if ($graderid !== null && (int)$submission->userid === $graderid) {
            return 'cannotsignoffown';
        }
        switch ($submission->status) {
            case WORKPLACETASK_STATUS_SUBMITTED:
            case WORKPLACETASK_STATUS_NOTYETSATISFACTORY:
                return null;
            case WORKPLACETASK_STATUS_SATISFACTORY:
                return 'alreadysatisfactory';
            default:
                return 'nothingtosignoff';
        }
    }

    /**
     * Latest attempt for a submission, or null.
     *
     * @param int $submissionid
     * @return stdClass|null
     */
    public static function latest_attempt(int $submissionid): ?stdClass {
        global $DB;
        $records = $DB->get_records(
            'workplacetask_attempt',
            ['submissionid' => $submissionid],
            'attemptnumber DESC',
            '*',
            0,
            1
        );
        return $records ? reset($records) : null;
    }

    /**
     * All attempts for a submission, newest first.
     *
     * @param int $submissionid
     * @return stdClass[]
     */
    public static function get_attempts(int $submissionid): array {
        global $DB;
        return array_values($DB->get_records('workplacetask_attempt', ['submissionid' => $submissionid], 'attemptnumber DESC'));
    }

    /**
     * Copies the submission's current evidence files into an attempt's history area.
     *
     * @param \context $context
     * @param int $submissionid
     * @param int $attemptid
     */
    public static function copy_evidence_to_attempt(\context $context, int $submissionid, int $attemptid): void {
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_workplacetask', 'attempt_evidence', $attemptid);
        $files = $fs->get_area_files($context->id, 'mod_workplacetask', 'submission_evidence', $submissionid, 'id', false);
        foreach ($files as $file) {
            $fs->create_file_from_storedfile(['filearea' => 'attempt_evidence', 'itemid' => $attemptid], $file);
        }
    }

    /**
     * Gets the per-student lock that serialises submissions and sign-offs.
     *
     * @param int $taskid
     * @param int $userid
     * @return \core\lock\lock
     */
    protected static function get_lock(int $taskid, int $userid): \core\lock\lock {
        $factory = \core\lock\lock_config::get_lock_factory('mod_workplacetask');
        $lock = $factory->get_lock("submission_{$taskid}_{$userid}", self::LOCK_TIMEOUT);
        if (!$lock) {
            throw new moodle_exception('locktimeout');
        }
        return $lock;
    }

    /**
     * Saves a student's (re)submission and opens a new attempt in the assessment record.
     *
     * @param stdClass $task
     * @param \cm_info|stdClass $cm
     * @param stdClass $course
     * @param int $userid
     * @param string $comment
     * @param int|null $draftitemid Draft area holding the evidence files (null = leave files alone)
     * @param int|null $declarationtime When the authenticity declaration was accepted (null = now)
     * @return stdClass The submission
     */
    public static function submit(
        stdClass $task,
        $cm,
        stdClass $course,
        int $userid,
        string $comment,
        ?int $draftitemid,
        ?int $declarationtime = null
    ): stdClass {
        global $DB;
        $context = context_module::instance($cm->id);
        $now = time();

        $lock = self::get_lock((int)$task->id, $userid);
        try {
            $submission = $DB->get_record('workplacetask_submission', ['workplacetaskid' => $task->id, 'userid' => $userid]);
            if ($blocker = self::submit_blocker($task, $submission ?: null)) {
                throw new moodle_exception($blocker, 'workplacetask');
            }

            $transaction = $DB->start_delegated_transaction();
            if ($submission) {
                $submission->status = WORKPLACETASK_STATUS_SUBMITTED;
                $submission->student_comment = $comment;
                $submission->timemodified = $now;
                $DB->update_record('workplacetask_submission', $submission);
            } else {
                $submission = (object)[
                    'workplacetaskid' => $task->id,
                    'userid' => $userid,
                    'status' => WORKPLACETASK_STATUS_SUBMITTED,
                    'student_comment' => $comment,
                    'timecreated' => $now,
                    'timemodified' => $now,
                ];
                $submission->id = $DB->insert_record('workplacetask_submission', $submission);
            }

            $last = self::latest_attempt((int)$submission->id);
            $attempt = (object)[
                'submissionid' => $submission->id,
                'attemptnumber' => $last ? $last->attemptnumber + 1 : 1,
                'student_comment' => $comment,
                'timesubmitted' => $now,
                'declarationtime' => $declarationtime ?? $now,
            ];
            $attempt->id = $DB->insert_record('workplacetask_attempt', $attempt);

            if ($draftitemid !== null) {
                file_save_draft_area_files(
                    $draftitemid,
                    $context->id,
                    'mod_workplacetask',
                    'submission_evidence',
                    $submission->id,
                    \mod_workplacetask\form\submit_form::file_options((int)$task->maxfiles, $course)
                );
            }
            self::copy_evidence_to_attempt($context, (int)$submission->id, (int)$attempt->id);
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }

        // Any earlier Not Yet Satisfactory grade is cleared while the new evidence awaits sign-off.
        workplacetask_update_grades($task, $userid);

        \mod_workplacetask\event\submission_submitted::create([
            'objectid' => $submission->id,
            'context' => $context,
            'relateduserid' => $userid,
            'other' => ['attemptnumber' => (int)$attempt->attemptnumber],
        ])->trigger();

        workplacetask_notify_graders($task, $submission, $course, $cm);
        return $submission;
    }

    /**
     * Records a sign-off decision, updating the assessment record, grade, completion, log and the student.
     *
     * @param stdClass $task
     * @param \cm_info|stdClass $cm
     * @param stdClass $course
     * @param stdClass $submission
     * @param string $decision satisfactory|notyetsatisfactory
     * @param string $comment
     * @param stdClass $grader
     * @param int|null $expectedattemptid The attempt the grader was looking at; rejected if it is no longer current
     * @param string|null $expectedstatus The status the grader was looking at; rejected if it has changed
     * @return stdClass The updated submission
     */
    public static function signoff(
        stdClass $task,
        $cm,
        stdClass $course,
        stdClass $submission,
        string $decision,
        string $comment,
        stdClass $grader,
        ?int $expectedattemptid = null,
        ?string $expectedstatus = null
    ): stdClass {
        global $DB, $CFG;
        require_once($CFG->libdir . '/completionlib.php');

        if (!in_array($decision, [WORKPLACETASK_STATUS_SATISFACTORY, WORKPLACETASK_STATUS_NOTYETSATISFACTORY], true)) {
            throw new \coding_exception('Invalid sign-off decision: ' . $decision);
        }
        $comment = trim($comment);
        if ($decision === WORKPLACETASK_STATUS_NOTYETSATISFACTORY && $comment === '') {
            throw new moodle_exception('feedbackrequired', 'workplacetask');
        }
        $context = context_module::instance($cm->id);

        $lock = self::get_lock((int)$task->id, (int)$submission->userid);
        try {
            // Re-read under the lock: another assessor or a resubmission may have changed it.
            $submission = $DB->get_record('workplacetask_submission', ['id' => $submission->id], '*', MUST_EXIST);
            if ($blocker = self::signoff_blocker($submission, (int)$grader->id)) {
                throw new moodle_exception($blocker, 'workplacetask');
            }
            $attempt = self::latest_attempt((int)$submission->id);
            if (
                ($expectedattemptid !== null && (!$attempt || (int)$attempt->id !== $expectedattemptid))
                    || ($expectedstatus !== null && $submission->status !== $expectedstatus)
            ) {
                throw new moodle_exception('signoffstale', 'workplacetask');
            }
            $previousdecision = ($submission->status === WORKPLACETASK_STATUS_SUBMITTED) ? null : $submission->status;
            $now = time();

            $transaction = $DB->start_delegated_transaction();
            $submission->status = $decision;
            $submission->manager_comment = $comment;
            $submission->graderid = $grader->id;
            $submission->timegraded = $now;
            $DB->update_record('workplacetask_submission', $submission);

            if (!$attempt) {
                // Defensive: a submission without history (should not happen after upgrade).
                $attempt = (object)[
                    'submissionid' => $submission->id,
                    'attemptnumber' => 1,
                    'student_comment' => $submission->student_comment,
                    'timesubmitted' => (int)($submission->timemodified ?: $submission->timecreated),
                    'declarationtime' => 0,
                ];
                $attempt->id = $DB->insert_record('workplacetask_attempt', $attempt);
            }
            $attempt->decision = $decision;
            $attempt->manager_comment = $comment;
            $attempt->graderid = $grader->id;
            $attempt->timegraded = $now;
            $DB->update_record('workplacetask_attempt', $attempt);
            $transaction->allow_commit();
        } finally {
            $lock->release();
        }

        workplacetask_update_grades($task, $submission->userid);

        $completion = new \completion_info($course);
        if ($completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
            $completion->update_state($cm, COMPLETION_UNKNOWN, $submission->userid);
        }

        \mod_workplacetask\event\submission_graded::create([
            'objectid' => $submission->id,
            'context' => $context,
            'relateduserid' => $submission->userid,
            'other' => [
                'decision' => $decision,
                'previousdecision' => $previousdecision,
                'attemptnumber' => (int)$attempt->attemptnumber,
            ],
        ])->trigger();

        workplacetask_notify_student($task, $submission, $grader, $cm);
        return $submission;
    }
}
