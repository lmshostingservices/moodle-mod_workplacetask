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
