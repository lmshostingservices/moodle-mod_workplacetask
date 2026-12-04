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

namespace mod_workplacetask\event;

/**
 * Fired when a manager or teacher records a sign-off decision.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submission_graded extends \core\event\base {
    /**
     * Init.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'workplacetask_submission';
    }

    /**
     * Event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventsubmission_graded', 'workplacetask');
    }

    /**
     * Event description.
     *
     * @return string
     */
    public function get_description() {
        $decision = !empty($this->other['decision']) ? " as '{$this->other['decision']}'" : '';
        $previous = !empty($this->other['previousdecision'])
            ? " (revising an earlier '{$this->other['previousdecision']}' decision)" : '';
        return "The user with id '{$this->userid}' signed off the workplace task submission with id '{$this->objectid}'" .
            "{$decision}{$previous} for the user with id '{$this->relateduserid}' " .
            "in the course module with id '{$this->contextinstanceid}'.";
    }

    /**
     * Related URL.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/workplacetask/signoff.php', [
            'id' => $this->contextinstanceid,
            'submissionid' => $this->objectid,
        ]);
    }

    /**
     * Validates event data.
     *
     * The 'other' array holds 'decision' (satisfactory|notyetsatisfactory), 'previousdecision' (null unless
     * an earlier decision was revised) and 'attemptnumber'. Events logged before 1.2.0 have no 'other' data.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The \'relateduserid\' must be set.');
        }
        if ($this->contextlevel != CONTEXT_MODULE) {
            throw new \coding_exception('Context level must be CONTEXT_MODULE.');
        }
    }

    /**
     * Restore mapping for objectid.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'workplacetask_submission', 'restore' => 'workplacetask_submission'];
    }

    /**
     * No 'other' data to map.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
