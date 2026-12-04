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

namespace mod_workplacetask\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy Subsystem implementation for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describes the personal data stored.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('workplacetask_submission', [
            'userid' => 'privacy:metadata:workplacetask_submission:userid',
            'status' => 'privacy:metadata:workplacetask_submission:status',
            'student_comment' => 'privacy:metadata:workplacetask_submission:student_comment',
            'manager_comment' => 'privacy:metadata:workplacetask_submission:manager_comment',
            'graderid' => 'privacy:metadata:workplacetask_submission:graderid',
            'timecreated' => 'privacy:metadata:workplacetask_submission:timecreated',
            'timemodified' => 'privacy:metadata:workplacetask_submission:timemodified',
            'timegraded' => 'privacy:metadata:workplacetask_submission:timegraded',
        ], 'privacy:metadata:workplacetask_submission');
        $collection->add_database_table('workplacetask_attempt', [
            'student_comment' => 'privacy:metadata:workplacetask_attempt:student_comment',
            'timesubmitted' => 'privacy:metadata:workplacetask_attempt:timesubmitted',
            'declarationtime' => 'privacy:metadata:workplacetask_attempt:declarationtime',
            'decision' => 'privacy:metadata:workplacetask_attempt:decision',
            'manager_comment' => 'privacy:metadata:workplacetask_attempt:manager_comment',
            'graderid' => 'privacy:metadata:workplacetask_attempt:graderid',
            'timegraded' => 'privacy:metadata:workplacetask_attempt:timegraded',
        ], 'privacy:metadata:workplacetask_attempt');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * Contexts holding data for a user (as submitter or as grader).
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {workplacetask_submission} s ON s.workplacetaskid = cm.instance
                 WHERE s.userid = :userid OR s.graderid = :graderid";
        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_MODULE,
            'modname' => 'workplacetask',
            'userid' => $userid,
            'graderid' => $userid,
        ]);
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {workplacetask_submission} s ON s.workplacetaskid = cm.instance
                  JOIN {workplacetask_attempt} a ON a.submissionid = s.id
                 WHERE a.graderid = :graderid";
        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_MODULE,
            'modname' => 'workplacetask',
            'graderid' => $userid,
        ]);
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $params = ['cmid' => $context->instanceid, 'modname' => 'workplacetask'];
        $base = "FROM {course_modules} cm
                 JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                 JOIN {workplacetask_submission} s ON s.workplacetaskid = cm.instance
                WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', "SELECT s.userid $base", $params);
        $userlist->add_from_sql('graderid', "SELECT s.graderid $base AND s.graderid IS NOT NULL", $params);
        $attemptbase = "FROM {course_modules} cm
                        JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                        JOIN {workplacetask_submission} s ON s.workplacetaskid = cm.instance
                        JOIN {workplacetask_attempt} a ON a.submissionid = s.id
                       WHERE cm.id = :cmid AND a.graderid IS NOT NULL";
        $userlist->add_from_sql('graderid', "SELECT a.graderid $attemptbase", $params);
    }

    /**
     * Exports the user's submissions, evidence and sign-offs they made.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;

        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('workplacetask', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $subs = $DB->get_records_select(
                'workplacetask_submission',
                'workplacetaskid = :taskid AND (userid = :userid OR graderid = :graderid
                    OR id IN (SELECT submissionid FROM {workplacetask_attempt} WHERE graderid = :attemptgraderid))',
                ['taskid' => $cm->instance, 'userid' => $userid, 'graderid' => $userid, 'attemptgraderid' => $userid]
            );
            if (!$subs) {
                continue;
            }
            helper::export_context_files($context, $contextlist->get_user());
            $contextdata = helper::get_context_data($context, $contextlist->get_user());
            writer::with_context($context)->export_data([], $contextdata);

            foreach ($subs as $sub) {
                $own = ($sub->userid == $userid);
                $subcontext = [get_string('privacy:submissionpath', 'workplacetask'), $sub->id];
                $data = (object)[
                    'status' => get_string('status_' . $sub->status, 'workplacetask'),
                    'manager_comment' => $sub->manager_comment,
                    'signedoffbyyou' => transform::yesno($sub->graderid == $userid),
                    'timegraded' => $sub->timegraded ? transform::datetime($sub->timegraded) : null,
                ];
                if ($own) {
                    $data->student_comment = $sub->student_comment;
                    $data->timecreated = transform::datetime($sub->timecreated);
                    $data->timemodified = $sub->timemodified ? transform::datetime($sub->timemodified) : null;
                    writer::with_context($context)->export_area_files(
                        $subcontext,
                        'mod_workplacetask',
                        'submission_evidence',
                        $sub->id
                    );
                }
                if ($own || $sub->graderid == $userid) {
                    writer::with_context($context)->export_data($subcontext, $data);
                }

                foreach ($DB->get_records('workplacetask_attempt', ['submissionid' => $sub->id], 'attemptnumber ASC') as $a) {
                    if (!$own && $a->graderid != $userid) {
                        continue;
                    }
                    $attemptcontext = array_merge(
                        $subcontext,
                        [get_string('privacy:attemptpath', 'workplacetask'), $a->attemptnumber]
                    );
                    $adata = (object)[
                        'decision' => $a->decision ? get_string('status_' . $a->decision, 'workplacetask') : null,
                        'manager_comment' => $a->manager_comment,
                        'signedoffbyyou' => transform::yesno($a->graderid == $userid),
                        'timegraded' => $a->timegraded ? transform::datetime($a->timegraded) : null,
                    ];
                    if ($own) {
                        $adata->student_comment = $a->student_comment;
                        $adata->timesubmitted = transform::datetime($a->timesubmitted);
                        $adata->declarationtime = $a->declarationtime ? transform::datetime($a->declarationtime) : null;
                        writer::with_context($context)->export_area_files(
                            $attemptcontext,
                            'mod_workplacetask',
                            'attempt_evidence',
                            $a->id
                        );
                    }
                    writer::with_context($context)->export_data($attemptcontext, $adata);
                }
            }
        }
    }

    /**
     * Deletes all user data in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('workplacetask', $context->instanceid);
        if (!$cm) {
            return;
        }
        get_file_storage()->delete_area_files($context->id, 'mod_workplacetask', 'submission_evidence');
        get_file_storage()->delete_area_files($context->id, 'mod_workplacetask', 'attempt_evidence');
        $DB->delete_records_select(
            'workplacetask_attempt',
            'submissionid IN (SELECT id FROM {workplacetask_submission} WHERE workplacetaskid = ?)',
            [$cm->instance]
        );
        $DB->delete_records('workplacetask_submission', ['workplacetaskid' => $cm->instance]);
    }

    /**
     * Deletes one user's data in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::delete_users_in_context($context, [$userid]);
        }
    }

    /**
     * Deletes several users' data in one context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        self::delete_users_in_context($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Removes submissions + evidence of the given users and anonymises their sign-offs of others.
     *
     * @param \context $context
     * @param int[] $userids
     */
    protected static function delete_users_in_context(\context $context, array $userids) {
        global $DB;
        if (!$context instanceof \context_module || !$userids) {
            return;
        }
        $cm = get_coursemodule_from_id('workplacetask', $context->instanceid);
        if (!$cm) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['taskid'] = $cm->instance;

        $subids = $DB->get_fieldset_select(
            'workplacetask_submission',
            'id',
            "workplacetaskid = :taskid AND userid $insql",
            $params
        );
        $fs = get_file_storage();
        foreach ($subids as $subid) {
            $fs->delete_area_files($context->id, 'mod_workplacetask', 'submission_evidence', $subid);
            $attemptids = $DB->get_fieldset_select('workplacetask_attempt', 'id', 'submissionid = ?', [$subid]);
            foreach ($attemptids as $attemptid) {
                $fs->delete_area_files($context->id, 'mod_workplacetask', 'attempt_evidence', $attemptid);
            }
            $DB->delete_records('workplacetask_attempt', ['submissionid' => $subid]);
        }
        $DB->delete_records_select('workplacetask_submission', "workplacetaskid = :taskid AND userid $insql", $params);

        // The sign-off decision belongs to the student's record; only unlink the grader's identity.
        $DB->set_field_select(
            'workplacetask_submission',
            'graderid',
            null,
            "workplacetaskid = :taskid AND graderid $insql",
            $params
        );
        $DB->set_field_select(
            'workplacetask_attempt',
            'graderid',
            null,
            "graderid $insql AND submissionid IN (SELECT id FROM {workplacetask_submission} WHERE workplacetaskid = :taskid)",
            $params
        );
    }
}
