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
 * Tests for the assessment record (attempt history), sign-off guards and the post-upgrade resync.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_workplacetask\local\api
 */
#[\PHPUnit\Framework\Attributes\CoversClass(api::class)]
final class assessment_record_test extends \advanced_testcase {
    /**
     * Builds a course, two teachers, a student and an activity.
     *
     * @param array $taskrecord
     * @return array
     */
    private function setup_task(array $taskrecord = []): array {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course(['enablecompletion' => 1]);
        $teacher = $gen->create_and_enrol($course, 'editingteacher');
        $teacher2 = $gen->create_and_enrol($course, 'teacher');
        $student = $gen->create_and_enrol($course, 'student');
        $task = $gen->create_module('workplacetask', $taskrecord + ['course' => $course->id]);
        [$course, $cm] = get_course_and_cm_from_instance($task->id, 'workplacetask');
        return [$course, $cm, $task, $teacher, $teacher2, $student];
    }

    /**
     * Creates a draft area for the current user holding the named files.
     *
     * @param string[] $names
     * @return int Draft item id
     */
    private function make_draft(array $names): int {
        global $USER;
        $draftid = file_get_unused_draft_itemid();
        $fs = get_file_storage();
        foreach ($names as $name) {
            $fs->create_file_from_string([
                'contextid' => \context_user::instance($USER->id)->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftid,
                'filepath' => '/',
                'filename' => $name,
            ], "content of $name");
        }
        return $draftid;
    }

    /**
     * File names stored in one area item.
     *
     * @param \context $context
     * @param string $area
     * @param int $itemid
     * @return string[]
     */
    private function filenames(\context $context, string $area, int $itemid): array {
        $files = get_file_storage()->get_area_files($context->id, 'mod_workplacetask', $area, $itemid, 'filename', false);
        return array_values(array_map(fn($f) => $f->get_filename(), $files));
    }

    /**
     * Resubmitting keeps the first attempt's evidence, declaration, decision and feedback.
     */
    public function test_history_survives_resubmission(): void {
        [$course, $cm, $task, $teacher, , $student] = $this->setup_task();
        $context = \context_module::instance($cm->id);
        $this->redirectMessages();

        $this->setUser($student);
        $sub = api::submit($task, $cm, $course, $student->id, 'First <5C go', $this->make_draft(['first.jpg']), 1000);
        $this->setUser($teacher);
        api::signoff($task, $cm, $course, $sub, 'notyetsatisfactory', 'Blurry photo', $teacher);
        $this->setUser($student);
        api::submit($task, $cm, $course, $student->id, 'Second go', $this->make_draft(['second.jpg']), 2000);

        $attempts = api::get_attempts((int)$sub->id);
        $this->assertCount(2, $attempts);
        [$second, $first] = $attempts;

        $this->assertEquals(1, $first->attemptnumber);
        $this->assertSame('First <5C go', $first->student_comment);
        $this->assertEquals(1000, $first->declarationtime);
        $this->assertSame('notyetsatisfactory', $first->decision);
        $this->assertSame('Blurry photo', $first->manager_comment);
        $this->assertEquals($teacher->id, $first->graderid);
        $this->assertSame(['first.jpg'], $this->filenames($context, 'attempt_evidence', (int)$first->id));

        $this->assertEquals(2, $second->attemptnumber);
        $this->assertNull($second->decision);
        $this->assertEquals(2000, $second->declarationtime);
        $this->assertSame(['second.jpg'], $this->filenames($context, 'attempt_evidence', (int)$second->id));
        $this->assertSame(['second.jpg'], $this->filenames($context, 'submission_evidence', (int)$sub->id));
    }

    /**
     * The sign-off event records the decision.
     */
    public function test_signoff_event_records_decision(): void {
        [$course, $cm, $task, $teacher, , $student] = $this->setup_task();
        $this->redirectMessages();
        $this->setUser($student);
        $sub = api::submit($task, $cm, $course, $student->id, 'Evidence', null);
        $this->setUser($teacher);
        $events = $this->redirectEvents();
        api::signoff($task, $cm, $course, $sub, 'notyetsatisfactory', 'More please', $teacher);
        $graded = array_values(array_filter(
            $events->get_events(),
            fn($e) => $e instanceof \mod_workplacetask\event\submission_graded
        ));
        $this->assertCount(1, $graded);
        $this->assertSame('notyetsatisfactory', $graded[0]->other['decision']);
        $this->assertNull($graded[0]->other['previousdecision']);
        $this->assertStringContainsString("as 'notyetsatisfactory'", $graded[0]->get_description());
    }

    /**
     * A user cannot sign off their own evidence.
     */
    public function test_cannot_signoff_own_evidence(): void {
        [$course, $cm, $task, $teacher, , ] = $this->setup_task();
        $this->redirectMessages();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'student');
        $this->setUser($teacher);
        $sub = api::submit($task, $cm, $course, $teacher->id, 'My own work', null);
        $this->assertSame('cannotsignoffown', api::signoff_blocker($sub, (int)$teacher->id));
        $this->expectExceptionMessage(get_string('cannotsignoffown', 'workplacetask'));
        api::signoff($task, $cm, $course, $sub, 'satisfactory', '', $teacher);
    }

    /**
     * A sign-off made against evidence that has since changed is refused.
     */
    public function test_stale_signoff_rejected(): void {
        [$course, $cm, $task, $teacher, $teacher2, $student] = $this->setup_task();
        $this->redirectMessages();
        $this->setUser($student);
        $sub = api::submit($task, $cm, $course, $student->id, 'Evidence', null);
        $first = api::latest_attempt((int)$sub->id);

        $this->setUser($teacher);
        api::signoff($task, $cm, $course, $sub, 'notyetsatisfactory', 'Redo', $teacher, (int)$first->id, 'submitted');

        $this->setUser($student);
        api::submit($task, $cm, $course, $student->id, 'New evidence', null);

        $this->setUser($teacher2);
        try {
            api::signoff($task, $cm, $course, $sub, 'satisfactory', '', $teacher2, (int)$first->id, 'submitted');
            $this->fail('Stale sign-off was accepted');
        } catch (\moodle_exception $e) {
            $this->assertSame('signoffstale', $e->errorcode);
        }
        $this->assertNull(api::latest_attempt((int)$sub->id)->decision);
    }

    /**
     * Not Yet Satisfactory needs feedback even when the form is bypassed.
     */
    public function test_nys_requires_feedback(): void {
        [$course, $cm, $task, $teacher, , $student] = $this->setup_task();
        $this->redirectMessages();
        $this->setUser($student);
        $sub = api::submit($task, $cm, $course, $student->id, 'Evidence', null);
        $this->setUser($teacher);
        $this->expectExceptionMessage(get_string('feedbackrequired', 'workplacetask'));
        api::signoff($task, $cm, $course, $sub, 'notyetsatisfactory', '   ', $teacher);
    }

    /**
     * Revising an NYS decision without new evidence is logged against the same attempt.
     */
    public function test_revising_nys_is_recorded(): void {
        [$course, $cm, $task, $teacher, , $student] = $this->setup_task();
        $this->redirectMessages();
        $this->setUser($student);
        $sub = api::submit($task, $cm, $course, $student->id, 'Evidence', null);
        $this->setUser($teacher);
        api::signoff($task, $cm, $course, $sub, 'notyetsatisfactory', 'Missing photo', $teacher);
        $events = $this->redirectEvents();
        api::signoff($task, $cm, $course, $sub, 'satisfactory', 'Observed on site', $teacher);
        $graded = array_values(array_filter(
            $events->get_events(),
            fn($e) => $e instanceof \mod_workplacetask\event\submission_graded
        ));
        $this->assertSame('notyetsatisfactory', $graded[0]->other['previousdecision']);
        $this->assertCount(1, api::get_attempts((int)$sub->id));
        $this->assertSame('satisfactory', api::latest_attempt((int)$sub->id)->decision);
    }

    /**
     * Pre-1.2 data: the post-upgrade task fills the history and clears completion granted on NYS.
     */
    public function test_post_upgrade_resync(): void {
        global $DB;
        [$course, $cm, $task, $teacher, , $student] = $this->setup_task([
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionusegrade' => 1,
            'completionsatisfactory' => 1,
        ]);
        $context = \context_module::instance($cm->id);
        $sub = $this->getDataGenerator()->get_plugin_generator('mod_workplacetask')->create_submission(
            $task,
            $student->id,
            'notyetsatisfactory',
            ['manager_comment' => 'No', 'graderid' => $teacher->id, 'timegraded' => time()]
        );
        get_file_storage()->delete_area_files($context->id, 'mod_workplacetask', 'attempt_evidence');
        $DB->insert_record('course_modules_completion', (object)[
            'coursemoduleid' => $cm->id,
            'userid' => $student->id,
            'completionstate' => COMPLETION_COMPLETE,
            'timemodified' => time(),
        ]);
        \cache::make('core', 'completion')->purge();

        $this->expectOutputRegex('/Workplace task/');
        (new \mod_workplacetask\task\post_upgrade_resync())->execute();

        \cache::make('core', 'completion')->purge();
        $completion = new \completion_info($course);
        $cminfo = get_fast_modinfo($course)->get_cm($cm->id);
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_data($cminfo, false, $student->id)->completionstate);
        $attempt = api::latest_attempt((int)$sub->id);
        $this->assertSame(['evidence.txt'], $this->filenames($context, 'attempt_evidence', (int)$attempt->id));
    }

    /**
     * Deleting the activity removes the history and its files.
     */
    public function test_delete_removes_history(): void {
        global $DB;
        [$course, $cm, $task, , , $student] = $this->setup_task();
        $context = \context_module::instance($cm->id);
        $this->getDataGenerator()->get_plugin_generator('mod_workplacetask')->create_submission($task, $student->id);
        $this->assertEquals(1, $DB->count_records('workplacetask_attempt'));
        workplacetask_delete_instance($task->id);
        $this->assertEquals(0, $DB->count_records('workplacetask_attempt'));
        $this->assertTrue(get_file_storage()->is_area_empty($context->id, 'mod_workplacetask', 'attempt_evidence'));
    }
}
