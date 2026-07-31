<?php
namespace mod_workplacetask\event;
defined('MOODLE_INTERNAL') || die();

class submission_graded extends \core\event\base {
    protected function init() {
        $this->data['crud']        = 'u';
        $this->data['edulevel']    = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'workplacetask_submission';
    }
    public static function get_name() {
        return get_string('eventsubmission_graded', 'workplacetask');
    }
    public function get_description() {
        return "The user with id '{$this->userid}' signed off workplace task submission id '{$this->objectid}' in course module '{$this->contextinstanceid}'.";
    }
    public function get_url() {
        return new \moodle_url('/mod/workplacetask/signoff.php', [
            'id'           => $this->contextinstanceid,
            'submissionid' => $this->objectid,
        ]);
    }
    public static function get_objectid_mapping() {
        return ['db' => 'workplacetask_submission', 'restore' => 'workplacetask_submission'];
    }
}
