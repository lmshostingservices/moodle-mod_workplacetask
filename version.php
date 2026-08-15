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
 * mod_workplacetask file.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/licenses/gpl-3.0.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component  = 'mod_workplacetask';
$plugin->version    = 2026081500;
$plugin->requires   = 2022112800;
$plugin->maturity   = MATURITY_STABLE;
$plugin->release    = '1.0.4'; // FIX-13DIGIT-SAVEPOINT-REBASE: release rebuilt from repo db/upgrade.php with all gates/savepoints on 10-digit values <= $plugin->version; the previously served ZIP still carried legacy 13-digit savepoints that would silently re-strand rebased sites on the next upgrade. No schema/PHP-logic/JS changes. // ADD-BACKUP-RESTORE: Added full Moodle backup/restore support (backup/moodle2/). Fixes stuck progress and missing activity data when a teacher copies or deletes the activity. Backs up instance settings; optionally backs up submissions when "Include user data" is selected. Grader user IDs are remapped on restore. No DB schema changes. Savepoint 2026072200003. no-op savepoint marker for clean upgrade path. No DB schema changes.;
$plugin->supported  = [401, 500];
