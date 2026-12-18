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
 * External functions used by the Workshop Scheduler pages.
 *
 * @package    local_workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_workshops_save_participant' => [
        'classname' => \local_workshops\external\save_participant::class,
        'description' => 'Add a participant to a workshop, or edit one.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/workshops:manageparticipants',
    ],
    'local_workshops_remove_participant' => [
        'classname' => \local_workshops\external\remove_participant::class,
        'description' => 'Remove a participant from a workshop.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/workshops:manageparticipants',
    ],
    'local_workshops_bulk_attendance' => [
        'classname' => \local_workshops\external\bulk_attendance::class,
        'description' => 'Mark attendance for many participants at once.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/workshops:manageparticipants',
    ],
    'local_workshops_get_groups' => [
        'classname' => \local_workshops\external\get_groups::class,
        'description' => 'List the groups of the course linked to a workshop.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'local/workshops:manageparticipants',
    ],
    'local_workshops_enrol_group' => [
        'classname' => \local_workshops\external\enrol_group::class,
        'description' => 'Add every member of a group in the linked course as workshop participants.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/workshops:manageparticipants',
    ],
    'local_workshops_toggle_task' => [
        'classname' => \local_workshops\external\toggle_task::class,
        'description' => 'Tick or untick a workshop checklist task.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/workshops:managetasks',
    ],
    'local_workshops_add_task' => [
        'classname' => \local_workshops\external\add_task::class,
        'description' => 'Add a task to a workshop checklist.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/workshops:managetasks',
    ],
    'local_workshops_delete_task' => [
        'classname' => \local_workshops\external\delete_task::class,
        'description' => 'Remove a task from a workshop checklist.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/workshops:managetasks',
    ],
    'local_workshops_delete_document' => [
        'classname' => \local_workshops\external\delete_document::class,
        'description' => 'Delete a workshop document.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'local/workshops:managedocuments',
    ],
];
