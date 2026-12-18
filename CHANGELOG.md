# Changelog

All notable changes to local_workshops (Workshop Scheduler) are documented here.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [v1.1.0] - 2026-12-18

Changes for the Moodle Plugins directory review (MMRT-381). Nothing to do after upgrading. Needs Moodle 4.2 or later.

### Fixed
- Creating or editing a workshop no longer fails with developer debugging on: the trainer list now loads every name field Moodle needs to show a name.
- Saving a workshop no longer logs PHP warnings for fields in hidden or disabled sections (webinar details on a Face-to-Face workshop, catering notes with catering off). Those fields keep their saved value.
- Error messages for a failed upload, a group from another course and an unknown action now show real text instead of placeholders.
- Enrol from Group only works with groups of the workshop's linked course, and refuses when no course is linked. The booking status is checked against the allowed values when adding or editing participants.
- The CSV import cleans every imported name, email and organisation with Moodle's parameter cleaning, and also skips duplicate emails within the same file.

### Changed
- The pages now use Moodle external functions (core/ajax) instead of the old ajax.php, which has been removed. Documents are uploaded with a standard Moodle file picker and downloaded through Moodle's file serving, which checks the "View workshops" permission.
- The workshop list, workshop tabs and import page are rendered with Mustache templates, and all text is in the language file, so the plugin can be translated. Workshop statuses, delivery types, booking statuses and document types are shown in the site language.
- The participant CSV export uses Moodle's CSV writer and keeps the spreadsheet formula protection added in 1.0.46.
- The edit form's show/hide script and the page scripts are AMD modules; confirmations use Moodle dialogues.

## [v1.0.46] - 2026-12-14

### Fixed
- Security: the participant CSV export now makes cells that start with =, +, -, @, a tab or a carriage return safe, so a name or organisation typed as a formula is shown as text and never run by Excel, LibreOffice or Google Sheets.

## [v1.0.45] - 2026-12-09

### Changed
- Database tables renamed from `local_workshop_*` to `local_workshops_*` so every table starts with the plugin's full name, as Moodle requires. The upgrade renames them in place and keeps all workshops, bookings, trainers, tasks, sessions and documents. Workshop Attendance (availability_workshopattendance) 1.0.6 reads either name.
- Privacy: the plugin now declares the personal data it stores (bookings, trainers, tasks, uploaded documents) and supports data export and deletion requests.

## [v1.0.44] - 2026-12-07

### Changed
- Supports Moodle 5.3. The declared supported range now runs to Moodle 5.3 (tested on 5.3.2), so the plugins overview no longer warns that this plugin does not support the site's Moodle version. Also tidies the code so it passes Moodle's own plugin checks (code style, documentation and build files only; no change to how it works). Nothing to do after upgrading.

## [v1.0.43] - 2026-11-19

### Fixed
- **Welcome email not received.** It was only sent when a status changed *to Booked*, so participants added straight as Confirmed or Attended, or already on the list before v1.0.42, never got it. It is now sent the first time a participant gets a place: added as Booked, Confirmed or Attended, or moved from Waitlisted or Cancelled to one of those. It goes out before the Confirmed email, so someone added as Confirmed receives both. Enrol from Group now says when welcome emails were skipped because "Also enrol members into the linked Moodle course" was unticked.
- **Calendar file missing from the Confirmed email.** The .ics was created and passed to Moodle but did not arrive (typically stripped by an email security filter, or lost if mail is queued, because the temp file was deleted straight after sending). The email now includes an **Add to calendar** link that downloads the calendar file from the site, so it works even when attachments are blocked. The file is still attached as well, and the temp file is now kept for a day before cleanup. The link is served through Moodle's pluginfile.php (local_workshops_pluginfile, filearea "calendar"), needs no login, is signed with a per-workshop token, and always serves the current sessions.
- "Add all 2 sessions" now reads "Add both sessions".

### Added
- **Email welcome details** button on the Participants tab: sends the welcome email to every Booked and Confirmed participant (links or creates their account first if needed).
- New placeholder {calendarlink}. "Attach a calendar file" setting renamed "Include a calendar file" (covers the link and the attachment).
- No database schema change.

## [v1.0.42] - 2026-11-18

### Added
- **Booking welcome email.** When a booking changes to **Booked** (Add/Edit participant, CSV import, or Enrol from Group with course enrolment), the participant is emailed the workshop date, the linked course URL, their Moodle username and the password-reset link.
  - Not sent when a Confirmed or Attended booking is moved back to Booked, or if the status was already Booked.
  - Needs a linked course and a Moodle account (created or linked by the course sync, which runs first). Otherwise the on-screen message says why it wasn't sent.
  - New settings under "Booking welcome email": on/off (default on), subject and body. Placeholders: {firstname}, {lastname}, {fullname}, {username}, {email}, {workshopname}, {workshopdate}, {workshopwhen}, {coursename}, {courseurl}, {loginurl}, {forgotpasswordurl}, {sitename}. Defaults set on upgrade.
  - Replaces Moodle's manual-enrolment "course welcome message"; turn that off in the linked course to avoid two welcome emails. Moodle's separate new-account login email is unchanged.
- No database schema change.

## [v1.0.41] - 2026-11-18

### Added
- **Multi-session webinars.** New "Additional Sessions (multi-day webinars)" section on the workshop form (Webinar/Hybrid only) for Session 2 and Session 3, each with its own start/end date and time, meeting URL, platform, meeting ID and passcode. Session 1 is the workshop's existing Start/End and Webinar Connection Details.
  - Leave a session's meeting URL blank to reuse Session 1's link, meeting ID and passcode (e.g. a recurring Teams meeting).
  - Validation: a session needs a start date; end after start; sessions in date order; Session 1 needs a start date when extra sessions are added.
  - Info tab lists each session with its date/time and joining details.
  - Confirmed email: {workshopwhen} shows the date range and session count; {joiningdetails} lists every session with its date, time and joining details.
- **Calendar file on the Confirmed email.** An .ics file is attached with one calendar entry per session (title, date/time, Teams link as location and in the notes, meeting ID, passcode, 15-minute reminder). Times are stored in UTC so they show in each participant's own time zone. Each entry has a fixed ID, so re-sending with "Email joining details" after a change updates the existing entry in most calendars. New setting "Attach a calendar file" (on by default) and new placeholder {calendarnote}.
  - On upgrade, the Confirmed email body is updated to include {calendarnote} only if it still matches the v1.0.40 default.
- Removing a workshop also removes its extra sessions.

### Database
- New table `local_workshop_sessions` (created on upgrade).

## [v1.0.40] - 2026-11-13

### Fixed
- **Webinar/Meeting URL not saving.** The field used Moodle's PARAM_URL cleaner, which silently blanks any value it rejects, so a Teams link pasted with a trailing space, non-breaking or zero-width space was saved as empty with no error. The field now strips those characters, accepts any http(s) link (including long Teams "meetup-join" links), and shows an error on the form if the value isn't a web address. Existing workshops whose link was lost need it re-entered once.
- Info tab label now reads "Webinar/Meeting URL" (was "Teams Link") to match the form.

### Added
- **Booking confirmation email.** When a booking changes to **Confirmed** (Add/Edit participant, or Enrol from Group with status Confirmed), the participant is emailed the workshop date/time and joining details: meeting link, platform, meeting ID and passcode for Webinar/Hybrid; venue, room and address for Face-to-Face/Hybrid.
  - Not sent when an Attended booking is reverted to Confirmed, or when the status was already Confirmed.
  - Webinar/Hybrid workshops without a meeting link: email held back and the on-screen message says so.
  - Works without a linked course or Moodle account (sent to the booking's email address).
  - New settings under "Booking confirmation email": on/off (default on), subject and body with placeholders including {workshopwhen}, {joiningdetails}, {meetingurl}, {platform}, {meetingid}, {passcode}. Defaults set on upgrade.
- **Email joining details** button on the Participants tab: (re)sends the confirmation email to every Confirmed participant, e.g. after the meeting link is added or changed.
- No database schema change.

## [v1.0.39] - 2026-11-09

### Fixed
- Release-desk compliance: GPL header and @package/@copyright/@license tags added to db/upgrade.php; attendance email body setting uses PARAM_TEXT; `function (` spacing in view.php; BUILD_INFO.json no longer shipped in the ZIP.

## [v1.0.38] - 2026-11-09

### Fixed
- Attendance email: course and site names containing "&" were sent as "&amp;" in the subject and text, and "&amp;amp;" in the HTML version. Names are now unescaped for text and escaped once for HTML.
- Attendance email is only sent when the learner's course enrolment is active (a suspended enrolment can't open the link); the on-screen message reports it as not enrolled.

## [v1.0.37] - 2026-11-09

### Changed
- Attendance email default body now reads "Here's a link to complete the survey and assessment in the course {coursename}:" followed by the course URL. On upgrade the saved body is replaced only if it still matches the v1.0.36 default.

## [v1.0.36] - 2026-11-09

### Added
- **Attendance email.** When a booking changes to **Attended** (bulk Attendance, Edit/Add participant, or Enrol from Group with status Attended), the learner is emailed a link to the linked Moodle course so they can complete the survey and assessment.
  - Sent from the site support user via Moodle's email_to_user, after the course sync, so new accounts are already created and enrolled.
  - Only sent on a change to Attended. Not re-sent by "Sync to Moodle course" or for people already Attended. Unticking and re-ticking someone sends it again.
  - Skipped (and reported in the on-screen message) when there's no linked course, no active Moodle account, or the learner isn't enrolled.
  - New settings under Attendance email: on/off (default on), subject and body with placeholders {firstname}, {lastname}, {fullname}, {username}, {workshopname}, {workshopdate}, {coursename}, {courseurl}, {loginurl}, {forgotpasswordurl}, {sitename}. Defaults are set on upgrade.
  - Bulk Attendance modal has an "Email newly attended participants the course link" tickbox (on by default) to skip emails for a batch.
- No database schema change.

## [v1.0.35] - 2026-11-09

### Added
- **Bulk attendance.** An "Attendance" button in the Actions column header of the Participants tab opens a modal listing every non-cancelled booking with a checkbox.
  - Select all, Unselect all, a header checkbox, click-anywhere-on-row toggling, a live "x of y selected" count, and a filter box (name, email, organisation). Select/unselect act on the rows currently shown by the filter.
  - Current Attended bookings open pre-ticked, so the modal works as an attendance register you can re-open and correct.
  - Save: ticked participants become **Attended** (and, with a linked course, are added to the "Attended workshop" group, unlocking the survey). Unticked participants are either left as they are or marked **No Show** (with a confirmation). Unticking someone currently Attended reverts them to Confirmed (or No Show) and withdraws their survey unlock.
  - Only changed bookings are updated and re-synced to the course. Cancelled bookings are never touched.
- New AJAX action `bulk_attendance` (capability `local/workshops:manageparticipants`). No database schema change.

## [v1.0.34] - 2026-10-27

### Changed
- Release packaging: ZIP root folder `workshops/`, CHANGELOG in Keep-a-Changelog format, expanded README. No code changes from v1.0.33.

## [v1.0.33] - 2026-10-23

### Added
- Bookings (manual add, CSV import, Enrol from Group) with status Booked, Confirmed or Attended now give access to the linked Moodle course:
  - finds the Moodle account by email (case-insensitive), or creates one (manual auth; password emailed by Moodle's scheduled task; forced change on first login);
  - enrols the learner as Student via the manual enrolment method (adds the method to the course if missing);
  - adds the learner to a per-workshop group (idnumber `lw_ws_<id>`). An existing group with the workshop's exact name is adopted rather than duplicated.
- Marking a booking **Attended** adds the learner to a course-level "Attended workshop" group (idnumber `lw_attended`), used to restrict access to the survey. Any other status removes them, unless they are Attended on another workshop linked to the same course.
- "Sync to Moodle course" button on the Participants tab (`sync.php`) to bring existing bookings up to date. Safe to run repeatedly.
- "Course Access" column on the Participants tab (Enrolled / Survey unlocked / Not enrolled / No account).
- Admin settings: enrol bookings into the linked course, create Moodle accounts for new participants, attended group name. Defaults are set on upgrade.

### Changed
- Removed forced course completion when a booking is marked Attended. It bypassed the course's completion criteria and could release certificates before the survey and assessment were done.
- Duplicate bookings for the same email on one workshop are rejected (case-insensitive).
- Email lookups no longer fail on sites with duplicate-email accounts (oldest active account is used).
- Removing a participant withdraws their "Attended" unlock but keeps their course enrolment and progress.
- Learners are never unenrolled automatically. No database schema change.

## [v1.0.32] - 2026-07-24

### Fixed
- XMLDB coding error from a duplicate `idx_workshopid` index on `local_workshop_trainers` that blocked upgrades from 1.0.24+.

## [v1.0.19] - 2026-06-12

### Added
- Platform Name, Meeting ID and Passcode webinar fields (shown for Webinar/Hybrid).

## [v1.0.18] - 2026-06-12

### Added
- "In Progress" workshop status, capacity field, and delivery-type-conditional fields.

### Changed
- Renamed "Create Workshop" to "Add Workshop".
- CSV import confirm step no longer requires re-uploading the file.

### Fixed
- AJAX action parameter cleaning (all participant and task AJAX was broken).
