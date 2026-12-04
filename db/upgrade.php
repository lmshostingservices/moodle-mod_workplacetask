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
 * Upgrade steps for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Execute mod_workplacetask upgrade from the given old version.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_workplacetask_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026072200) {
        upgrade_mod_savepoint(true, 2026072200, 'workplacetask');
    }

    if ($oldversion < 2026101400) {
        // Add the "complete on Satisfactory sign-off" completion rule.
        $table = new xmldb_table('workplacetask');
        $field = new xmldb_field('completionsatisfactory', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'grade');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Every existing activity with automatic completion was documented as completing on a
        // Satisfactory sign-off. Turn the new rule on for them so that intent is actually enforced.
        $sql = "SELECT cm.instance
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module
                 WHERE m.name = :modname AND cm.completion = :auto";
        $ids = $DB->get_fieldset_sql($sql, ['modname' => 'workplacetask', 'auto' => COMPLETION_TRACKING_AUTOMATIC]);
        foreach (array_chunk($ids, 500) as $chunk) {
            [$insql, $params] = $DB->get_in_or_equal($chunk);
            $DB->set_field_select('workplacetask', 'completionsatisfactory', 1, "id $insql", $params);
        }

        upgrade_mod_savepoint(true, 2026101400, 'workplacetask');
    }

    if ($oldversion < 2026101500) {
        // Assessment history: one row per evidence submission with the decision made on it.
        $table = new xmldb_table('workplacetask_attempt');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('submissionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('attemptnumber', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('student_comment', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timesubmitted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('declarationtime', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('decision', XMLDB_TYPE_CHAR, '25', null, null, null, null);
        $table->add_field('manager_comment', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('graderid', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_field('timegraded', XMLDB_TYPE_INTEGER, '10', null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('submissionid', XMLDB_KEY_FOREIGN, ['submissionid'], 'workplacetask_submission', ['id']);
        $table->add_key('graderid', XMLDB_KEY_FOREIGN, ['graderid'], 'user', ['id']);
        $table->add_index('submission_attempt', XMLDB_INDEX_UNIQUE, ['submissionid', 'attemptnumber']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Seed attempt 1 from every existing submission so the history starts with what is on record now.
        $rs = $DB->get_recordset_select('workplacetask_submission', 'status <> ?', ['notsubmitted'], 'id ASC');
        foreach ($rs as $sub) {
            if ($DB->record_exists('workplacetask_attempt', ['submissionid' => $sub->id])) {
                continue;
            }
            $decided = in_array($sub->status, ['satisfactory', 'notyetsatisfactory'], true);
            $DB->insert_record('workplacetask_attempt', (object)[
                'submissionid' => $sub->id,
                'attemptnumber' => 1,
                'student_comment' => $sub->student_comment,
                'timesubmitted' => (int)($sub->timemodified ?: $sub->timecreated),
                'declarationtime' => 0,
                'decision' => $decided ? $sub->status : null,
                'manager_comment' => $decided ? $sub->manager_comment : null,
                'graderid' => $decided ? $sub->graderid : null,
                'timegraded' => $decided ? $sub->timegraded : null,
            ]);
        }
        $rs->close();

        // Copying evidence into the history, regrading and recalculating completion runs in the background.
        \core\task\manager::queue_adhoc_task(new \mod_workplacetask\task\post_upgrade_resync(), true);

        upgrade_mod_savepoint(true, 2026101500, 'workplacetask');
    }

    return true;
}
