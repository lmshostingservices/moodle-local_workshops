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
 * Workshop Scheduler pages: workshop list and the workshop tabs.
 *
 * All changes go through the plugin's external functions (core/ajax).
 *
 * @module     local_workshops/workshops
 * @copyright  2026 LMS-Labs
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {add as addToast} from 'core/toast';
import {getString} from 'core/str';

const COMPONENT = 'local_workshops';

/**
 * Call one external function of this plugin.
 *
 * @param {string} name Function name without the local_workshops_ prefix.
 * @param {Object} args Arguments.
 * @returns {Promise}
 */
const call = (name, args) => Ajax.call([{methodname: COMPONENT + '_' + name, args: args}])[0];

/**
 * Ask the user to confirm, then run the action.
 *
 * @param {string} question The question, already translated.
 * @param {Function} action Run when the user confirms.
 */
const confirmThen = (question, action) => {
    Promise.all([getString('confirm', 'core'), getString('yes', 'core')])
        .then(([title, yes]) => Notification.saveCancelPromise(title, question, yes))
        .then(() => action())
        .catch(() => {
            // Cancelled.
            return null;
        });
};

/**
 * Ask the user to confirm with one of this plugin's strings, then run the action.
 *
 * @param {string} key String key of the question.
 * @param {*} param String parameter.
 * @param {Function} action Run when the user confirms.
 */
const confirmKey = (key, param, action) => {
    getString(key, COMPONENT, param)
        .then((question) => confirmThen(question, action))
        .catch(Notification.exception);
};

/**
 * Show a message, then reload the page so it shows the change.
 *
 * @param {string} message
 * @param {number} delay Milliseconds before the reload.
 */
const toastAndReload = (message, delay) => {
    if (message) {
        addToast(message);
    }
    setTimeout(() => window.location.reload(), delay);
};

/**
 * Show a dialogue.
 *
 * @param {jQuery} $modal
 */
const showModal = ($modal) => {
    $modal.removeClass('lw-hidden');
};

/**
 * Hide a dialogue.
 *
 * @param {jQuery} $modal
 */
const hideModal = ($modal) => {
    $modal.addClass('lw-hidden');
};

/**
 * Confirmation for links and forms marked with data-lw-confirm (and the older lw-confirm-delete links).
 */
const initConfirmations = () => {
    $(document).on('click', 'a[data-lw-confirm], a.lw-confirm-delete', function(e) {
        e.preventDefault();
        const href = this.href;
        const question = $(this).data('lwConfirm') || $(this).data('confirm');
        confirmThen(question, () => {
            window.location.href = href;
        });
    });
    $(document).on('submit', 'form[data-lw-confirm]', function(e) {
        if ($(this).data('lwConfirmed')) {
            return;
        }
        e.preventDefault();
        const form = this;
        confirmThen($(form).data('lwConfirm'), () => {
            $(form).data('lwConfirmed', true);
            form.submit();
        });
    });
};

/**
 * Recalculate and show the checklist progress bar.
 */
const updateProgressBar = () => {
    const total = $('.lw-task-item').length;
    const completed = $('.lw-task-item.lw-task-complete').length;
    if (total === 0) {
        return;
    }
    const pct = Math.round((completed / total) * 100);
    $('.lw-progress-fill').css('width', pct + '%');
    $('.lw-progress-bar').attr('aria-valuenow', pct);
    getString('taskprogress', COMPONENT, {done: completed, total: total, percent: pct})
        .then((s) => $('.lw-progress-label').text(s))
        .catch(Notification.exception);
};

/**
 * Participants tab: add, edit and remove participants.
 *
 * @param {number} workshopId
 */
const initParticipants = (workshopId) => {
    const $modal = $('#lw-participant-modal');
    if (!$modal.length) {
        return;
    }
    const $form = $('#lw-participant-form');

    $('#lw-btn-add-participant').on('click', () => {
        $form[0].reset();
        $('#lw-participant-id').val('0');
        getString('addparticipant', COMPONENT).then((s) => $('#lw-modal-title').text(s)).catch(Notification.exception);
        showModal($modal);
    });

    $(document).on('click', '.lw-edit-participant', function() {
        const btn = $(this);
        $form[0].reset();
        $('#lw-participant-id').val(btn.data('id'));
        $('#lw-p-firstname').val(btn.data('firstname'));
        $('#lw-p-lastname').val(btn.data('lastname'));
        $('#lw-p-email').val(btn.data('email'));
        $('#lw-p-org').val(btn.data('org'));
        $('#lw-p-status').val(btn.data('status'));
        getString('editparticipant', COMPONENT).then((s) => $('#lw-modal-title').text(s)).catch(Notification.exception);
        showModal($modal);
    });

    $form.on('submit', (e) => {
        e.preventDefault();
        call('save_participant', {
            workshopid: workshopId,
            participantid: parseInt($('#lw-participant-id').val(), 10) || 0,
            firstname: $('#lw-p-firstname').val(),
            lastname: $('#lw-p-lastname').val(),
            email: $('#lw-p-email').val().trim(),
            organisation: $('#lw-p-org').val(),
            bookingstatus: $('#lw-p-status').val(),
            notes: $('#lw-p-notes').val(),
        }).then((resp) => {
            hideModal($modal);
            toastAndReload(resp.message, 1500);
            return resp;
        }).catch(Notification.exception);
    });

    const remove = (pid, row) => call('remove_participant', {participantid: pid}).then((resp) => {
        row.remove();
        addToast(resp.message);
        return resp;
    }).catch(Notification.exception);

    $(document).on('click', '.lw-remove-participant', function() {
        const pid = $(this).data('id');
        const row = $(this).closest('tr');
        confirmKey('confirmremoveparticipant', null, () => remove(pid, row));
    });
};

/**
 * Participants tab: the "Enrol from Group" dialogue.
 *
 * @param {number} workshopId
 */
const initGroupEnrol = (workshopId) => {
    const $modal = $('#lw-group-modal');
    if (!$modal.length) {
        return;
    }
    const $select = $('#lw-group-select');
    const $form = $('#lw-group-form');
    const $loading = $('#lw-group-loading');
    const $noGroups = $('#lw-group-no-groups');
    const $submit = $('#lw-group-submit');
    let counts = {};

    const updateMemberCount = () => {
        const count = counts[$select.val()] || 0;
        getString('groupmembercount', COMPONENT, count)
            .then((s) => $('#lw-group-member-count').text(s))
            .catch(Notification.exception);
    };

    const fillGroups = (groups) => {
        counts = {};
        $select.empty();
        const labels = groups.map((g) => {
            counts[g.id] = g.count;
            return getString('groupoption', COMPONENT, {name: g.name, count: g.count});
        });
        return Promise.all(labels).then((texts) => {
            groups.forEach((g, i) => {
                $select.append($('<option></option>').val(g.id).text(texts[i]));
            });
            updateMemberCount();
            $form.removeClass('lw-hidden');
            return texts;
        });
    };

    $('#lw-btn-enrol-group').on('click', () => {
        $form.addClass('lw-hidden');
        $noGroups.addClass('lw-hidden');
        $loading.removeClass('lw-hidden');
        showModal($modal);
        call('get_groups', {workshopid: workshopId}).then((resp) => {
            $loading.addClass('lw-hidden');
            if (!resp.haslinkedcourse || !resp.groups.length) {
                $noGroups.removeClass('lw-hidden');
                return resp;
            }
            return fillGroups(resp.groups);
        }).catch((err) => {
            hideModal($modal);
            Notification.exception(err);
        });
    });

    $select.on('change', updateMemberCount);

    $form.on('submit', (e) => {
        e.preventDefault();
        $submit.prop('disabled', true);
        call('enrol_group', {
            workshopid: workshopId,
            groupid: parseInt($select.val(), 10),
            bookingstatus: $('#lw-group-status').val(),
            enrolcourse: $('#lw-enrol-course-chk').is(':checked'),
        }).then((resp) => {
            hideModal($modal);
            toastAndReload(resp.message, 2000);
            return resp;
        }).catch((err) => {
            $submit.prop('disabled', false);
            Notification.exception(err);
        });
    });
};

/**
 * Participants tab: the bulk Attendance dialogue.
 *
 * @param {number} workshopId
 */
const initAttendance = (workshopId) => {
    const $modal = $('#lw-attendance-modal');
    if (!$modal.length) {
        return;
    }
    const $form = $('#lw-attendance-form');
    const $submit = $('#lw-att-submit');
    const $search = $('#lw-att-search');
    const $master = $('#lw-att-master');
    const initial = {};

    $form.find('.lw-att-chk').each(function() {
        initial[this.value] = this.checked;
    });

    const visibleChecks = () => $form.find('.lw-att-row:visible .lw-att-chk');

    const updateCount = () => {
        const all = $form.find('.lw-att-chk');
        const selected = all.filter(':checked').length;
        getString('attendance_count', COMPONENT, {selected: selected, total: all.length})
            .then((s) => $('#lw-att-count').text(s))
            .catch(Notification.exception);
        const vis = visibleChecks();
        const visSel = vis.filter(':checked').length;
        $master.prop('checked', vis.length > 0 && visSel === vis.length);
        $master.prop('indeterminate', visSel > 0 && visSel < vis.length);
        $form.find('.lw-att-row').each(function() {
            $(this).toggleClass('lw-att-selected', $(this).find('.lw-att-chk').is(':checked'));
        });
    };

    $('#lw-btn-attendance').on('click', () => {
        $form.find('.lw-att-chk').each(function() {
            this.checked = !!initial[this.value];
        });
        $search.val('');
        $form.find('.lw-att-row').show();
        $('#lw-att-unticked').val('unchanged');
        $('#lw-att-sendemail').prop('checked', true);
        showModal($modal);
        updateCount();
        $search.trigger('focus');
    });

    $modal.on('click', '.lw-attendance-cancel', () => hideModal($modal));

    $('#lw-att-selectall').on('click', () => {
        visibleChecks().prop('checked', true);
        updateCount();
    });
    $('#lw-att-selectnone').on('click', () => {
        visibleChecks().prop('checked', false);
        updateCount();
    });
    $master.on('change', function() {
        visibleChecks().prop('checked', this.checked);
        updateCount();
    });
    $form.on('change', '.lw-att-chk', updateCount);

    // Click anywhere on a row to toggle it.
    $form.on('click', '.lw-att-row td', function(e) {
        if ($(e.target).is('input, label')) {
            return;
        }
        const chk = $(this).closest('tr').find('.lw-att-chk')[0];
        chk.checked = !chk.checked;
        updateCount();
    });

    $search.on('input', function() {
        const q = $(this).val().trim().toLowerCase();
        $form.find('.lw-att-row').each(function() {
            const hay = String($(this).data('search') || '');
            $(this).toggle(q === '' || hay.indexOf(q) !== -1);
        });
        updateCount();
    });
    $search.on('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
        }
    });

    const save = (ids, unticked) => {
        $submit.prop('disabled', true);
        const $email = $('#lw-att-sendemail');
        call('bulk_attendance', {
            workshopid: workshopId,
            attended: ids,
            unticked: unticked,
            sendemail: !$email.length || $email.is(':checked'),
        }).then((resp) => {
            hideModal($modal);
            toastAndReload(resp.message, 2500);
            return resp;
        }).catch((err) => {
            $submit.prop('disabled', false);
            Notification.exception(err);
        });
    };

    $form.on('submit', (e) => {
        e.preventDefault();
        const ids = [];
        $form.find('.lw-att-chk:checked').each(function() {
            ids.push(parseInt(this.value, 10));
        });
        const unticked = $('#lw-att-unticked').val();
        const noshow = $form.find('.lw-att-chk').length - ids.length;
        if (unticked === 'noshow' && noshow > 0) {
            confirmKey('attendance_confirmnoshow', noshow, () => save(ids, unticked));
            return;
        }
        save(ids, unticked);
    });
};

/**
 * Checklist tab: tick, add and remove tasks.
 *
 * @param {number} workshopId
 */
const initChecklist = (workshopId) => {
    updateProgressBar();

    $(document).on('change', '.lw-task-toggle', function() {
        const item = $(this).closest('.lw-task-item');
        call('toggle_task', {taskid: $(this).data('taskid'), checked: $(this).is(':checked')}).then((resp) => {
            const complete = resp.status === 'Complete';
            item.toggleClass('lw-task-complete', complete);
            item.find('.lw-badge')
                .removeClass('lw-badge-draft lw-badge-scheduled lw-badge-completed')
                .addClass(complete ? 'lw-badge-completed' : 'lw-badge-draft')
                .text(resp.label);
            updateProgressBar();
            return resp;
        }).catch(Notification.exception);
    });

    const removeTask = (taskid, item) => call('delete_task', {taskid: taskid}).then((resp) => {
        item.remove();
        updateProgressBar();
        addToast(resp.message);
        return resp;
    }).catch(Notification.exception);

    $(document).on('click', '.lw-delete-task', function() {
        const taskid = $(this).data('id');
        const item = $(this).closest('.lw-task-item');
        confirmKey('confirmremovetask', null, () => removeTask(taskid, item));
    });

    const $modal = $('#lw-task-modal');
    $('#lw-btn-add-task').on('click', () => showModal($modal));

    $('#lw-task-form').on('submit', (e) => {
        e.preventDefault();
        call('add_task', {
            workshopid: workshopId,
            taskname: $('#lw-t-name').val(),
            duedate: $('#lw-t-due').val() || '',
            notes: $('#lw-t-notes').val(),
        }).then(() => {
            hideModal($modal);
            return getString('taskadded', COMPONENT);
        }).then((s) => toastAndReload(s, 800)).catch(Notification.exception);
    });
};

/**
 * Documents tab: delete documents.
 */
const initDocuments = () => {
    const removeDoc = (docid, row) => call('delete_document', {docid: docid}).then((resp) => {
        row.remove();
        addToast(resp.message);
        return resp;
    }).catch(Notification.exception);

    $(document).on('click', '.lw-delete-doc', function() {
        const docid = $(this).data('id');
        const row = $(this).closest('tr');
        confirmKey('confirmdeletedocument', null, () => removeDoc(docid, row));
    });
};

/**
 * Workshop list page.
 */
export const init = () => {
    initConfirmations();
};

/**
 * Workshop page (all tabs).
 *
 * @param {number} workshopId
 */
export const initView = (workshopId) => {
    initConfirmations();
    $(document).on('click', '.lw-modal-close', function() {
        hideModal($(this).closest('.lw-modal'));
    });
    $(document).on('keydown', (e) => {
        if (e.key === 'Escape') {
            hideModal($('.lw-modal'));
        }
    });
    initParticipants(workshopId);
    initGroupEnrol(workshopId);
    initAttendance(workshopId);
    initChecklist(workshopId);
    initDocuments();
};
