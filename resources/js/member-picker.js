/**
 * "Tambah anggota" suggestions: as you type, list people who are not members yet
 * (name, @username, email). Choosing one fills in the username.
 *
 * Markup: <div data-member-picker> with the input, a [role=listbox] container and
 * <script type="application/json" data-member-candidates> holding the people.
 */
const MAX_RESULTS = 8;

export function initMemberPicker(root) {
    const input = root.querySelector('input');
    const list = root.querySelector('[role="listbox"]');
    const people = JSON.parse(root.querySelector('[data-member-candidates]').textContent || '[]');
    let matches = [];
    let active = -1;

    const close = () => {
        list.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        active = -1;
    };

    const choose = (person) => {
        input.value = person.username;
        close();
        input.focus();
    };

    const highlight = (index) => {
        active = index;
        list.querySelectorAll('.member-suggest-item').forEach((el, i) => {
            el.classList.toggle('active', i === active);
            el.setAttribute('aria-selected', i === active ? 'true' : 'false');
            if (i === active) el.scrollIntoView({ block: 'nearest' });
        });
    };

    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };

    const render = () => {
        const query = input.value.trim().toLowerCase().replace(/^@/, '');
        matches = people
            .filter((p) => !query || [p.name, p.username, p.email].some((v) => v.toLowerCase().includes(query)))
            .slice(0, MAX_RESULTS);

        list.replaceChildren();

        if (people.length === 0) {
            list.append(el('div', 'member-suggest-empty', 'Semua user sudah menjadi anggota project ini.'));
        } else if (matches.length === 0) {
            list.append(el('div', 'member-suggest-empty', 'Tidak ada user yang cocok.'));
        }

        matches.forEach((person, i) => {
            const item = el('div', 'member-suggest-item');
            item.setAttribute('role', 'option');
            item.id = `member-option-${i}`;

            const avatar = el('span', 'avatar', person.initials);
            avatar.style.background = person.color;

            const text = el('div', 'min-w-0 flex-grow-1');
            text.append(el('div', 'fw-medium text-truncate', person.name));
            text.append(el('div', 'small text-muted text-truncate', `@${person.username} · ${person.email}`));

            item.append(avatar, text, el('span', `pill pill-${person.roleColor}`, person.role));

            // mousedown (not click) so the input does not blur and close the list first.
            item.addEventListener('mousedown', (event) => {
                event.preventDefault();
                choose(person);
            });
            item.addEventListener('mousemove', () => highlight(i));
            list.append(item);
        });

        list.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        highlight(matches.length ? 0 : -1);
    };

    input.addEventListener('input', render);
    input.addEventListener('focus', render);
    input.addEventListener('blur', close);

    input.addEventListener('keydown', (event) => {
        if (list.hidden) {
            if (event.key === 'ArrowDown') render();
            return;
        }
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            highlight(Math.min(active + 1, matches.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            highlight(Math.max(active - 1, 0));
        } else if (event.key === 'Enter' && matches[active] && input.value !== matches[active].username) {
            // First Enter picks the highlighted person; the next one submits the form.
            event.preventDefault();
            choose(matches[active]);
        } else if (event.key === 'Escape') {
            close();
        }
    });
}
