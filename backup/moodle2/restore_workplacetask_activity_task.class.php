<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/workplacetask/backup/moodle2/restore_workplacetask_stepslib.php');

class restore_workplacetask_activity_task extends restore_activity_task {

    protected function define_my_settings() {
    }

    protected function define_my_steps() {
        $this->add_step(new restore_workplacetask_activity_structure_step('workplacetask_structure', 'workplacetask.xml'));
    }

    public static function define_decode_contents() {
        $contents = [];
        $contents[] = new restore_decode_content('workplacetask', ['intro'], 'workplacetask');
        return $contents;
    }

    public static function define_decode_rules() {
        $rules = [];
        $rules[] = new restore_decode_rule('WORKPLACETASKVIEWBYID', '/mod/workplacetask/view.php?id=$1', 'course_module');
        $rules[] = new restore_decode_rule('WORKPLACETASKINDEX', '/mod/workplacetask/index.php?id=$1', 'course');
        return $rules;
    }

    public static function define_restore_log_rules() {
        $rules = [];
        $rules[] = new restore_log_rule('workplacetask', 'add', 'view.php?id={course_module}', '{workplacetask}');
        $rules[] = new restore_log_rule('workplacetask', 'update', 'view.php?id={course_module}', '{workplacetask}');
        $rules[] = new restore_log_rule('workplacetask', 'view', 'view.php?id={course_module}', '{workplacetask}');
        return $rules;
    }

    public static function define_restore_log_rules_for_course() {
        $rules = [];
        $rules[] = new restore_log_rule('workplacetask', 'view all', 'index.php?id={course}', null);
        return $rules;
    }
}
