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

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/workplacetask/backup/moodle2/restore_workplacetask_stepslib.php');

/**
 * Restore task for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_workplacetask_activity_task extends restore_activity_task {
    /**
     * No specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Adds the structure step.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_workplacetask_activity_structure_step('workplacetask_structure', 'workplacetask.xml'));
    }

    /**
     * Content fields that may contain encoded links.
     *
     * @return array
     */
    public static function define_decode_contents() {
        return [new restore_decode_content('workplacetask', ['intro', 'instructions'], 'workplacetask')];
    }

    /**
     * Link decoding rules.
     *
     * @return array
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('WORKPLACETASKVIEWBYID', '/mod/workplacetask/view.php?id=$1', 'course_module'),
            new restore_decode_rule('WORKPLACETASKINDEX', '/mod/workplacetask/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Legacy log restore rules.
     *
     * @return array
     */
    public static function define_restore_log_rules() {
        return [
            new restore_log_rule('workplacetask', 'add', 'view.php?id={course_module}', '{workplacetask}'),
            new restore_log_rule('workplacetask', 'update', 'view.php?id={course_module}', '{workplacetask}'),
            new restore_log_rule('workplacetask', 'view', 'view.php?id={course_module}', '{workplacetask}'),
        ];
    }

    /**
     * Legacy course log restore rules.
     *
     * @return array
     */
    public static function define_restore_log_rules_for_course() {
        return [new restore_log_rule('workplacetask', 'view all', 'index.php?id={course}', null)];
    }
}
