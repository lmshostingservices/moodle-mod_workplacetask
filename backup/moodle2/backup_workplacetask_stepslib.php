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
 * Backup structure for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_workplacetask_activity_structure_step extends backup_activity_structure_step {
    /**
     * Defines the backup structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $workplacetask = new backup_nested_element('workplacetask', ['id'], [
            'name', 'intro', 'introformat', 'instructions', 'competency_code', 'competency_name',
            'allow_resubmission', 'maxfiles', 'grade', 'completionsatisfactory', 'timecreated', 'timemodified',
        ]);
        $submissions = new backup_nested_element('submissions');
        $submission = new backup_nested_element('submission', ['id'], [
            'userid', 'status', 'student_comment', 'manager_comment', 'graderid',
            'timecreated', 'timemodified', 'timegraded',
        ]);
        $attempts = new backup_nested_element('attempts');
        $attempt = new backup_nested_element('attempt', ['id'], [
            'attemptnumber', 'student_comment', 'timesubmitted', 'declarationtime',
            'decision', 'manager_comment', 'graderid', 'timegraded',
        ]);
        $workplacetask->add_child($submissions);
        $submissions->add_child($submission);
        $submission->add_child($attempts);
        $attempts->add_child($attempt);

        $workplacetask->set_source_table('workplacetask', ['id' => backup::VAR_ACTIVITYID]);
        if ($userinfo) {
            $submission->set_source_table('workplacetask_submission', ['workplacetaskid' => backup::VAR_PARENTID], 'id ASC');
            $attempt->set_source_table('workplacetask_attempt', ['submissionid' => backup::VAR_PARENTID], 'attemptnumber ASC');
        }

        $submission->annotate_ids('user', 'userid');
        $submission->annotate_ids('user', 'graderid');
        $attempt->annotate_ids('user', 'graderid');

        $workplacetask->annotate_files('mod_workplacetask', 'intro', null);
        $submission->annotate_files('mod_workplacetask', 'submission_evidence', 'id');
        $attempt->annotate_files('mod_workplacetask', 'attempt_evidence', 'id');

        return $this->prepare_activity_structure($workplacetask);
    }
}
