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

namespace mod_workplacetask;

use mod_workplacetask\local\api;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/workplacetask/lib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/gradelib.php');

/**
 * Tests for the workplace task submit / sign-off lifecycle.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_workplacetask\local\api
 */
#[\PHPUnit\Framework\Attributes\CoversClass(api::class)]
final class lib_test extends \advanced_testcase {
    /**
     * Builds a course, a teacher, a student and an activity.
     *
     * @param array $taskrecord
     * @return array
     */
    private function setup_task(array $taskrecord = []): array {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $student = $gen->create_and_enrol($course, 'student');
        $task = $gen->create_module('workplacetask', $taskrecord + ['course' => $course->id]);
        [$course, $cm] = get_course_and_cm_from_instance($task->id, 'workplacetask');
        return [$course, $cm, $task, $teacher, $student];
    }

    /**
     * Fetches the student's gradebook grade.
     *
     * @param \stdClass $course
     * @param \stdClass $task
     * @param int $userid
     * @return float|null
     */
    private function get_grade($course, $task, int $userid): ?float {
        $grades = grade_get_grades($course->id, 'mod', 'workplacetask', $task->id, $userid);
        $grade = $grades->items[0]->grades[$userid]->grade ?? null;
        return $grade === null ? null : (float)$grade;
    }

    /**
     * Full lifecycle grades completion and messages.
     */
    public function test_full_lifecycle_grades_completion_and_messages(): void {
        [$course, $cm, $task, $teacher, $student] = $this->setup_task([
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionsatisfactory' => 1,
        ]);
        $this->preventResetByRollback();
        $sink = $this->redirectMessages();

        $this->setUser($student);
        $sub = api::submit($task, $cm, $course, $student->id, 'My evidence', null);
        $this->assertSame('submitted', $sub->status);
        $this->assertCount(1, $sink->get_messages());

        $completion = new \completion_info($course);
        $cminfo = get_fast_modinfo($course)->get_cm($cm->id);
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cminfo, false, $student->id)->completionstate);

        // NYS: grade 0, NOT complete.
        $this->setUser($teacher);
        api::signoff($task, $cm, $course, $sub, 'notyetsatisfactory', 'Add a photo', $teacher);
        $this->assertSame(0.0, $this->get_grade($course, $task, $student->id));
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cminfo, false, $student->id)->completionstate);

        // Resubmit clears the NYS grade.
        $this->setUser($student);
        $sub = api::submit($task, $cm, $course, $student->id, 'Now with a photo', null);
        $this->assertNull($this->get_grade($course, $task, $student->id));

        // Satisfactory: full grade and complete.
        $this->setUser($teacher);
        api::signoff($task, $cm, $course, $sub, 'satisfactory', 'Well done', $teacher);
        $this->assertSame(1.0, $this->get_grade($course, $task, $student->id));
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_data($cminfo, false, $student->id)->completionstate);

        // 2 grader notifications + 2 student notifications.
        $this->assertCount(4, $sink->get_messages());
        $sink->close();
    }

    /**
     * Resubmission blocked when disabled.
     */
    public function test_resubmission_blocked_when_disabled(): void {
        [$course, $cm, $task, $teacher, $student] = $this->setup_task(['allow_resubmission' => 0]);
        $this->setUser($student);
        $sub = api::submit($task, $cm, $course, $student->id, 'Evidence', null);
        $this->setUser($teacher);
        api::signoff($task, $cm, $course, $sub, 'notyetsatisfactory', 'Not enough', $teacher);

        $this->setUser($student);
        $this->expectException(\moodle_exception::class);
        api::submit($task, $cm, $course, $student->id, 'Sneaky resubmit', null);
    }

    /**
     * Cannot resubmit while awaiting or after satisfactory.
     */
    public function test_cannot_resubmit_while_awaiting_or_after_satisfactory(): void {
        [$course, $cm, $task, $teacher, $student] = $this->setup_task();
        $this->setUser($student);
        $sub = api::submit($task, $cm, $course, $student->id, 'Evidence', null);
        $this->assertFalse(api::can_submit($task, $sub));
        $this->setUser($teacher);
        $sub = api::signoff($task, $cm, $course, $sub, 'satisfactory', '', $teacher);
        $this->assertFalse(api::can_submit($task, $sub));
        $this->assertFalse(api::can_signoff($sub));
    }

    /**
     * Grade max and scale mapping.
     */
    public function test_grade_max_and_scale_mapping(): void {
        [$course, $cm, $task, $teacher, $student] = $this->setup_task(['grade' => 10]);
        $this->setUser($student);
        $sub = api::submit($task, $cm, $course, $student->id, 'Evidence', null);
        $this->setUser($teacher);
        api::signoff($task, $cm, $course, $sub, 'satisfactory', '', $teacher);
        $this->assertSame(10.0, $this->get_grade($course, $task, $student->id));

        $scale = $this->getDataGenerator()->create_scale(['scale' => 'Not yet competent,Competent']);
        $this->assertSame(2.0, workplacetask_status_to_grade((object)['grade' => -$scale->id], 'satisfactory'));
        $this->assertSame(1.0, workplacetask_status_to_grade((object)['grade' => -$scale->id], 'notyetsatisfactory'));
        $this->assertNull(workplacetask_status_to_grade((object)['grade' => 0], 'satisfactory'));
    }

    /**
     * Delete instance cleans up.
     */
    public function test_delete_instance_cleans_up(): void {
        global $DB;
        [$course, $cm, $task, $teacher, $student] = $this->setup_task();
        $this->getDataGenerator()->get_plugin_generator('mod_workplacetask')->create_submission($task, $student->id);
        if (method_exists(\core_courseformat\local\cmactions::class, 'delete')) {
            // Moodle 5.2+.
            \core_courseformat\formatactions::cm($course)->delete($cm->id);
        } else {
            course_delete_module($cm->id);
        }
        $this->assertFalse($DB->record_exists('workplacetask', ['id' => $task->id]));
        $this->assertFalse($DB->record_exists('workplacetask_submission', ['workplacetaskid' => $task->id]));
        $this->assertFalse($DB->record_exists('grade_items', ['itemmodule' => 'workplacetask', 'iteminstance' => $task->id]));
    }

    /**
     * Course reset.
     */
    public function test_course_reset(): void {
        global $DB;
        [$course, $cm, $task, $teacher, $student] = $this->setup_task();
        $this->getDataGenerator()->get_plugin_generator('mod_workplacetask')->create_submission($task, $student->id);
        $status = workplacetask_reset_userdata((object)['courseid' => $course->id, 'reset_workplacetask_submissions' => 1]);
        $this->assertNotEmpty($status);
        $this->assertFalse($DB->record_exists('workplacetask_submission', ['workplacetaskid' => $task->id]));
        $files = get_file_storage()->get_area_files(
            \context_module::instance($cm->id)->id,
            'mod_workplacetask',
            'submission_evidence',
            false,
            'id',
            false
        );
        $this->assertEmpty($files);
    }

    /**
     * Backup restore with user data.
     */
    public function test_backup_restore_with_user_data(): void {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        [$course, $cm, $task, $teacher, $student] = $this->setup_task(['completionsatisfactory' => 1]);
        $gen = $this->getDataGenerator()->get_plugin_generator('mod_workplacetask');
        $gen->create_submission(
            $task,
            $student->id,
            'satisfactory',
            ['graderid' => $teacher->id, 'manager_comment' => 'Great', 'files' => ['photo.jpg' => 'jpegbytes']]
        );
        $this->setAdminUser();

        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $bc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $bc->get_plan()->get_setting('users')->set_value(true);
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $newcourseid = \restore_dbops::create_new_course('Restored', 'RST', $course->category);
        $rc = new \restore_controller(
            $backupid,
            $newcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $rc->get_plan()->get_setting('users')->set_status(\backup_setting::NOT_LOCKED);
        $rc->get_plan()->get_setting('users')->set_value(true);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $newtask = $DB->get_record('workplacetask', ['course' => $newcourseid], '*', MUST_EXIST);
        $this->assertEquals(1, $newtask->completionsatisfactory);
        $this->assertEquals('BSBWHS411', $newtask->competency_code);
        $newsub = $DB->get_record('workplacetask_submission', ['workplacetaskid' => $newtask->id], '*', MUST_EXIST);
        $this->assertEquals('satisfactory', $newsub->status);
        $this->assertEquals($student->id, $newsub->userid);
        $this->assertEquals($teacher->id, $newsub->graderid);
        $newcm = get_coursemodule_from_instance('workplacetask', $newtask->id);
        $files = get_file_storage()->get_area_files(
            \context_module::instance($newcm->id)->id,
            'mod_workplacetask',
            'submission_evidence',
            $newsub->id,
            'id',
            false
        );
        $this->assertCount(1, $files);
        $this->assertEquals('photo.jpg', reset($files)->get_filename());

        // The assessment record and its evidence come across too.
        $attempt = $DB->get_record('workplacetask_attempt', ['submissionid' => $newsub->id], '*', MUST_EXIST);
        $this->assertEquals('satisfactory', $attempt->decision);
        $this->assertEquals('Great', $attempt->manager_comment);
        $this->assertEquals($teacher->id, $attempt->graderid);
        $files = get_file_storage()->get_area_files(
            \context_module::instance($newcm->id)->id,
            'mod_workplacetask',
            'attempt_evidence',
            $attempt->id,
            'id',
            false
        );
        $this->assertEquals(['photo.jpg'], array_values(array_map(fn($f) => $f->get_filename(), $files)));
    }

    /**
     * Duplicate activity.
     */
    public function test_duplicate_activity(): void {
        global $DB;
        [$course, $cm, $task, $teacher, $student] = $this->setup_task();
        $this->setAdminUser();
        if (method_exists(\core_courseformat\local\cmactions::class, 'duplicate')) {
            // Moodle 5.2+.
            $newcm = \core_courseformat\formatactions::cm($course)->duplicate($cm->id);
        } else {
            $newcm = duplicate_module($course, get_fast_modinfo($course)->get_cm($cm->id));
        }
        $this->assertNotEmpty($newcm);
        $this->assertEquals(2, $DB->count_records('workplacetask', ['course' => $course->id]));
    }
}
