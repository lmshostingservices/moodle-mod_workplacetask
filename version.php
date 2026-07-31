<?php
defined('MOODLE_INTERNAL') || die();

$plugin->component  = 'mod_workplacetask';
$plugin->version    = 2026072200003;
$plugin->requires   = 2022112800;
$plugin->maturity   = MATURITY_STABLE;
$plugin->release    = '1.0.2'; // ADD-BACKUP-RESTORE: Added full Moodle backup/restore support (backup/moodle2/). Fixes stuck progress and missing activity data when a teacher copies or deletes the activity. Backs up instance settings; optionally backs up submissions when "Include user data" is selected. Grader user IDs are remapped on restore. No DB schema changes. Savepoint 2026072200003. no-op savepoint marker for clean upgrade path. No DB schema changes.;
$plugin->supported  = [401, 500];
