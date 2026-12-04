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

namespace mod_workplacetask\completion;

use core_completion\activity_custom_completion;

/**
 * Custom completion rules for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class custom_completion extends activity_custom_completion {
    /**
     * Fetches the completion state for a given completion rule.
     *
     * @param string $rule
     * @return int COMPLETION_COMPLETE or COMPLETION_INCOMPLETE
     */
    public function get_state(string $rule): int {
        global $DB;
        $this->validate_rule($rule);

        $status = $DB->get_field('workplacetask_submission', 'status', [
            'workplacetaskid' => $this->cm->instance,
            'userid' => $this->userid,
        ]);
        return $status === 'satisfactory' ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * Rules this module defines.
     *
     * @return array
     */
    public static function get_defined_custom_rules(): array {
        return ['completionsatisfactory'];
    }

    /**
     * Human-readable rule descriptions.
     *
     * @return array
     */
    public function get_custom_rule_descriptions(): array {
        return ['completionsatisfactory' => get_string('completiondetail:satisfactory', 'workplacetask')];
    }

    /**
     * Display order of all completion rules for this module.
     *
     * @return array
     */
    public function get_sort_order(): array {
        return ['completionview', 'completionusegrade', 'completionpassgrade', 'completionsatisfactory'];
    }
}
