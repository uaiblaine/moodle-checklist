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
 * The student's page: saves ticks and comments as they are made, filters the items and asks before deleting one.
 *
 * What the page says about a tick (the progress, the next item, the labels of the item) is written by the server and
 * comes back with each save, so the rules live in one place.
 *
 * @module     mod_checklist/student_page
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Config from 'core/config';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getString} from 'core/str';
import Templates from 'core/templates';

/** Ticks made within this time, in milliseconds, are saved together. */
const SAVE_DELAY = 300;

const selectors = {
    page: '[data-region="checklist"]',
    item: '[data-region="item"]',
    box: '[data-action="tick"]',
    summary: '[data-region="summary"]',
    details: '[data-region="details"]',
    attention: '[data-region="attention"]',
    error: '[data-region="error"]',
    saved: '[data-region="saved"]',
    filter: '[data-filter]',
    commentButton: '[data-action="comment"]',
    commentField: '[data-region="comment-field"]',
    commentForm: '[data-region="comment-form"]',
    comments: '[data-region="comments"]',
    comment: '[data-region="student-comment"]',
    teacherComment: '[data-region="teacher-comment"]',
    commentSaved: '[data-region="comment-saved"]',
    commentText: '[data-region="student-comment-text"]',
    deleteButton: '[data-action="delete"]',
    deleteForm: '[data-region="delete-form"]',
};

/**
 * One checklist on the page.
 */
class StudentPage {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root
     * @param {Number} cmid
     */
    constructor(root, cmid) {
        this.root = root;
        this.cmid = cmid;
        /** @type {Map<String, Boolean>} The ticks to be sent, by item id. */
        this.pending = new Map();
        this.timer = null;
        /** @type {?Pending} Tells Behat that a save is under way. */
        this.waiting = null;
        /** The saves go one at a time, so that an older one never lands after a newer one. */
        this.queue = Promise.resolve();

        root.addEventListener('change', (e) => {
            if (e.target.matches(selectors.box)) {
                this.tick(e.target);
            } else if (e.target.matches(selectors.commentField)) {
                this.saveComment(e.target);
            }
        });
        root.addEventListener('click', (e) => {
            const button = e.target.closest('button');
            if (!button) {
                return;
            }
            if (button.matches(selectors.filter)) {
                this.filter(button);
            } else if (button.matches(selectors.commentButton)) {
                this.toggleComment(button);
            } else if (button.matches(selectors.deleteButton)) {
                this.confirmDelete(button);
            }
        });
        root.addEventListener('keydown', (e) => {
            if (e.target.matches(selectors.filter)) {
                this.moveFilter(e);
            }
        });
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                this.sendBeforeLeaving();
            }
        });

        // Ticks made while this script was still loading.
        root.querySelectorAll(selectors.box).forEach((box) => {
            if (box.checked !== box.defaultChecked) {
                this.tick(box);
            }
        });
    }

    /**
     * Say something in the line about saving.
     *
     * @param {String} text
     */
    announce(text) {
        const line = this.root.querySelector(selectors.saved);
        if (line) {
            line.textContent = text;
        }
    }

    /**
     * Keep a tick to be sent.
     *
     * @param {HTMLInputElement} box
     */
    tick(box) {
        this.showError(box, '');
        this.pending.set(box.value, box.checked);
        window.clearTimeout(this.timer);
        this.waiting = this.waiting ?? new Pending('mod_checklist/student_page:save');
        this.timer = window.setTimeout(() => {
            this.queue = this.queue.then(() => this.send());
        }, SAVE_DELAY);
    }

    /**
     * The ticks to be sent, as the body of a request. They are no longer pending after this.
     *
     * @returns {{sent: Map<String, Boolean>, body: URLSearchParams}}
     */
    takePending() {
        window.clearTimeout(this.timer);
        const sent = this.pending;
        this.pending = new Map();
        const body = new URLSearchParams({id: this.cmid, sesskey: Config.sesskey});
        sent.forEach((checked, id) => body.append(`items[${id}]`, checked ? 1 : 0));
        return {sent, body};
    }

    /**
     * Send the pending ticks and show the answer.
     *
     * @returns {Promise<void>}
     */
    async send() {
        if (!this.pending.size) {
            return;
        }
        const {sent, body} = this.takePending();
        try {
            const response = await fetch(`${Config.wwwroot}/mod/checklist/updatechecks.php`, {method: 'POST', body});
            const answer = await response.json();
            if (answer.error) {
                throw new Error(answer.error);
            }
            this.show(answer);
        } catch (error) {
            this.undo(sent, error);
        }
        if (!this.pending.size) {
            this.waiting?.resolve();
            this.waiting = null;
        }
    }

    /**
     * Send the pending ticks when the page is being left: the answer will not be read.
     */
    sendBeforeLeaving() {
        if (this.pending.size) {
            const {body} = this.takePending();
            navigator.sendBeacon(`${Config.wwwroot}/mod/checklist/updatechecks.php`, body);
        }
    }

    /**
     * Show the state of the items and the progress after a save.
     *
     * @param {Object} answer saved, summary and items, see checklist_class::export_saved_checks()
     */
    show(answer) {
        for (const [id, state] of Object.entries(answer.items)) {
            const item = this.root.querySelector(`#checklist-item-${id}`);
            if (!item || this.pending.has(id)) {
                continue; // It was ticked again meanwhile: the next answer is about that.
            }
            const box = item.querySelector(selectors.box);
            box.checked = state.checked;
            box.defaultChecked = state.checked; // The saved state, for undo().
            item.classList.toggle('mod_checklist-item--done', state.done);
            item.toggleAttribute('data-left', state.left);
            item.toggleAttribute('data-attention', state.attention !== '');
            if (state.attention) {
                item.dataset.attention = state.attention;
            }
            item.querySelector(selectors.attention).className = state.attentionicon;
            Templates.replaceNode(item.querySelector(selectors.details), state.details, '');
        }
        const summary = this.root.querySelector(selectors.summary);
        if (summary && answer.summary) {
            Templates.replaceNode(summary, answer.summary, '');
        }
        this.countItems();
        this.announce(answer.saved);
    }

    /**
     * Give the boxes back the state they had, because it was not saved. The message came with the page: without a
     * connection it could not be asked for now.
     *
     * @param {Map<String, Boolean>} sent
     * @param {Error} error
     */
    undo(sent, error) {
        window.console.error(error);
        sent.forEach((_, id) => {
            const box = this.root.querySelector(`#item${id}`);
            if (box && !this.pending.has(id)) {
                box.checked = box.defaultChecked;
                this.showError(box, this.root.dataset.notsaved);
            }
        });
        this.announce('');
    }

    /**
     * Show, or clear, the error of an item.
     *
     * @param {HTMLElement} element something inside the item
     * @param {String} message
     */
    showError(element, message) {
        const line = element.closest(selectors.item)?.querySelector(selectors.error);
        if (line) {
            line.textContent = message;
            line.hidden = !message;
        }
    }

    /**
     * The items somebody can do, headings left out.
     *
     * @returns {HTMLElement[]}
     */
    getItems() {
        return [...this.root.querySelectorAll(`${selectors.item}:not([data-heading])`)];
    }

    /**
     * Update the numbers in the filter. The list stays as it is until a filter is chosen again: an item does not vanish
     * from under the pointer when it is ticked.
     */
    countItems() {
        const items = this.getItems();
        const left = items.filter((item) => item.hasAttribute('data-left')).length;
        const counts = {all: items.length, left, done: items.length - left};
        this.root.querySelectorAll(selectors.filter).forEach((button) => {
            const count = counts[button.dataset.filter];
            button.querySelector('[data-region="count"]').textContent = count;
            button.hidden = !count && button.getAttribute('aria-checked') !== 'true';
        });
    }

    /**
     * Show only the items of a filter.
     *
     * @param {HTMLButtonElement} chosen
     */
    filter(chosen) {
        this.root.querySelectorAll(selectors.filter).forEach((button) => {
            button.setAttribute('aria-checked', button === chosen);
            button.tabIndex = button === chosen ? 0 : -1;
        });
        this.countItems();

        const value = chosen.dataset.filter;
        this.getItems().forEach((item) => {
            item.hidden = value !== 'all' && item.hasAttribute('data-left') !== (value === 'left');
        });
        this.root.querySelectorAll('.mod_checklist-items').forEach((list) => {
            // A heading is shown while something under it is, up to the next heading.
            let heading = null;
            for (const item of list.children) {
                if (item.hasAttribute('data-heading')) {
                    heading = item;
                    heading.hidden = value !== 'all';
                } else if (heading && !item.hidden) {
                    heading.hidden = false;
                }
            }
        });
        this.root.querySelectorAll('[data-region="section"]').forEach((section) => {
            section.hidden = value !== 'all' && !section.querySelector(`${selectors.item}:not([hidden])`);
        });
    }

    /**
     * Move between the filters with the arrow keys.
     *
     * @param {KeyboardEvent} e
     */
    moveFilter(e) {
        const rtl = document.documentElement.dir === 'rtl';
        const steps = {ArrowRight: rtl ? -1 : 1, ArrowLeft: rtl ? 1 : -1, ArrowDown: 1, ArrowUp: -1};
        if (!steps[e.key]) {
            return;
        }
        e.preventDefault();
        const buttons = [...this.root.querySelectorAll(selectors.filter)].filter((button) => !button.hidden);
        const next = buttons[(buttons.indexOf(e.target) + steps[e.key] + buttons.length) % buttons.length];
        this.filter(next);
        next.focus();
    }

    /**
     * Open or close the field of the student's comment.
     *
     * @param {HTMLButtonElement} button
     */
    toggleComment(button) {
        const comments = document.getElementById(button.dataset.comments);
        const open = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', open);
        this.showComments(comments, open);
        if (open) {
            comments.querySelector(selectors.commentField).focus();
        }
    }

    /**
     * Show the comments of an item, with the field or with the text of the student's comment.
     *
     * @param {HTMLElement} comments
     * @param {Boolean} editing
     */
    showComments(comments, editing) {
        const comment = comments.querySelector(selectors.comment);
        const text = comments.querySelector(selectors.commentText).textContent;
        comments.querySelector(selectors.commentForm).hidden = !editing;
        comment.hidden = editing || text === '';
        comments.hidden = [...comments.children].every((child) => child.hidden);
    }

    /**
     * Save a comment the student changed.
     *
     * @param {HTMLTextAreaElement} field
     */
    async saveComment(field) {
        const comments = field.closest(selectors.comments);
        const text = field.value.trim();
        try {
            await Ajax.call([{
                methodname: 'mod_checklist_update_student_comment',
                args: {comment: {
                    commenttext: text,
                    checklistitemid: comments.id.replace('checklist-comments-', ''),
                    cmid: this.cmid,
                }},
            }])[0];
            comments.querySelector(selectors.commentText).textContent = text;
            // The icon is solid while there is a comment to read.
            const read = text !== '' || comments.querySelector(selectors.teacherComment) !== null;
            const icon = this.root.querySelector(`[data-comments="${comments.id}"] .fa-comment`);
            icon.classList.toggle('fa', read);
            icon.classList.toggle('fa-regular', !read);
            if (comments.querySelector(selectors.commentForm).hidden) {
                this.showComments(comments, false); // The field was closed before the answer came.
            }
            comments.querySelector(selectors.commentSaved).textContent = await getString('commentsaved', 'mod_checklist');
        } catch (error) {
            Notification.exception(error);
        }
    }

    /**
     * Delete one of the student's own items, once they confirm.
     *
     * @param {HTMLButtonElement} button
     */
    async confirmDelete(button) {
        try {
            await Notification.deleteCancelPromise(
                getString('deleteitem', 'mod_checklist'),
                getString('confirmdeleteitem', 'mod_checklist'),
                getString('delete', 'core'),
                {triggerElement: button}
            );
        } catch {
            return; // Cancelled.
        }
        const form = this.root.querySelector(selectors.deleteForm);
        form.elements.itemid.value = button.dataset.id;
        form.submit();
    }
}

/**
 * Start the page.
 *
 * @param {Number} cmid
 */
export const init = (cmid) => {
    const root = document.querySelector(`${selectors.page}[data-cmid="${cmid}"]`);
    if (root) {
        new StudentPage(root, cmid);
    }
};
