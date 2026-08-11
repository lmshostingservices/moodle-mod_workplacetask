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

$string['modulename']        = 'Workplace Task';
$string['modulenameplural']  = 'Workplace Tasks';
$string['pluginname']        = 'Workplace Task';
$string['pluginadministration'] = 'Workplace Task Administration';
$string['modulename_help']   = 'The Workplace Task activity lets managers sign off on practical workplace tasks. Students upload evidence (files + written description) of completing the task. The manager or teacher reviews the evidence and marks it Satisfactory or Not Yet Satisfactory. Activity completion is triggered when a Satisfactory sign-off is recorded.';

$string['workplacetask:addinstance']  = 'Add a new workplace task';
$string['workplacetask:view']         = 'View workplace task';
$string['workplacetask:submit']       = 'Submit workplace task evidence';
$string['workplacetask:grade']        = 'Sign off workplace task';

$string['taskdetails']        = 'Task Details';
$string['instructions']       = 'What the student must demonstrate';
$string['instructions_help']  = 'Describe what the student needs to do and what evidence they should upload (e.g. screenshots, photos, documents).';
$string['competencyheader']   = 'Competency Link (optional)';
$string['competency_code']    = 'Competency / Unit Code';
$string['competency_code_help'] = 'Optional. Link this task to a unit of competency code (e.g. BSBWHS411).';
$string['competency_name']    = 'Competency / Unit Name';
$string['competency_name_help'] = 'Optional. The name of the unit or competency this task relates to.';
$string['submissionsettings'] = 'Submission Settings';
$string['allow_resubmission'] = 'Allow resubmission after Not Yet Satisfactory';
$string['allow_resubmission_help'] = 'If enabled, students can resubmit their evidence after receiving a Not Yet Satisfactory outcome.';
$string['maxfiles']           = 'Maximum evidence files';
$string['maxfiles_help']      = 'Maximum number of files the student can upload as evidence.';

$string['taskstatus']         = 'Task Status';
$string['status_notsubmitted']     = 'Not Submitted';
$string['status_submitted']        = 'Submitted — Awaiting Sign-off';
$string['status_satisfactory']     = 'Satisfactory';
$string['status_notyetsatisfactory'] = 'Not Yet Satisfactory';

$string['submitevidence']     = 'Submit Evidence';
$string['resubmitevidence']   = 'Resubmit Evidence';
$string['evidencefiles']      = 'Evidence Files';
$string['evidencefiles_help'] = 'Upload any files that demonstrate you have completed this task (e.g. screenshots, documents, photos).';
$string['yourcomment']        = 'What did you do?';
$string['yourcomment_help']   = 'Briefly describe how you completed this task and what the uploaded files show.';
$string['declarationtext']    = 'I confirm that the evidence I have uploaded is genuine and accurately represents my work.';
$string['declaration']        = 'Declaration';
$string['declaration_required'] = 'You must agree to the declaration before submitting.';
$string['submitsuccess']      = 'Your evidence has been submitted. Your manager will be notified to sign off.';
$string['resubmitsuccess']    = 'Your evidence has been resubmitted.';

$string['submissions']        = 'Submissions';
$string['nosubmissions']      = 'No submissions yet.';
$string['student']            = 'Student';
$string['submitted']          = 'Submitted';
$string['status']             = 'Status';
$string['actions']            = 'Actions';
$string['viewsignoff']        = 'View & Sign Off';
$string['viewsubmission']     = 'View Submission';

$string['signoffheading']     = 'Sign Off: {$a}';
$string['submittedby']        = 'Submitted by';
$string['submitteddate']      = 'Submitted date';
$string['studentcomment']     = 'Student\'s Description';
$string['evidenceuploaded']   = 'Uploaded Evidence';
$string['noevidence']         = 'No files uploaded.';
$string['decision']           = 'Sign-off Decision';
$string['satisfactory']       = 'Satisfactory';
$string['notyetsatisfactory'] = 'Not Yet Satisfactory';
$string['managercomment']     = 'Feedback to Student';
$string['managercomment_help'] = 'Your feedback will be visible to the student. Required if marking Not Yet Satisfactory.';
$string['signoff']            = 'Record Sign-off';
$string['signoffsuccess']     = 'Sign-off recorded successfully.';
$string['alreadysatisfactory'] = 'This submission has already been signed off as Satisfactory.';

$string['managernotify_subject'] = 'Workplace Task Submission: {$a->taskname}';
$string['managernotify_body']    = 'Hi {$a->managername},

{$a->studentname} has submitted evidence for the workplace task "{$a->taskname}" and is awaiting your sign-off.

Please log in to Moodle to review and sign off their submission:
{$a->link}

Thank you.';

$string['studentnotify_subject'] = 'Workplace Task Sign-off: {$a->taskname}';
$string['studentnotify_body_s']  = 'Hi {$a->studentname},

Your workplace task "{$a->taskname}" has been signed off as Satisfactory by {$a->managername}.

{$a->feedback}

Well done!';
$string['studentnotify_body_nys'] = 'Hi {$a->studentname},

Your workplace task "{$a->taskname}" has been marked Not Yet Satisfactory by {$a->managername}.

Feedback: {$a->feedback}

Please review the feedback and resubmit your evidence when ready.';

$string['noassessments']      = 'No workplace tasks in this course.';
$string['competency']         = 'Competency';
$string['noinstructions']     = 'No specific instructions provided.';
$string['backtoview']         = 'Back to task';

$string['eventcourse_module_viewed']   = 'Workplace task viewed';
$string['eventsubmission_submitted']   = 'Workplace task submission submitted';
$string['eventsubmission_graded']      = 'Workplace task submission signed off';

$string['privacy:metadata:workplacetask_submission'] = 'Student submission data for workplace tasks';
$string['privacy:metadata:workplacetask_submission:userid']         = 'The user who made the submission';
$string['privacy:metadata:workplacetask_submission:student_comment'] = 'The student\'s description of their evidence';
$string['privacy:metadata:workplacetask_submission:manager_comment'] = 'The manager\'s feedback on the submission';
