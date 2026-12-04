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

namespace mod_workplacetask\task;

/**
 * One-off task queued by the 1.2.0 upgrade.
 *
 * For every workplace task it copies the current evidence into the assessment history, rewrites the
 * grade item and grades from the sign-off status, and recalculates activity completion. This clears
 * completion that 1.0.x granted on a Not Yet Satisfactory outcome.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class post_upgrade_resync extends \core\task\adhoc_task {
    /**
     * Task name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('taskpostupgraderesync', 'mod_workplacetask');
    }

    /**
     * Run the task.
     */
    public function execute() {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/workplacetask/lib.php');
        require_once($CFG->libdir . '/completionlib.php');

        $tasks = $DB->get_records('workplacetask', null, 'id ASC');
        foreach ($tasks as $task) {
            $cm = get_coursemodule_from_instance('workplacetask', $task->id, $task->course, false, IGNORE_MISSING);
            if (!$cm) {
                continue;
            }
            mtrace("Workplace task {$task->id} (course {$task->course})");
            $context = \context_module::instance($cm->id);
            self::copy_evidence_to_history($task, $context);

            $task->cmidnumber = $cm->idnumber;
            workplacetask_grade_item_update($task);
            workplacetask_update_grades($task, 0, false);

            if ($cm->completion == COMPLETION_TRACKING_AUTOMATIC) {
                $course = get_course($task->course);
                $completion = new \completion_info($course);
                $cminfo = get_fast_modinfo($course)->get_cm($cm->id);
                $userids = $DB->get_fieldset_select('workplacetask_submission', 'userid', 'workplacetaskid = ?', [$task->id]);
                foreach ($userids as $userid) {
                    $completion->update_state($cminfo, COMPLETION_UNKNOWN, $userid);
                }
            }
        }
    }

    /**
     * Copies each submission's current evidence into its latest attempt if that attempt has no files yet.
     *
     * @param \stdClass $task
     * @param \context_module $context
     */
    protected static function copy_evidence_to_history(\stdClass $task, \context_module $context): void {
        global $DB;
        $fs = get_file_storage();
        $sql = "SELECT a.id AS attemptid, s.id AS submissionid
                  FROM {workplacetask_attempt} a
                  JOIN {workplacetask_submission} s ON s.id = a.submissionid
                 WHERE s.workplacetaskid = :taskid
                   AND a.attemptnumber = (SELECT MAX(a2.attemptnumber)
                                            FROM {workplacetask_attempt} a2
                                           WHERE a2.submissionid = s.id)";
        foreach ($DB->get_records_sql($sql, ['taskid' => $task->id]) as $row) {
            if (!$fs->is_area_empty($context->id, 'mod_workplacetask', 'attempt_evidence', $row->attemptid)) {
                continue;
            }
            \mod_workplacetask\local\api::copy_evidence_to_attempt($context, (int)$row->submissionid, (int)$row->attemptid);
        }
    }
}
