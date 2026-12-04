# Workplace Task (mod_workplacetask)

An activity for signing off practical workplace tasks, written for VET/RTO third-party and workplace evidence.

1. The trainer describes the task, optionally links a unit of competency code, and sets how many files may be uploaded.
2. The student uploads evidence (files plus a written description) and ticks a declaration.
3. Graders (teacher, non-editing teacher or manager, filtered by group where separate groups are on) get a notification.
4. The grader records **Satisfactory** or **Not Yet Satisfactory**. Feedback is required for NYS.
5. The student is notified. After NYS they can resubmit if the activity allows it, and the server enforces this.

## Assessment record

Each submission is kept as a numbered attempt with its own copy of the evidence files, the student's description,
when the authenticity declaration was accepted, and the decision, assessor, feedback and date. Nothing is overwritten
on resubmission. A Satisfactory decision is final; a Not Yet Satisfactory decision can be revised by an assessor and
the revision is logged. Assessors cannot sign off their own evidence.

## Grading and completion

* Satisfactory = maximum grade (or the top scale item). NYS = 0 (or the bottom scale item). Grade type "None" is supported.
* Completion rule **"Student must be signed off as Satisfactory"**. A Not Yet Satisfactory outcome never completes the activity.
* "View" and "Receive a grade / passing grade" completion conditions are also available.

## Also supported

Backup/restore and duplicate (with or without user data, including evidence files), course reset, groups/groupings,
privacy API (export and delete, covering students and graders), event logging and the activity list page.

## Requirements

Moodle 4.4 to 5.3.

## Upgrading from 1.0.x or 1.1.0

After the upgrade, let cron run once. A background task copies existing evidence into the assessment record, rewrites
grades from each student's sign-off status and recalculates completion. Students wrongly marked complete on a
Not Yet Satisfactory outcome under 1.0.x become incomplete. Attempts created from pre-1.2 data show the declaration
as "Not recorded".

### Upgrading from 1.0.x

The upgrade adds the completion rule and switches it on for every existing Workplace Task that uses automatic completion,
because that is what 1.0.x documented but did not enforce. Review existing completion settings after the upgrade if a
different behaviour was intended.

## Licence

GNU GPL v3 or later.
