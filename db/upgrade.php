<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_workplacetask_upgrade($oldversion) {
    if ($oldversion < 2026072200) {
        upgrade_mod_savepoint(true, 2026072200, 'workplacetask');
    }
    return true;
}
