<?php
defined('MOODLE_INTERNAL') || die();

class restore_workplacetask_activity_structure_step extends restore_activity_structure_step {

    protected function define_structure() {
        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('workplacetask', '/activity/workplacetask');

        if ($userinfo) {
            $paths[] = new restore_path_element('workplacetask_submission', '/activity/workplacetask/submissions/submission');
        }

        return $this->prepare_activity_structure($paths);
    }

    protected function process_workplacetask($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->course       = $this->get_courseid();
        $data->timecreated  = $this->apply_date_offset($data->timecreated);
        $data->timemodified = $this->apply_date_offset($data->timemodified);

        $newitemid = $DB->insert_record('workplacetask', $data);
        $this->apply_activity_instance($newitemid);
    }

    protected function process_workplacetask_submission($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->workplacetaskid = $this->get_new_parentid('workplacetask');
        $data->userid   = $this->get_mappingid('user', $data->userid);
        $data->graderid = !empty($data->graderid) ? $this->get_mappingid('user', $data->graderid) : null;
        $data->timecreated  = $this->apply_date_offset($data->timecreated);
        $data->timemodified = $this->apply_date_offset($data->timemodified);
        if (!empty($data->timegraded)) {
            $data->timegraded = $this->apply_date_offset($data->timegraded);
        }

        $newitemid = $DB->insert_record('workplacetask_submission', $data);
        $this->set_mapping('workplacetask_submission', $oldid, $newitemid, true);
    }

    protected function after_execute() {
        $this->add_related_files('mod_workplacetask', 'intro', null);
        $this->add_related_files('mod_workplacetask', 'submission', 'workplacetask_submission');
    }
}
