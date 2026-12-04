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

namespace mod_workplacetask\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
/**
 * Privacy provider tests for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_workplacetask\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass */
    private $task;
    /** @var \context_module */
    private $context;
    /** @var \stdClass */
    private $s1;
    /** @var \stdClass */
    private $s2;
    /** @var \stdClass */
    private $teacher;
    /** @var \stdClass */
    private $s1sub;

    /**
     * Creates an activity with two submissions, one signed off.
     */
    private function create_data(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $this->teacher = $gen->create_and_enrol($course, 'editingteacher');
        $this->s1 = $gen->create_and_enrol($course, 'student');
        $this->s2 = $gen->create_and_enrol($course, 'student');
        $this->task = $gen->create_module('workplacetask', ['course' => $course->id]);
        $this->context = \context_module::instance($this->task->cmid);
        $wgen = $gen->get_plugin_generator('mod_workplacetask');
        $this->s1sub = $wgen->create_submission(
            $this->task,
            $this->s1->id,
            'satisfactory',
            ['graderid' => $this->teacher->id, 'manager_comment' => 'Good work']
        );
        $wgen->create_submission($this->task, $this->s2->id, 'submitted');
    }

    /**
     * Metadata describes the table and subsystems.
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('mod_workplacetask'));
        $this->assertCount(4, $collection->get_collection());
    }

    /**
     * Contexts are found for both students and graders.
     */
    public function test_get_contexts_for_userid(): void {
        $this->create_data();
        foreach ([$this->s1, $this->s2, $this->teacher] as $user) {
            $this->assertEquals([$this->context->id], provider::get_contexts_for_userid($user->id)->get_contextids());
        }
        $other = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid($other->id)->get_contextids());
    }

    /**
     * Users in context include students and graders.
     */
    public function test_get_users_in_context(): void {
        $this->create_data();
        $userlist = new userlist($this->context, 'mod_workplacetask');
        provider::get_users_in_context($userlist);
        $ids = $userlist->get_userids();
        sort($ids);
        $expected = [$this->s1->id, $this->s2->id, $this->teacher->id];
        sort($expected);
        $this->assertEquals($expected, $ids);
    }

    /**
     * Export includes the submission, comments and files.
     */
    public function test_export_user_data(): void {
        $this->create_data();
        $this->export_context_data_for_user($this->s1->id, $this->context, 'mod_workplacetask');
        $writer = writer::with_context($this->context);
        $this->assertTrue($writer->has_any_data());
        $path = [get_string('privacy:submissionpath', 'workplacetask'), $this->s1sub->id];
        $data = $writer->get_data($path);
        $this->assertEquals('I completed the task.', $data->student_comment);
        $this->assertEquals('Good work', $data->manager_comment);
        $this->assertNotEmpty($writer->get_files($path));

        $attemptpath = array_merge($path, [get_string('privacy:attemptpath', 'workplacetask'), 1]);
        $attempt = $writer->get_data($attemptpath);
        $this->assertEquals('I completed the task.', $attempt->student_comment);
        $this->assertNotEmpty($attempt->declarationtime);
        $this->assertNotEmpty($writer->get_files($attemptpath));
    }

    /**
     * Deleting one user leaves others intact and unlinks graders.
     */
    public function test_delete_data_for_user(): void {
        global $DB;
        $this->create_data();
        provider::delete_data_for_user(new approved_contextlist($this->s1, 'mod_workplacetask', [$this->context->id]));
        $this->assertFalse($DB->record_exists('workplacetask_submission', ['userid' => $this->s1->id]));
        $this->assertTrue($DB->record_exists('workplacetask_submission', ['userid' => $this->s2->id]));
        $this->assertFalse($DB->record_exists('workplacetask_attempt', ['submissionid' => $this->s1sub->id]));
        $this->assertEquals(1, $DB->count_records('workplacetask_attempt'));
        $this->assertCount(1, get_file_storage()->get_area_files(
            $this->context->id,
            'mod_workplacetask',
            'attempt_evidence',
            false,
            'id',
            false
        ));
        $files = get_file_storage()->get_area_files(
            $this->context->id,
            'mod_workplacetask',
            'submission_evidence',
            false,
            'id',
            false
        );
        $this->assertCount(1, $files);

        $this->create_grader_case();
    }

    /**
     * Graders are unlinked (not deleting the student's record).
     */
    private function create_grader_case(): void {
        global $DB;
        $wgen = $this->getDataGenerator()->get_plugin_generator('mod_workplacetask');
        $s3 = $this->getDataGenerator()->create_user();
        $wgen->create_submission($this->task, $s3->id, 'notyetsatisfactory', ['graderid' => $this->teacher->id]);
        provider::delete_data_for_user(new approved_contextlist($this->teacher, 'mod_workplacetask', [$this->context->id]));
        $this->assertTrue($DB->record_exists('workplacetask_submission', ['userid' => $s3->id]));
        $this->assertFalse($DB->record_exists('workplacetask_submission', ['graderid' => $this->teacher->id]));
        $this->assertFalse($DB->record_exists('workplacetask_attempt', ['graderid' => $this->teacher->id]));
        $this->assertTrue($DB->record_exists('workplacetask_attempt', ['decision' => 'notyetsatisfactory']));
    }

    /**
     * Delete all users in context.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;
        $this->create_data();
        provider::delete_data_for_all_users_in_context($this->context);
        $this->assertEquals(0, $DB->count_records('workplacetask_submission', ['workplacetaskid' => $this->task->id]));
    }

    /**
     * Delete a list of users.
     */
    public function test_delete_data_for_users(): void {
        global $DB;
        $this->create_data();
        $list = new approved_userlist($this->context, 'mod_workplacetask', [$this->s2->id]);
        provider::delete_data_for_users($list);
        $this->assertTrue($DB->record_exists('workplacetask_submission', ['userid' => $this->s1->id]));
        $this->assertFalse($DB->record_exists('workplacetask_submission', ['userid' => $this->s2->id]));
    }
}
