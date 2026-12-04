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
 * Restore structure for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_workplacetask_activity_structure_step extends restore_activity_structure_step {
    /**
     * Defines the restore paths.
     *
     * @return array
     */
    protected function define_structure() {
        $paths = [new restore_path_element('workplacetask', '/activity/workplacetask')];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element('workplacetask_submission', '/activity/workplacetask/submissions/submission');
            $paths[] = new restore_path_element(
                'workplacetask_attempt',
                '/activity/workplacetask/submissions/submission/attempts/attempt'
            );
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restores the instance.
     *
     * @param array $data
     */
    protected function process_workplacetask($data) {
        global $DB;
        $data = (object)$data;
        $data->course = $this->get_courseid();
        $data->timecreated = $this->apply_date_offset($data->timecreated);
        $data->timemodified = $this->apply_date_offset($data->timemodified);
        if (!isset($data->completionsatisfactory)) {
            $data->completionsatisfactory = 0;
        }
        if ($data->grade < 0) {
            $data->grade = -($this->get_mappingid('scale', abs($data->grade)));
        }
        $newitemid = $DB->insert_record('workplacetask', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Restores a submission.
     *
     * @param array $data
     */
    protected function process_workplacetask_submission($data) {
        global $DB;
        $data = (object)$data;
        $oldid = $data->id;
        $data->workplacetaskid = $this->get_new_parentid('workplacetask');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        $data->graderid = !empty($data->graderid) ? ($this->get_mappingid('user', $data->graderid) ?: null) : null;
        $data->timecreated = $this->apply_date_offset($data->timecreated);
        $data->timemodified = $data->timemodified ? $this->apply_date_offset($data->timemodified) : null;
        $data->timegraded = $data->timegraded ? $this->apply_date_offset($data->timegraded) : null;

        $newitemid = $DB->insert_record('workplacetask_submission', $data);
        $this->set_mapping('workplacetask_submission', $oldid, $newitemid, true);
    }

    /**
     * Restores an attempt in the assessment record.
     *
     * @param array $data
     */
    protected function process_workplacetask_attempt($data) {
        global $DB;
        $data = (object)$data;
        $oldid = $data->id;
        $data->submissionid = $this->get_new_parentid('workplacetask_submission');
        if (!$data->submissionid) {
            return;
        }
        $data->graderid = !empty($data->graderid) ? ($this->get_mappingid('user', $data->graderid) ?: null) : null;
        $data->timesubmitted = $this->apply_date_offset($data->timesubmitted);
        $data->declarationtime = $data->declarationtime ? $this->apply_date_offset($data->declarationtime) : 0;
        $data->timegraded = $data->timegraded ? $this->apply_date_offset($data->timegraded) : null;
        $newitemid = $DB->insert_record('workplacetask_attempt', $data);
        $this->set_mapping('workplacetask_attempt', $oldid, $newitemid, true);
    }

    /**
     * Restores files after the structure.
     */
    protected function after_execute() {
        $this->add_related_files('mod_workplacetask', 'intro', null);
        $this->add_related_files('mod_workplacetask', 'submission_evidence', 'workplacetask_submission');
        $this->add_related_files('mod_workplacetask', 'attempt_evidence', 'workplacetask_attempt');
        $this->seed_missing_attempts();
    }

    /**
     * Backups made before 1.2.0 have no assessment record: start one from each restored submission.
     */
    protected function seed_missing_attempts() {
        global $DB;
        if (!$this->get_setting_value('userinfo')) {
            return;
        }
        $taskid = $this->task->get_activityid();
        $context = context_module::instance($this->task->get_moduleid());
        $sql = "SELECT s.*
                  FROM {workplacetask_submission} s
             LEFT JOIN {workplacetask_attempt} a ON a.submissionid = s.id
                 WHERE s.workplacetaskid = :taskid AND s.status <> :notsubmitted AND a.id IS NULL";
        $subs = $DB->get_records_sql($sql, ['taskid' => $taskid, 'notsubmitted' => 'notsubmitted']);
        foreach ($subs as $sub) {
            $decided = in_array($sub->status, ['satisfactory', 'notyetsatisfactory'], true);
            $attemptid = $DB->insert_record('workplacetask_attempt', (object)[
                'submissionid' => $sub->id,
                'attemptnumber' => 1,
                'student_comment' => $sub->student_comment,
                'timesubmitted' => (int)($sub->timemodified ?: $sub->timecreated),
                'declarationtime' => 0,
                'decision' => $decided ? $sub->status : null,
                'manager_comment' => $decided ? $sub->manager_comment : null,
                'graderid' => $decided ? $sub->graderid : null,
                'timegraded' => $decided ? $sub->timegraded : null,
            ]);
            \mod_workplacetask\local\api::copy_evidence_to_attempt($context, (int)$sub->id, (int)$attemptid);
        }
    }
}
