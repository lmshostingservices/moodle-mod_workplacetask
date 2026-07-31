<?php
require_once('../../config.php');

$id = required_param('id', PARAM_INT);
$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);

require_login($course);
$PAGE->set_url('/mod/workplacetask/index.php', ['id' => $id]);
$PAGE->set_title(format_string($course->fullname));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_pagelayout('incourse');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'workplacetask'));

$tasks = get_all_instances_in_course('workplacetask', $course);

if (empty($tasks)) {
    notice(get_string('noassessments', 'workplacetask'), new moodle_url('/course/view.php', ['id' => $id]));
}

$table = new html_table();
$table->head  = [get_string('name'), get_string('competency', 'workplacetask')];
$table->align = ['left', 'left'];

foreach ($tasks as $task) {
    $link = html_writer::link(
        new moodle_url('/mod/workplacetask/view.php', ['id' => $task->coursemodule]),
        format_string($task->name, true)
    );
    $comp = '';
    if (!empty($task->competency_code)) {
        $comp = html_writer::tag('strong', $task->competency_code);
        if (!empty($task->competency_name)) {
            $comp .= ' — ' . format_string($task->competency_name);
        }
    }
    $table->data[] = [$link, $comp];
}

echo html_writer::table($table);
echo $OUTPUT->footer();
