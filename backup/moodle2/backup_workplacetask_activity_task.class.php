<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/workplacetask/backup/moodle2/backup_workplacetask_stepslib.php');

class backup_workplacetask_activity_task extends backup_activity_task {

    protected function define_my_settings() {
    }

    protected function define_my_steps() {
        $this->add_step(new backup_workplacetask_activity_structure_step('workplacetask_structure', 'workplacetask.xml'));
    }

    public static function encode_content_links($content) {
        global $CFG;
        $base = preg_quote($CFG->wwwroot, '/');
        $search = '/(' . $base . '\/mod\/workplacetask\/view.php\?id=)([0-9]+)/';
        $content = preg_replace($search, '$@WORKPLACETASKVIEWBYID*$2@$', $content);
        $search = '/(' . $base . '\/mod\/workplacetask\/index.php\?id=)([0-9]+)/';
        $content = preg_replace($search, '$@WORKPLACETASKINDEX*$2@$', $content);
        return $content;
    }
}
