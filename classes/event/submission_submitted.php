<?php
namespace mod_workplacetask\event;
defined('MOODLE_INTERNAL') || die();

class submission_submitted extends \core\event\base {
    protected function init() {
        $this->data['crud']        = 'c';
        $this->data['edulevel']    = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'workplacetask_submission';
    }
    public static function get_name() {
        return get_string('eventsubmission_submitted', 'workplacetask');
    }
    public function get_description() {
        return "The user with id '{$this->userid}' submitted evidence for workplace task with course module id '{$this->contextinstanceid}'.";
    }
    public function get_url() {
        return new \moodle_url('/mod/workplacetask/view.php', ['id' => $this->contextinstanceid]);
    }
    public static function get_objectid_mapping() {
        return ['db' => 'workplacetask_submission', 'restore' => 'workplacetask_submission'];
    }
}
