import './bootstrap';
import * as bootstrap from 'bootstrap';
import { initBoard } from './board';
import { initMemberPicker } from './member-picker';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    // Auto-hide flash messages after a few seconds.
    document.querySelectorAll('.alert-dismissible[data-autohide]').forEach((el) => {
        setTimeout(() => bootstrap.Alert.getOrCreateInstance(el).close(), 4000);
    });

    // Confirm before destructive actions: <form data-confirm="...">
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-member-picker]').forEach(initMemberPicker);

    const board = document.querySelector('[data-board]');
    if (board) {
        initBoard(board);
    }
});
