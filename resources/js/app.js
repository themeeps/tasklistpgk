import './bootstrap';
import * as bootstrap from 'bootstrap';
import { initBoard } from './board';
import { initMemberPicker } from './member-picker';
import { showFlash } from './flash';
import { initLoadMore } from './load-more';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    showFlash();

    // Confirm before destructive actions: <form data-confirm="...">
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('[data-member-picker]').forEach(initMemberPicker);
    document.querySelectorAll('[data-load-more]').forEach(initLoadMore);

    const board = document.querySelector('[data-board]');
    if (board) {
        initBoard(board);
    }
});
