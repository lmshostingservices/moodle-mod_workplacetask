<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_workplacetask_upgrade($oldversion) {
    // v1.0.1: SAVEPOINT-BUMP — no-op marker for clean upgrade path. No DB schema changes.
    if ($oldversion < 2026060400002) {
        upgrade_mod_savepoint(true, 2026060400002, 'workplacetask');
    }

    // v1.0.2: ADD-BACKUP-RESTORE — Added full Moodle backup/restore support.
    //   Fixes stuck progress when a teacher copies or deletes the activity.
    //   Grader user IDs are remapped on restore. No DB schema changes.
    if ($oldversion < 2026072200003) {
        if (function_exists('opcache_invalidate')) {
            $_pluginDir = realpath(__DIR__ . '/..');
            foreach (['version.php', 'db/upgrade.php', 'backup/moodle2/backup_workplacetask_activity_task.class.php', 'backup/moodle2/restore_workplacetask_activity_task.class.php'] as $_f) {
                $_full = $_pluginDir . '/' . $_f;
                if (file_exists($_full)) {
                    opcache_invalidate($_full, true);
                }
            }
        } elseif (function_exists('opcache_reset')) {
            opcache_reset();
        }
        upgrade_mod_savepoint(true, 2026072200003, 'workplacetask');
    }

    return true;
}