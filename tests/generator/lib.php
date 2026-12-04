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
 * Data generator for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_workplacetask_generator extends testing_module_generator {
    /**
     * Creates an instance with sensible defaults.
     *
     * @param array|stdClass|null $record
     * @param array|null $options
     * @return stdClass
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (array)($record ?? []) + [
            'instructions' => 'Demonstrate the task in your workplace.',
            'competency_code' => 'BSBWHS411',
            'competency_name' => 'Implement and monitor WHS policies',
            'allow_resubmission' => 1,
            'maxfiles' => 5,
            'grade' => 1,
            'completionsatisfactory' => 0,
        ];
        return parent::create_instance($record, (array)$options);
    }

    /**
     * Creates (or replaces) a submission, optionally with an evidence file.
     *
     * @param stdClass $task Instance record (with cmid)
     * @param int $userid
     * @param string $status
     * @param array $extra Extra fields, plus 'filename' => content to attach a file
     * @return stdClass Submission record
     */
    public function create_submission(stdClass $task, int $userid, string $status = 'submitted', array $extra = []): stdClass {
        global $DB;
        $files = $extra['files'] ?? ['evidence.txt' => 'Evidence for user ' . $userid];
        unset($extra['files']);
        $now = time();
        $record = (object)($extra + [
            'workplacetaskid' => $task->id,
            'userid' => $userid,
            'status' => $status,
            'student_comment' => 'I completed the task.',
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $record->id = $DB->insert_record('workplacetask_submission', $record);
        $context = context_module::instance($task->cmid);
        $fs = get_file_storage();
        foreach ($files as $name => $content) {
            $fs->create_file_from_string([
                'contextid' => $context->id,
                'component' => 'mod_workplacetask',
                'filearea' => 'submission_evidence',
                'itemid' => $record->id,
                'filepath' => '/',
                'filename' => $name,
            ], $content);
        }
        if ($status !== 'notsubmitted') {
            $decided = in_array($status, ['satisfactory', 'notyetsatisfactory'], true);
            $attemptid = $DB->insert_record('workplacetask_attempt', (object)[
                'submissionid' => $record->id,
                'attemptnumber' => 1,
                'student_comment' => $record->student_comment,
                'timesubmitted' => $record->timemodified,
                'declarationtime' => $record->timemodified,
                'decision' => $decided ? $status : null,
                'manager_comment' => $decided ? ($record->manager_comment ?? null) : null,
                'graderid' => $decided ? ($record->graderid ?? null) : null,
                'timegraded' => $decided ? ($record->timegraded ?? $now) : null,
            ]);
            \mod_workplacetask\local\api::copy_evidence_to_attempt($context, (int)$record->id, (int)$attemptid);
        }
        return $record;
    }
}
