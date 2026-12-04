# Changelog

## 1.2.0 (2026-10-14)

* **Assessment record.** Every submission is kept as a numbered attempt with its own copy of the evidence files,
  the student's description, the time the authenticity declaration was accepted, the decision, the assessor, the
  feedback and the dates. Resubmitting no longer overwrites earlier evidence or Not Yet Satisfactory feedback.
  Graders see the record on the sign-off page and students on their own page. It is included in backup/restore,
  privacy export/delete, course reset and activity delete.
* **Upgrade from 1.0.x/1.1.0 repairs completion and grades.** A background task (runs on the next cron) copies existing
  evidence into the record, rewrites grades from the sign-off status and recalculates completion. Students who were
  marked complete on a Not Yet Satisfactory outcome under 1.0.x become incomplete.
* Text containing "<" (e.g. "fridge <5C") is no longer cut off in student descriptions or assessor feedback.
* An assessor can no longer sign off their own evidence.
* Two assessors (or an assessor and a resubmission) can no longer overwrite each other: the sign-off is refused if
  the evidence changed after the form was opened. Submissions and sign-offs are serialised per student.
* At least one evidence file is required.
* The sign-off decision has no default; the assessor must choose.
* The sign-off log entry now records the decision (and the earlier one when a Not Yet Satisfactory is revised).
* The course upload size limit is applied. Notification text no longer shows "&amp;".
* Clearer messages when a submission is blocked (awaiting sign-off / already satisfactory / resubmission not allowed).
* Note: Moodle 4.4 is the minimum. Sites on Moodle 4.1-4.3 running 1.0.x must upgrade Moodle first.

## 1.1.0 (2026-10-14)

* Backup/restore and duplicate now work. 1.0.4 shipped the code but `FEATURE_BACKUP_MOODLE2` was off, so the activity
  was silently left out of every backup. Evidence files are now included and restored.
* Real completion rule: "Student must be signed off as Satisfactory". 1.0.x relied on a callback that Moodle 4.3+ no longer calls,
  and "receive a grade" completion was also triggered by Not Yet Satisfactory.
* "Allow resubmission = No" is now enforced on the server. Students can no longer resubmit while awaiting sign-off.
* The grade setting is respected: point value, scale or none.
* Full privacy provider (export and delete) replaces the incorrect null provider. The missing privacy and message-provider strings are added.
* Group-aware grader list, notifications and sign-off access. The grader list now shows students who have not submitted.
* Fixed the event objecttable, the duplicate page heading and description, evidence files served inline (now forced download),
  and a grade item that was never deleted.
* Course reset support, activity list event, scoped CSS, PHPUnit tests.
* Fixed evidence upload, which failed in the file picker on every version.
* Code passes the Moodle code checker (moodle-extra) with no errors or warnings.
* Supports Moodle 4.4 to 5.3. Tested on 4.4, 4.5, 5.0, 5.1, 5.2 and 5.3 (PostgreSQL, PHP 8.3).
