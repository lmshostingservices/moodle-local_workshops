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
 * local_workshops file.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// This file is part of Moodle - http://moodle.org/.
defined('MOODLE_INTERNAL') || die();

$string['actions'] = 'Actions';
$string['addexternalparticipant'] = 'Add External Participant';
$string['additionalsessions'] = 'Additional Sessions (multi-day webinars)';
$string['additionalsessions_help'] = 'For workshops run as more than one webinar (e.g. three mornings), add Session 2 and Session 3 here. Leave the meeting URL blank to use the Session 1 link, meeting ID and passcode (e.g. a recurring Teams meeting). Untick a session\'s start date to remove it.';
$string['addmoodleuser'] = 'Add Existing Moodle User';
$string['addparticipant'] = 'Add Participant';
$string['address'] = 'Address';
$string['addtask'] = 'Add Task';
$string['alldeliverytypes'] = 'All Delivery Types';
$string['allprograms'] = 'All Programs';
$string['allstatuses'] = 'All Statuses';
$string['alltrainers'] = 'All Trainers';
$string['applyfilters'] = 'Apply Filters';
$string['assignedto'] = 'Assigned To';
$string['attendancesessions'] = 'Attendance Sessions';
$string['attendedemail'] = 'Email learners when marked Attended';
$string['attendedemail_desc'] = 'Send the email below when a participant is marked Attended.';
$string['attendedemail_heading'] = 'Attendance email';
$string['attendedemail_heading_desc'] = 'When a booking changes to Attended (bulk Attendance, Edit participant, or Enrol from Group), the learner is emailed a link to the linked course so they can complete the survey and assessment. Sent only once per change to Attended, not when re-syncing. Requires a linked course and an enrolled Moodle account.';
$string['attendedemail_placeholders'] = 'Placeholders: {firstname}, {lastname}, {fullname}, {username}, {workshopname}, {workshopdate}, {coursename}, {courseurl}, {loginurl}, {forgotpasswordurl}, {sitename}. Plain text; links become clickable.';
$string['attendedemailbody'] = 'Email body';
$string['attendedemailbody_default'] = 'Hi {firstname},

Thank you for attending {workshopname} on {workshopdate}.

Here\'s a link to complete the survey and assessment in the course {coursename}:

{courseurl}

Your username is: {username}

If this is your first time logging in, your login details are emailed to you separately. If you have forgotten your password, you can reset it here:
{forgotpasswordurl}

Kind regards,
{sitename}';
$string['attendedemailsubject'] = 'Email subject';
$string['attendedemailsubject_default'] = '{coursename}: complete your assessment';
$string['attendedgroupname'] = 'Attended group name';
$string['attendedgroupname_default'] = 'Attended workshop';
$string['attendedgroupname_desc'] = 'Name of the group created in each linked course for learners whose booking is marked Attended. Used only when the group is first created.';
$string['autocreateusers'] = 'Create Moodle accounts for new participants';
$string['autocreateusers_desc'] = 'If no Moodle account exists for the participant\'s email, create one (manual authentication). Moodle emails the login details via its scheduled task and forces a password change on first login. Requires the moodle/user:create capability.';
$string['autoenrol'] = 'Enrol bookings into the linked course';
$string['autoenrol_desc'] = 'When a participant is Booked, Confirmed or Attended, enrol them as a Student in the workshop\'s linked course and add them to the workshop group. Cancelled, Waitlisted and No Show bookings are not enrolled. Learners are never unenrolled automatically.';
$string['back'] = 'Back';
$string['bookedemail'] = 'Email participants when Booked';
$string['bookedemail_desc'] = 'Send the welcome email below when a participant first gets a place on a workshop.';
$string['bookedemail_heading'] = 'Booking welcome email';
$string['bookedemail_heading_desc'] = 'When a participant first gets a place - added as Booked, Confirmed or Attended, or moved from Waitlisted or Cancelled to one of those (Add/Edit participant, CSV import, or Enrol from Group with course enrolment) - they are emailed the workshop date, course link and their username. Sent before the Confirmed email, so people added straight as Confirmed get both. Not sent again when moving between Booked, Confirmed and Attended. Use "Email welcome details" on the Participants tab to send it to people already on the list. Needs a linked course and a Moodle account. <strong>Turn off Moodle\'s own welcome message in the linked course</strong> (Participants > Enrolment methods > Manual enrolments > Edit > Send course welcome message: No), otherwise participants receive two welcome emails. New accounts still receive Moodle\'s separate login details email.';
$string['bookedemail_placeholders'] = 'Placeholders: {firstname}, {lastname}, {fullname}, {username}, {email}, {workshopname}, {workshopdate} (date, or each date for multi-session workshops), {workshopwhen} (date, time and time zone), {coursename}, {courseurl}, {loginurl}, {forgotpasswordurl}, {sitename}. Plain text; links become clickable.';
$string['bookedemailbody'] = 'Email body';
$string['bookedemailbody_default'] = 'Hi {firstname},

We\'re looking forward to welcoming you to the {coursename} course, scheduled for {workshopdate}.

Your course resources are available through {sitename}. These include your Learner Guide, Textbook and supporting documentation.

Access your course resources here:
{courseurl}

Your username is: {username}

If this is your first time logging in, your login details are emailed to you separately. If you have forgotten your password, you can reset it here:
{forgotpasswordurl}

Kind regards,
{sitename}';
$string['bookedemailsubject'] = 'Email subject';
$string['bookedemailsubject_default'] = 'Welcome to your {coursename} course';
$string['booking_attended'] = 'Attended';
$string['booking_booked'] = 'Booked';
$string['booking_cancelled'] = 'Cancelled';
$string['booking_confirmed'] = 'Confirmed';
$string['booking_noshow'] = 'No Show';
$string['booking_waitlisted'] = 'Waitlisted';
$string['bookingdate'] = 'Booking Date';
$string['bookingstatus'] = 'Booking Status';
$string['bulkimport'] = 'Bulk Import';
$string['cancel'] = 'Cancel';
$string['capacity'] = 'Capacity (max participants)';
$string['cateringnotes'] = 'Catering Notes';
$string['cateringrequired'] = 'Catering Required';
$string['certificatecount'] = 'Certificates Issued';
$string['checklist'] = 'Checklist';
$string['clearfilters'] = 'Clear Filters';
$string['completeddate'] = 'Completed';
$string['completioncount'] = 'Completion Count';
$string['confirm'] = 'Confirm';
$string['confirmdelete'] = 'Are you sure?';
$string['confirmdeleteworkshop'] = 'Are you sure you want to delete this workshop? All participants, documents and tasks will also be deleted.';
$string['confirmedemail'] = 'Email participants when Confirmed';
$string['confirmedemail_desc'] = 'Send the email below when a booking is changed to Confirmed.';
$string['confirmedemail_heading'] = 'Booking confirmation email';
$string['confirmedemail_heading_desc'] = 'When a booking changes to Confirmed (Add/Edit participant or Enrol from Group), the participant is emailed the workshop date/time and joining details (meeting link, platform, meeting ID and passcode; or venue for Face-to-Face). Not sent when an Attended booking is reverted to Confirmed. For Webinar and Hybrid workshops it is only sent once the workshop has a meeting link. Use "Email joining details" on the Participants tab to (re)send to everyone Confirmed, e.g. after the link changes.';
$string['confirmedemail_placeholders'] = 'Placeholders: {firstname}, {lastname}, {fullname}, {username}, {workshopname}, {workshopdate}, {workshopwhen} (date, start-end time and time zone; for multi-session workshops the date range), {joiningdetails} (link, platform, meeting ID, passcode and/or venue; for multi-session workshops a block per session with its date and time), {calendarnote} ("Add to calendar" link, and a note that the file is attached; blank if calendar files are off), {calendarlink} (the "Add to calendar" link on its own), {meetingurl}, {platform}, {meetingid}, {passcode}, {coursename}, {courseurl}, {loginurl}, {sitename}. Plain text; links become clickable.';
$string['confirmedemailbody'] = 'Email body';
$string['confirmedemailbody_default'] = 'Hi {firstname},

Your place in {workshopname} is confirmed.

When: {workshopwhen}

{joiningdetails}

{calendarnote}

Please join a few minutes before the start time.

Kind regards,
{sitename}';
$string['confirmedemailics'] = 'Include a calendar file';
$string['confirmedemailics_desc'] = 'Include an "Add to calendar" link in the email and attach the same .ics calendar file with one entry per session (date, time, meeting link, meeting ID, passcode and a 15-minute reminder). Participants open it to add the session(s) to Outlook, Google or Apple Calendar. Re-sending with "Email joining details" updates the existing entries in most calendars.';
$string['confirmedemailsubject'] = 'Email subject';
$string['confirmedemailsubject_default'] = 'Confirmed: {workshopname} - joining details';
$string['coursesync_heading'] = 'Linked course access';
$string['coursesync_heading_desc'] = 'How workshop bookings give learners access to the linked Moodle (Program) course. Each workshop gets its own group in the course; learners marked Attended are also added to a course-level "attended" group. Restrict the survey (and the assessment/certificate that follow it) to that group.';
$string['createfirst'] = 'Create your first workshop.';
$string['createmoodleuser'] = 'Create Moodle User';
$string['createworkshop'] = 'Add Workshop';
$string['customercontact'] = 'Customer Contact';
$string['customername'] = 'Customer Name';
$string['date'] = 'Date';
$string['delete'] = 'Delete';
$string['delivery_f2f'] = 'Face-to-Face';
$string['delivery_hybrid'] = 'Hybrid';
$string['delivery_webinar'] = 'Webinar';
$string['deliverytype'] = 'Delivery Type';
$string['doImport'] = 'Import';
$string['doctype_cateringorder'] = 'Catering Order';
$string['doctype_clientdoc'] = 'Client Documentation';
$string['doctype_other'] = 'Other';
$string['doctype_resources'] = 'Workshop Resources';
$string['doctype_trainerbrief'] = 'Trainer Brief';
$string['doctype_venuebooking'] = 'Venue Booking';
$string['documentdeleted'] = 'Document deleted.';
$string['documentname'] = 'File Name';
$string['documents'] = 'Documents';
$string['documenttype'] = 'Document Type';
$string['documentuploaded'] = 'Document uploaded.';
$string['download'] = 'Download';
$string['duedate'] = 'Due Date';
$string['edit'] = 'Edit';
$string['editworkshop'] = 'Edit Workshop';
$string['email'] = 'Email';
$string['endbeforestart'] = 'The end must be after the start.';
$string['enddatetime'] = 'End Date & Time';
$string['enrolintocourse'] = 'Enrol Into Linked Course';
$string['enrolmentcount'] = 'Enrolment Count';
$string['exportparticipants'] = 'Export';
$string['filesize'] = 'File Size';
$string['filtercustomer'] = 'Customer';
$string['filterdatefrom'] = 'Date From';
$string['filterdateto'] = 'Date To';
$string['filterdelivery'] = 'Delivery Type';
$string['filterprogram'] = 'Program';
$string['filtersearch'] = 'Search';
$string['filterstatus'] = 'Status';
$string['filtertrainer'] = 'Trainer';
$string['firstname'] = 'First Name';
$string['importcomplete'] = 'Import complete: {$a->imported} imported, {$a->skipped} skipped.';
$string['importcsv'] = 'CSV File';
$string['importcsv_help'] = 'Upload a CSV file with columns: firstname, lastname, email, organisation';
$string['importduplicate'] = 'Duplicate';
$string['importerror'] = 'Import error on row {$a->row}: {$a->error}';
$string['importinvalid'] = 'Invalid';
$string['importok'] = 'OK';
$string['importparticipants'] = 'Import Participants';
$string['importpreview'] = 'Import Preview';
$string['importrow'] = 'Row';
$string['importstatus'] = 'Status';
$string['invalidmeetingurl'] = 'Enter a full web address starting with https:// (for example the Teams "Join the meeting" link).';
$string['lastname'] = 'Last Name';
$string['linkedcourse'] = 'Linked Moodle Course';
$string['linkedcourseinfo'] = 'Linked Course';
$string['lw_alreadybooked'] = 'This email address is already booked on this workshop.';
$string['lw_manualenroldisabled'] = 'The Manual enrolments plugin is disabled on this site, so learners cannot be enrolled automatically.';
$string['manageworkshops'] = 'Manage Workshops';
$string['moodleinfo'] = 'Moodle Information';
$string['nocourse'] = 'No Moodle course linked.';
$string['nodocuments'] = 'No documents uploaded yet.';
$string['noparticipants'] = 'No participants booked yet.';
$string['nopermission'] = 'You do not have permission to do this.';
$string['notasks'] = 'No tasks defined yet.';
$string['notes'] = 'Notes';
$string['noworkshops'] = 'No workshops found. {$a}';
$string['organisation'] = 'Organisation';
$string['participantadded'] = 'Participant added.';
$string['participantcount'] = 'Participants';
$string['participantcountlabel'] = '{$a} participant(s)';
$string['participantemail'] = 'Email';
$string['participantname'] = 'Name';
$string['participantnotes'] = 'Notes';
$string['participantorg'] = 'Organisation';
$string['participantremoved'] = 'Participant removed.';
$string['participants'] = 'Participants';
$string['phone'] = 'Phone';
$string['pluginname'] = 'Workshop Scheduler';
$string['privacy:metadata:core_files'] = 'Documents uploaded to a workshop are stored with the Moodle file API.';
$string['privacy:metadata:core_message'] = 'Booking, confirmation and attendance emails are sent to participants through Moodle messaging.';
$string['privacy:metadata:local_workshops'] = 'Workshops, including the trainer and customer contact recorded for each.';
$string['privacy:metadata:local_workshops:customercontact'] = 'Contact details of the customer the workshop is run for.';
$string['privacy:metadata:local_workshops:customername'] = 'Name of the customer the workshop is run for.';
$string['privacy:metadata:local_workshops:trainerid'] = 'The Moodle user who is the lead trainer.';
$string['privacy:metadata:local_workshops_documents'] = 'Documents uploaded to a workshop.';
$string['privacy:metadata:local_workshops_documents:filename'] = 'The name of the uploaded file.';
$string['privacy:metadata:local_workshops_documents:uploadedby'] = 'The user who uploaded the document.';
$string['privacy:metadata:local_workshops_participants'] = 'Bookings of people onto workshops.';
$string['privacy:metadata:local_workshops_participants:bookingdate'] = 'When the booking was made.';
$string['privacy:metadata:local_workshops_participants:bookingstatus'] = 'The booking status (Booked, Confirmed, Attended, Waitlisted or Cancelled).';
$string['privacy:metadata:local_workshops_participants:email'] = 'The participant\'s email address.';
$string['privacy:metadata:local_workshops_participants:firstname'] = 'The participant\'s first name.';
$string['privacy:metadata:local_workshops_participants:lastname'] = 'The participant\'s last name.';
$string['privacy:metadata:local_workshops_participants:notes'] = 'Notes about the booking.';
$string['privacy:metadata:local_workshops_participants:organisation'] = 'The participant\'s organisation.';
$string['privacy:metadata:local_workshops_participants:userid'] = 'The Moodle user linked to the booking, if any.';
$string['privacy:metadata:local_workshops_tasks'] = 'Preparation tasks for a workshop.';
$string['privacy:metadata:local_workshops_tasks:assignedto'] = 'The user the task is assigned to.';
$string['privacy:metadata:local_workshops_tasks:taskname'] = 'The task name.';
$string['privacy:metadata:local_workshops_trainers'] = 'Extra trainers assigned to a workshop.';
$string['privacy:metadata:local_workshops_trainers:userid'] = 'The trainer\'s Moodle user ID.';
$string['privacy:metadata:local_workshops_trainers:workshopid'] = 'The workshop the trainer is assigned to.';
$string['program'] = 'Program';
$string['programs_setting'] = 'Programs';
$string['programs_setting_desc'] = 'One program per line. These appear in the Program dropdown when creating or editing a workshop.';
$string['removeparticipant'] = 'Remove Participant';
$string['room'] = 'Room';
$string['save'] = 'Save';
$string['searchmoodleusers'] = 'Search Moodle Users';
$string['sendattendedemail'] = 'Email newly attended participants the course link';
$string['sendjoiningdetails'] = 'Email joining details';
$string['sendjoiningdetails_confirm'] = 'Email the joining details to every Confirmed participant now?';
$string['sendjoiningdetails_help'] = 'Email the date/time and meeting link (or venue) to every participant whose booking is Confirmed. Use after adding or changing the meeting link.';
$string['sendwelcome'] = 'Email welcome details';
$string['sendwelcome_confirm'] = 'Email the welcome details to every Booked and Confirmed participant now?';
$string['sendwelcome_help'] = 'Email the welcome details (course link, username and workshop date) to every Booked and Confirmed participant. Use for people added before the welcome email was set up.';
$string['session1needsstart'] = 'Set the Start Date & Time (Session 1) when adding further sessions.';
$string['sessionend'] = 'End Date & Time';
$string['sessionn'] = 'Session {$a}';
$string['sessionneedsstart'] = 'Set a start date and time for this session, or clear its other details.';
$string['sessionorder'] = 'This session must start after the previous session.';
$string['sessionstart'] = 'Start Date & Time';
$string['settings'] = 'Settings';
$string['specialrequirements'] = 'Special Requirements';
$string['startdatetime'] = 'Start Date & Time';
$string['status'] = 'Status';
$string['status_cancelled'] = 'Cancelled';
$string['status_completed'] = 'Completed';
$string['status_confirmed'] = 'Confirmed';
$string['status_draft'] = 'Draft';
$string['status_inprogress'] = 'In Progress';
$string['status_planned'] = 'Planned';
$string['status_postponed'] = 'Postponed';
$string['status_scheduled'] = 'Scheduled';
$string['status_waitlistopen'] = 'Waitlist Open';
$string['syncparticipants'] = 'Sync to Moodle course';
$string['syncparticipants_help'] = 'Create missing accounts, enrol all active bookings into the linked course, and update the workshop and attended groups. Safe to run again.';
$string['tabchecklist'] = 'Checklist';
$string['tabdocuments'] = 'Documents';
$string['tabinfo'] = 'Workshop Information';
$string['tabmoodle'] = 'Moodle Info';
$string['tabparticipants'] = 'Participants';
$string['task_complete'] = 'Complete';
$string['task_inprogress'] = 'In Progress';
$string['task_pending'] = 'Pending';
$string['taskdeleted'] = 'Task deleted.';
$string['taskname'] = 'Task';
$string['tasknotes'] = 'Notes';
$string['tasksaved'] = 'Task updated.';
$string['taskstatus'] = 'Status';
$string['teamslink'] = 'Webinar/Meeting URL';
$string['trainer'] = 'Trainer';
$string['trainers'] = 'Trainer(s)';
$string['uploaddate'] = 'Upload Date';
$string['uploaddocument'] = 'Upload Document';
$string['uploadedby'] = 'Uploaded By';
$string['venue'] = 'Venue';
$string['view'] = 'View';
$string['viewworkshop'] = 'View Workshop';
$string['webinarhelp'] = 'Session 1 uses the Start and End Date & Time above. Enter the meeting URL, platform (e.g. Zoom, Teams, Webex), meeting ID and passcode.';
$string['webinarmeetingid'] = 'Meeting ID';
$string['webinarpasscode'] = 'Passcode';
$string['webinarplatform'] = 'Platform Name';
$string['workshopcode'] = 'Workshop Code';
$string['workshopdeleted'] = 'Workshop deleted.';
$string['workshopdetail'] = 'Workshop Detail';
$string['workshopinformation'] = 'Workshop Information';
$string['workshopname'] = 'Workshop Name';
$string['workshopnotfound'] = 'Workshop not found.';
$string['workshops'] = 'Workshops';
$string['workshops:create'] = 'Create workshops';
$string['workshops:delete'] = 'Delete workshops';
$string['workshops:edit'] = 'Edit workshops';
$string['workshops:managedocuments'] = 'Manage workshop documents';
$string['workshops:manageparticipants'] = 'Manage workshop participants';
$string['workshops:managetasks'] = 'Manage workshop tasks';
$string['workshops:view'] = 'View workshops';
$string['workshopsaved'] = 'Workshop saved successfully.';
