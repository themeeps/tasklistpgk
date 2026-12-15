import Sortable from 'sortablejs';

/**
 * Kanban drag & drop. Each column is a Sortable list sharing one group, so cards
 * can move within and between columns. After a drop we PATCH the new status and
 * the order of the target column; if the server refuses, the page reloads to
 * show the real state.
 */
export function initBoard(board) {
    const lists = board.querySelectorAll('[data-status]');

    const updateCounts = () => {
        lists.forEach((list) => {
            const counter = board.querySelector(`[data-count-for="${list.dataset.status}"]`);
            if (counter) {
                counter.textContent = list.querySelectorAll('[data-task]').length;
            }
        });
    };

    lists.forEach((list) => {
        Sortable.create(list, {
            group: 'board',
            animation: 150,
            // Only cards the user may move (assignee or creator) can be picked up.
            draggable: '[data-task][data-movable]',
            ghostClass: 'sortable-ghost',
            chosenClass: 'sortable-chosen',
            onStart: () => board.classList.add('dragging'),
            onMove: (evt) => {
                lists.forEach((l) => l.closest('.board-column').classList.remove('drop-target'));
                evt.to.closest('.board-column').classList.add('drop-target');
            },
            onEnd: async (evt) => {
                board.classList.remove('dragging');
                lists.forEach((l) => l.closest('.board-column').classList.remove('drop-target'));

                if (evt.from === evt.to && evt.oldIndex === evt.newIndex) {
                    return;
                }

                const card = evt.item;
                const target = evt.to;
                const order = [...target.querySelectorAll('[data-task]')].map((el) => Number(el.dataset.task));

                updateCounts();

                try {
                    await window.axios.patch(card.dataset.moveUrl, {
                        status: target.dataset.status,
                        order,
                    });
                    const key = card.querySelector('.task-key');
                    key?.classList.toggle('done', target.dataset.status === 'done');
                    key?.classList.toggle('take-out', target.dataset.status === 'take_out');
                } catch (error) {
                    alert('Gagal memindahkan task. Halaman akan dimuat ulang.');
                    window.location.reload();
                }
            },
        });
    });

    // A click on a card opens it, but not right after dragging it.
    board.addEventListener('click', (event) => {
        if (board.classList.contains('dragging')) {
            event.preventDefault();
        }
    });
}
