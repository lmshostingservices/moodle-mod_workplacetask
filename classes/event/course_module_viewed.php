<?php
namespace mod_workplacetask\event;
defined('MOODLE_INTERNAL') || die();

class course_module_viewed extends \core\event\course_module_viewed {
    public static function get_objectid_mapping() {
        return ['db' => 'workplacetask', 'restore' => 'workplacetask'];
    }
}
