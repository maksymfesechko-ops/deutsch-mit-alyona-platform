/**
 * Calculator of the school: every change of a number is calculated by the server at once.
 *
 * @module     local_nika/economy
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

export const init = () => {
    const form = document.querySelector('[data-region="nika-economy"]');
    const result = document.querySelector('[data-region="nika-result"]');
    let last = 0;
    let timer;

    const calculate = async() => {
        const turn = ++last;
        if (!form.checkValidity()) {
            result.classList.add('is-old');
            return;
        }
        const values = [...form.querySelectorAll('[name^="value["]')].map(field => ({
            name: field.name.slice(6, -1),
            value: field.type === 'checkbox' ? String(Number(field.checked)) : field.value,
        }));
        try {
            const answer = await Ajax.call([{methodname: 'local_nika_calculate', args: {values}}], true, true, false, 0, null, true)[0];
            // An answer that comes late must not replace a newer one.
            if (turn === last) {
                result.innerHTML = answer.html;
                result.classList.remove('is-old');
            }
        } catch {
            result.classList.add('is-old');
        }
    };
    form.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(calculate, 250);
    });
};
