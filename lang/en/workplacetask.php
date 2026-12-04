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
 * English strings for mod_workplacetask.
 *
 * @package    mod_workplacetask
 * @copyright  2026 LMS-Labs
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['actions'] = 'Actions';
$string['allow_resubmission'] = 'Allow resubmission after Not Yet Satisfactory';
$string['allow_resubmission_help'] = 'If enabled, students can resubmit their evidence after receiving a Not Yet Satisfactory outcome.';
$string['alreadysatisfactory'] = 'This submission has already been signed off as Satisfactory.';
$string['assessmenthistory'] = 'Assessment record ({$a} attempt(s))';
$string['assessor'] = 'Assessor';
$string['attemptn'] = 'Attempt {$a}';
$string['awaitingsignoff'] = 'Your evidence is awaiting sign-off. You can resubmit only after it has been marked Not Yet Satisfactory.';
$string['backtoview'] = 'Back to task';
$string['cannotsignoffown'] = 'You cannot sign off your own evidence.';
$string['competency'] = 'Competency';
$string['competency_code'] = 'Competency / Unit Code';
$string['competency_code_help'] = 'Optional. Link this task to a unit of competency code (e.g. BSBWHS411).';
$string['competency_name'] = 'Competency / Unit Name';
$string['competency_name_help'] = 'Optional. The name of the unit or competency this task relates to.';
$string['competencyheader'] = 'Competency Link (optional)';
$string['completiondetail:satisfactory'] = 'Be signed off as Satisfactory';
$string['completionsatisfactory'] = 'Student must be signed off as Satisfactory';
$string['completionsatisfactory_desc'] = 'Student must be signed off as Satisfactory';
$string['completionsatisfactory_help'] = 'If enabled, the activity is only marked complete once a manager or teacher records a Satisfactory sign-off. A Not Yet Satisfactory outcome never completes the activity.';
$string['dategraded'] = 'Date signed off';
$string['decision'] = 'Sign-off Decision';
$string['declaration'] = 'Declaration';
$string['declaration_required'] = 'You must agree to the declaration before submitting.';
$string['declarationaccepted'] = 'Accepted {$a}';
$string['declarationnotrecorded'] = 'Not recorded (submitted before version 1.2)';
$string['declarationtext'] = 'I confirm that the evidence I have uploaded is genuine and accurately represents my work.';
$string['eventsubmission_graded'] = 'Workplace task submission signed off';
$string['eventsubmission_submitted'] = 'Workplace task submission submitted';
$string['evidencefiles'] = 'Evidence Files';
$string['evidencefiles_help'] = 'Upload any files that demonstrate you have completed this task (e.g. screenshots, documents, photos).';
$string['evidencerequired'] = 'Upload at least one evidence file.';
$string['evidenceuploaded'] = 'Uploaded Evidence';
$string['feedbackrequired'] = 'Feedback is required when marking Not Yet Satisfactory.';
$string['instructions'] = 'What the student must demonstrate';
$string['instructions_help'] = 'Describe what the student needs to do and what evidence they should upload (e.g. screenshots, photos, documents).';
$string['managercomment'] = 'Feedback to Student';
$string['managercomment_help'] = 'Your feedback will be visible to the student. Required when marking Not Yet Satisfactory.';
$string['managernotify_body'] = 'Hi {$a->managername},

{$a->studentname} has submitted evidence for the workplace task "{$a->taskname}" and is awaiting your sign-off.

Please log in to Moodle to review and sign off their submission:
{$a->link}

Thank you.';
$string['managernotify_subject'] = 'Workplace Task Submission: {$a->taskname}';
$string['maxfiles'] = 'Maximum evidence files';
$string['maxfiles_help'] = 'Maximum number of files the student can upload as evidence.';
$string['messageprovider:grading_notification'] = 'Workplace task sign-off outcome';
$string['messageprovider:submission_notification'] = 'Workplace task evidence submitted for sign-off';
$string['modulename'] = 'Workplace Task';
$string['modulename_help'] = 'The Workplace Task activity lets a workplace manager or trainer sign off practical tasks. Students upload evidence (files and a written description). The manager or teacher reviews it and records Satisfactory or Not Yet Satisfactory, with feedback. Students can resubmit after Not Yet Satisfactory if the task allows it, and the activity can be set to complete only on a Satisfactory sign-off.';
$string['modulenameplural'] = 'Workplace Tasks';
$string['noassessments'] = 'No workplace tasks in this course.';
$string['noevidence'] = 'No files uploaded.';
$string['noinstructions'] = 'No specific instructions provided.';
$string['nostudents'] = 'There are no students to show.';
$string['nothingtosignoff'] = 'There is no evidence awaiting sign-off.';
$string['notingroup'] = 'You can only sign off students in your own groups.';
$string['notyetsatisfactory'] = 'Not Yet Satisfactory';
$string['pluginadministration'] = 'Workplace Task Administration';
$string['pluginname'] = 'Workplace Task';
$string['previousfeedback'] = 'Previous feedback';
$string['privacy:attemptpath'] = 'Attempts';
$string['privacy:metadata:core_files'] = 'Evidence files uploaded by students are stored with the files subsystem.';
$string['privacy:metadata:core_message'] = 'Notifications are sent to graders when evidence is submitted, and to students when a sign-off is recorded.';
$string['privacy:metadata:workplacetask_attempt'] = 'The assessment record: one entry per evidence submission, with the sign-off decision made on it';
$string['privacy:metadata:workplacetask_attempt:decision'] = 'The sign-off decision for this attempt';
$string['privacy:metadata:workplacetask_attempt:declarationtime'] = 'When the student accepted the authenticity declaration';
$string['privacy:metadata:workplacetask_attempt:graderid'] = 'The user who recorded the sign-off decision for this attempt';
$string['privacy:metadata:workplacetask_attempt:manager_comment'] = 'The assessor\'s feedback on this attempt';
$string['privacy:metadata:workplacetask_attempt:student_comment'] = 'The student\'s description of their evidence for this attempt';
$string['privacy:metadata:workplacetask_attempt:timegraded'] = 'When the sign-off decision for this attempt was recorded';
$string['privacy:metadata:workplacetask_attempt:timesubmitted'] = 'When this attempt was submitted';
$string['privacy:metadata:workplacetask_submission'] = 'Student submission data for workplace tasks';
$string['privacy:metadata:workplacetask_submission:graderid'] = 'The user who recorded the sign-off decision';
$string['privacy:metadata:workplacetask_submission:manager_comment'] = 'The manager\'s feedback on the submission';
$string['privacy:metadata:workplacetask_submission:status'] = 'The sign-off status of the submission';
$string['privacy:metadata:workplacetask_submission:student_comment'] = 'The student\'s description of their evidence';
$string['privacy:metadata:workplacetask_submission:timecreated'] = 'When the submission was first made';
$string['privacy:metadata:workplacetask_submission:timegraded'] = 'When the sign-off decision was recorded';
$string['privacy:metadata:workplacetask_submission:timemodified'] = 'When the evidence was last submitted';
$string['privacy:metadata:workplacetask_submission:userid'] = 'The user who made the submission';
$string['privacy:submissionpath'] = 'Submissions';
$string['resetsubmissions'] = 'Delete all workplace task submissions and evidence';
$string['resubmissionnotallowed'] = 'Resubmission is not allowed for this task. Please contact your trainer.';
$string['resubmitevidence'] = 'Resubmit Evidence';
$string['resubmitsuccess'] = 'Your evidence has been resubmitted.';
$string['revisedecision'] = 'This submission was marked Not Yet Satisfactory. You can record a revised decision; the change is logged.';
$string['satisfactory'] = 'Satisfactory';
$string['signoff'] = 'Record Sign-off';
$string['signoffheading'] = 'Sign Off: {$a}';
$string['signoffstale'] = 'This submission changed while you were viewing it (another assessor signed it off, or the student resubmitted). Review the current evidence and try again.';
$string['signoffsuccess'] = 'Sign-off recorded successfully.';
$string['status'] = 'Status';
$string['status_notsubmitted'] = 'Not Submitted';
$string['status_notyetsatisfactory'] = 'Not Yet Satisfactory';
$string['status_satisfactory'] = 'Satisfactory';
$string['status_submitted'] = 'Submitted — Awaiting Sign-off';
$string['student'] = 'Student';
$string['studentcomment'] = 'Student\'s Description';
$string['studentnotify_body_nys'] = 'Hi {$a->studentname},

Your workplace task "{$a->taskname}" has been marked Not Yet Satisfactory by {$a->managername}.

Feedback: {$a->feedback}

Please review the feedback and resubmit your evidence when ready.';
$string['studentnotify_body_s'] = 'Hi {$a->studentname},

Your workplace task "{$a->taskname}" has been signed off as Satisfactory by {$a->managername}.

{$a->feedback}

Well done!';
$string['studentnotify_subject'] = 'Workplace Task Sign-off: {$a->taskname}';
$string['submissions'] = 'Submissions';
$string['submissionsettings'] = 'Submission Settings';
$string['submitevidence'] = 'Submit Evidence';
$string['submitsuccess'] = 'Your evidence has been submitted. Your manager will be notified to sign off.';
$string['submitted'] = 'Submitted';
$string['submittedby'] = 'Submitted by';
$string['submitteddate'] = 'Submitted date';
$string['taskdetails'] = 'Task Details';
$string['taskpostupgraderesync'] = 'Workplace task: rebuild assessment records, grades and completion after upgrade';
$string['taskstatus'] = 'Task Status';
$string['viewsignoff'] = 'View & Sign Off';
$string['viewsubmission'] = 'View Submission';
$string['workplacetask:addinstance'] = 'Add a new workplace task';
$string['workplacetask:grade'] = 'Sign off workplace task';
$string['workplacetask:submit'] = 'Submit workplace task evidence';
$string['workplacetask:view'] = 'View workplace task';
$string['yourcomment'] = 'What did you do?';
$string['yourcomment_help'] = 'Briefly describe how you completed this task and what the uploaded files show.';
