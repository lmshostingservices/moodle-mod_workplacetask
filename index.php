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
 * Lists all workplace tasks in a course.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);

$PAGE->set_url('/mod/workplacetask/index.php', ['id' => $id]);
require_course_login($course);
$PAGE->set_pagelayout('incourse');
$coursecontext = context_course::instance($course->id);

\mod_workplacetask\event\course_module_instance_list_viewed::create(['context' => $coursecontext])->trigger();

$PAGE->set_title(format_string($course->fullname) . ': ' . get_string('modulenameplural', 'workplacetask'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->navbar->add(get_string('modulenameplural', 'workplacetask'));

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'workplacetask'));

$tasks = get_all_instances_in_course('workplacetask', $course);
if (empty($tasks)) {
    notice(get_string('noassessments', 'workplacetask'), new moodle_url('/course/view.php', ['id' => $course->id]));
}

$table = new html_table();
$table->attributes['class'] = 'generaltable';
$table->head = [get_string('name'), get_string('competency', 'workplacetask')];
foreach ($tasks as $task) {
    $attrs = $task->visible ? [] : ['class' => 'dimmed'];
    $link = html_writer::link(
        new moodle_url('/mod/workplacetask/view.php', ['id' => $task->coursemodule]),
        format_string($task->name, true, ['context' => $coursecontext]),
        $attrs
    );
    $comp = '';
    if (!empty($task->competency_code)) {
        $comp = html_writer::tag('strong', s($task->competency_code));
        if (!empty($task->competency_name)) {
            $comp .= ' — ' . s($task->competency_name);
        }
    }
    $table->data[] = [$link, $comp];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
