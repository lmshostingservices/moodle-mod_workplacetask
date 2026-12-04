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

namespace mod_workplacetask\local;

/**
 * Small rendering helpers shared by the activity pages.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ui {
    /**
     * Renders a status badge.
     *
     * @param string $status
     * @return string
     */
    public static function status_badge(string $status): string {
        $classes = [
            'notsubmitted' => 'bg-secondary text-white',
            'submitted' => 'bg-warning text-dark',
            'satisfactory' => 'bg-success text-white',
            'notyetsatisfactory' => 'bg-danger text-white',
        ];
        $class = $classes[$status] ?? 'bg-secondary text-white';
        return \html_writer::span(get_string('status_' . $status, 'workplacetask'), "badge $class wt-status-badge");
    }

    /**
     * Renders the current evidence file list for a submission.
     *
     * @param \context $context
     * @param \stdClass $submission
     * @return string
     */
    public static function evidence_list(\context $context, \stdClass $submission): string {
        return self::file_list($context, 'submission_evidence', (int)$submission->id);
    }

    /**
     * Renders a list of evidence files in one file area item.
     *
     * @param \context $context
     * @param string $filearea submission_evidence or attempt_evidence
     * @param int $itemid
     * @return string
     */
    public static function file_list(\context $context, string $filearea, int $itemid): string {
        $files = get_file_storage()->get_area_files($context->id, 'mod_workplacetask', $filearea, $itemid, 'filename', false);
        if (!$files) {
            return \html_writer::tag('p', get_string('noevidence', 'workplacetask'), ['class' => 'text-muted']);
        }
        $items = [];
        foreach ($files as $f) {
            $url = \moodle_url::make_pluginfile_url(
                $context->id,
                'mod_workplacetask',
                $filearea,
                $itemid,
                $f->get_filepath(),
                $f->get_filename(),
                true
            );
            $items[] = \html_writer::link($url, s($f->get_filename())) . ' ' .
                \html_writer::tag('small', '(' . display_size($f->get_filesize()) . ')', ['class' => 'text-muted']);
        }
        return \html_writer::alist($items, ['class' => 'wt-evidence-list']);
    }

    /**
     * Renders the assessment record: every attempt with its evidence, declaration and decision.
     *
     * @param \context $context
     * @param \stdClass[] $attempts Newest first
     * @param bool $collapsed Render inside a closed details element
     * @return string
     */
    public static function attempt_history(\context $context, array $attempts, bool $collapsed = true): string {
        if (!$attempts) {
            return '';
        }
        $fmt = get_string('strftimedatetimeshort', 'langconfig');
        $out = '';
        foreach ($attempts as $a) {
            $rows = [];
            $rows[] = [get_string('submitteddate', 'workplacetask'), $a->timesubmitted ? userdate($a->timesubmitted, $fmt) : '-'];
            $rows[] = [
                get_string('declaration', 'workplacetask'),
                $a->declarationtime
                    ? get_string('declarationaccepted', 'workplacetask', userdate($a->declarationtime, $fmt))
                    : get_string('declarationnotrecorded', 'workplacetask'),
            ];
            $rows[] = [
                get_string('studentcomment', 'workplacetask'),
                trim((string)$a->student_comment) !== '' ? \html_writer::div(s($a->student_comment), 'wt-student-comment') : '-',
            ];
            $rows[] = [
                get_string('evidenceuploaded', 'workplacetask'),
                self::file_list($context, 'attempt_evidence', (int)$a->id),
            ];
            if ($a->decision) {
                $grader = $a->graderid ? \core_user::get_user($a->graderid) : null;
                $rows[] = [get_string('decision', 'workplacetask'), self::status_badge($a->decision)];
                $rows[] = [get_string('assessor', 'workplacetask'), $grader ? s(fullname($grader)) : '-'];
                $rows[] = [get_string('dategraded', 'workplacetask'), $a->timegraded ? userdate($a->timegraded, $fmt) : '-'];
                $rows[] = [
                    get_string('managercomment', 'workplacetask'),
                    trim((string)$a->manager_comment) !== ''
                        ? format_text($a->manager_comment, FORMAT_PLAIN, ['context' => $context]) : '-',
                ];
            } else {
                $rows[] = [get_string('decision', 'workplacetask'), self::status_badge(WORKPLACETASK_STATUS_SUBMITTED)];
            }
            $table = new \html_table();
            $table->attributes['class'] = 'generaltable wt-details wt-attempt';
            $table->data = $rows;
            $out .= \html_writer::tag('h5', get_string('attemptn', 'workplacetask', $a->attemptnumber), ['class' => 'h6 mt-3']);
            $out .= \html_writer::table($table);
        }
        $title = get_string('assessmenthistory', 'workplacetask', count($attempts));
        if ($collapsed) {
            return \html_writer::tag(
                'details',
                \html_writer::tag('summary', $title, ['class' => 'h6']) . $out,
                ['class' => 'wt-history mt-3']
            );
        }
        return \html_writer::div(\html_writer::tag('h4', $title, ['class' => 'h6']) . $out, 'wt-history mt-3');
    }
}
