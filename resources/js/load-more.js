/**
 * Infinite scroll: when the "Muat lagi" button scrolls into view, fetch the next page
 * ({ html, next }) and append it to data-target. If that fails the button stays, to try again by hand.
 */
export function initLoadMore(button) {
    const target = document.querySelector(button.dataset.target);
    const label = button.textContent;

    const load = async () => {
        if (button.disabled) {
            return;
        }
        observer.disconnect();
        button.disabled = true;
        button.textContent = 'Memuat…';

        try {
            const { data } = await window.axios.get(button.dataset.loadMore);
            target.insertAdjacentHTML('beforeend', data.html);

            if (!data.next) {
                button.parentElement.remove();
                return;
            }
            button.dataset.loadMore = data.next;
            button.textContent = label;
            button.disabled = false;
            observer.observe(button);   // fires again right away if the button is still in view
        } catch (error) {
            button.textContent = 'Gagal memuat. Coba lagi';
            button.disabled = false;
        }
    };

    const observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            load();
        }
    });

    button.addEventListener('click', load);
    observer.observe(button);
}
