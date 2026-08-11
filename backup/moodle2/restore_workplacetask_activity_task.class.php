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
 * mod_workplacetask file.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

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
