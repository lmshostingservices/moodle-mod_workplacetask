<?php
defined('MOODLE_INTERNAL') || die();

class backup_workplacetask_activity_structure_step extends backup_activity_structure_step {

    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $workplacetask = new backup_nested_element('workplacetask', ['id'], [
            'course', 'name', 'intro', 'introformat',
            'instructions', 'competency_code', 'competency_name',
            'allow_resubmission', 'maxfiles', 'grade',
            'timecreated', 'timemodified',
        ]);

        $submissions = new backup_nested_element('submissions');
        $submission  = new backup_nested_element('submission', ['id'], [
            'workplacetaskid', 'userid', 'status',
            'student_comment', 'manager_comment', 'graderid',
            'timecreated', 'timemodified', 'timegraded',
        ]);

        $workplacetask->add_child($submissions);
        $submissions->add_child($submission);

        $workplacetask->set_source_table('workplacetask', ['id' => backup::VAR_ACTIVITYID]);

        if ($userinfo) {
            $submission->set_source_table('workplacetask_submission', ['workplacetaskid' => backup::VAR_PARENTID], 'id ASC');
            $submission->annotate_ids('user', 'userid');
            $submission->annotate_ids('user', 'graderid');
        }

        return $this->prepare_activity_structure($workplacetask);
    }
}
