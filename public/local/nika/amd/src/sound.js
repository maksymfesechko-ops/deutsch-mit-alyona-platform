/**
 * Plays a German phrase when its button is pressed.
 *
 * @module     local_nika/sound
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
export const init = () => {
    const player = new Audio();
    let current = null;
    const stop = () => {
        player.pause();
        current?.classList.remove('is-playing');
        current = null;
    };
    player.addEventListener('ended', stop);
    player.addEventListener('error', stop);
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-say]');
        if (!button) {
            return;
        }
        event.preventDefault();
        const again = button === current;
        stop();
        if (again) {
            return;
        }
        current = button;
        button.classList.add('is-playing');
        player.src = button.href;
        player.play().catch(() => {
            if (button === current) {
                stop();
            }
        });
    });
    // The link looks and works as a button, so the space bar presses it too.
    document.addEventListener('keydown', event => {
        if (event.key === ' ' && event.target.matches?.('[data-say]')) {
            event.preventDefault();
            event.target.click();
        }
    });
};
