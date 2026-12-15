/* CineRate user side — loaded next to admin.js, which handles the navbar,
   comboboxes, toasts and the confirmation dialog. */
(function () {
    'use strict';

    /* ---------------------------------------------------------------
       Dropdown menus  (<details data-menu>)
       --------------------------------------------------------------- */
    const openMenus = () => document.querySelectorAll('[data-menu][open]');

    // A click outside, or on an item, closes the menu.
    document.addEventListener('click', (event) => {
        openMenus().forEach((menu) => {
            if (!menu.contains(event.target) || event.target.closest('[data-menu-item]')) menu.open = false;
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        openMenus().forEach((menu) => {
            menu.open = false;
            menu.querySelector('summary').focus();
        });
    });

    // On phones, opening the account menu closes the navigation panel under it.
    function initAccountMenu(menu) {
        const toggle = document.querySelector('[data-nav-toggle]');
        menu.addEventListener('toggle', () => {
            if (!menu.open || toggle.getAttribute('aria-expanded') !== 'true') return;
            document.querySelector('[data-nav-menu]').classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Open menu');
        });
    }

    /* ---------------------------------------------------------------
       New comment: Cancel empties the box, also after a failed attempt
       --------------------------------------------------------------- */
    function initCommentAdd(form) {
        const input = form.querySelector('textarea');
        form.addEventListener('reset', (event) => {
            event.preventDefault();
            input.value = '';
            input.classList.remove('is-invalid');
            form.querySelector('.field-error')?.remove();
        });
    }

    /* ---------------------------------------------------------------
       Comments: edit in place
       --------------------------------------------------------------- */
    function initComment(comment) {
        const form = comment.querySelector('[data-comment-form]');
        if (!form) return; // someone else's comment

        const body = comment.querySelector('[data-comment-body]');
        const input = form.querySelector('textarea');
        const error = form.querySelector('[data-comment-error]');
        const save = form.querySelector('button[type="submit"]');
        const menu = comment.querySelector('[data-menu]');

        function showError(message) {
            error.hidden = !message;
            error.querySelector('span').textContent = message || '';
            input.classList.toggle('is-invalid', Boolean(message));
        }

        function setEditing(editing) {
            form.hidden = !editing;
            body.hidden = editing;
            menu.hidden = editing;
            showError('');
            if (editing) {
                input.value = body.textContent;
                input.focus();
                input.setSelectionRange(input.value.length, input.value.length);
            } else {
                menu.querySelector('summary').focus();
            }
        }

        comment.querySelector('[data-comment-edit]').addEventListener('click', () => setEditing(true));
        form.querySelector('[data-comment-cancel]').addEventListener('click', () => setEditing(false));
        form.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setEditing(false);
        });

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (save.disabled) return;
            save.disabled = true;
            save.classList.add('is-loading');

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { Accept: 'application/json' },
                });
                const data = await response.json();

                if (response.ok) {
                    body.textContent = data.body;
                    comment.querySelector('[data-comment-edited]').hidden = !data.edited;
                    setEditing(false);
                } else if (response.status === 422) {
                    showError(data.message);
                } else {
                    showError('Your comment could not be saved. Reload the page and try again.');
                }
            } catch {
                showError('Your comment could not be saved. Check your connection and try again.');
            } finally {
                save.disabled = false;
                save.classList.remove('is-loading');
            }
        });
    }

    /* ---------------------------------------------------------------
       Profile picture: upload as soon as a file is chosen
       --------------------------------------------------------------- */
    function initAvatarForm(form) {
        const input = form.querySelector('input[type="file"]');
        const error = document.querySelector('[data-avatar-error]');

        input.addEventListener('change', () => {
            const file = input.files[0];
            if (!file) return;
            if (file.size > Number(input.dataset.maxBytes)) {
                error.querySelector('span').textContent = input.dataset.maxMessage;
                error.hidden = false;
                input.value = '';
                return;
            }
            error.hidden = true;
            form.querySelector('.btn').classList.add('is-loading');
            form.submit();
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-comment]').forEach(initComment);
        document.querySelectorAll('[data-account-menu]').forEach(initAccountMenu);
        document.querySelectorAll('[data-comment-add]').forEach(initCommentAdd);
        document.querySelectorAll('[data-avatar-form]').forEach(initAvatarForm);

        // Times are sent in UTC: show them in the visitor's own time zone.
        document.querySelectorAll('time[data-local]').forEach((el) => {
            const date = new Date(el.dateTime);
            el.textContent = date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
                + ' at ' + date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
        });
    });
})();
