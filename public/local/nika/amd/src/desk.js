// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/** Milliseconds between typing and saving. */
const PAUSE = 600;

/** Milliseconds until the next try when saving has failed. */
const AGAIN = 5000;

/** What a press on a criterion gives next: not looked at, alone, with help, not yet. */
const ORDER = ['-', '2', '1', '0'];

/**
 * The desk of the teacher: runs the plan by minutes and saves points and notes while the lesson goes on.
 *
 * @module     local_nika/desk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {call as fetchMany} from 'core/ajax';

export const init = () => {
    const desk = document.querySelector('[data-region="desk"]');
    const region = name => desk.querySelector(`[data-region="${name}"]`);
    const steps = [...desk.querySelectorAll('.dk-steps > li')];
    const skew = Number(desk.dataset.now) * 1000 - Date.now();
    const waiting = new Map();
    const seen = new Set();
    let begun = Number(desk.dataset.begun);
    let step = Number(desk.dataset.step);
    let shared = false;
    let saving = null;
    let timer = 0;

    // Saving: the newest value of each field waits here until the server has it.

    const flush = async() => {
        clearTimeout(timer);
        if (saving) {
            await saving;
        }
        if (!waiting.size) {
            return true;
        }
        const batch = [...waiting];
        waiting.clear();
        saving = Promise.all(fetchMany(batch.map(([, args]) => ({methodname: 'local_nika_save_desk', args}))))
            .then(() => true)
            .catch(() => {
                batch.forEach(([key, args]) => waiting.has(key) || waiting.set(key, args));
                timer = setTimeout(flush, AGAIN);
                return false;
            });
        const good = await saving;
        saving = null;
        // While something newer waits, nothing is called saved.
        if (!good) {
            region('saved').textContent = desk.dataset.failed;
        } else if (!waiting.size) {
            region('saved').textContent = desk.dataset.saved;
        }
        return good;
    };

    const save = (userid, field, value, pause = 0) => {
        waiting.set(`${userid} ${field}`, {lessonid: Number(desk.dataset.lesson), userid: Number(userid), field, value: String(value)});
        region('saved').textContent = '';
        clearTimeout(timer);
        timer = setTimeout(flush, pause);
    };

    // Points and notes.

    const nameMark = button => {
        const {value} = button.dataset;
        button.setAttribute('aria-label', `${button.dataset.label} ${value === '-' ? desk.dataset.markNone : desk.dataset[`mark${value}`]}`);
    };
    desk.querySelectorAll('[data-action="mark"]').forEach(button => {
        nameMark(button);
        button.addEventListener('click', () => {
            button.dataset.value = ORDER[(ORDER.indexOf(button.dataset.value) + 1) % ORDER.length];
            nameMark(button);
            const marks = [...button.parentElement.children].map(mark => mark.dataset.value).join('');
            save(button.closest('[data-user]').dataset.user, 'points', marks, PAUSE);
        });
    });
    desk.querySelectorAll('[data-field]').forEach(field => field.addEventListener('input', () => {
        save(field.closest('[data-user]').dataset.user, field.dataset.field, field.value, PAUSE);
    }));
    window.addEventListener('beforeunload', event => {
        if (waiting.size) {
            flush();
            event.preventDefault();
        }
    });
    desk.addEventListener('submit', async event => {
        // The record of the lesson is sent after the last note has arrived.
        if (waiting.size || saving) {
            event.preventDefault();
            if (await flush()) {
                desk.submit();
            }
        }
    });
    if (!region('go')) {
        return;
    }

    // The plan.

    const draw = () => {
        const passed = (Date.now() + skew - begun * 1000) / 60000;
        region('go').hidden = !begun || !steps.length;
        if (region('start')) {
            region('start').hidden = !!begun;
        }
        steps.forEach((item, i) => {
            const current = !!begun && i + 1 === step;
            item.classList.toggle('is-current', current);
            item.classList.toggle('is-done', !!begun && i + 1 < step);
            item.querySelector('button').setAttribute('aria-current', current ? 'step' : 'false');
            // Whoever is ahead of the plan sees the minutes of the step and not more.
            const left = Math.min(Math.ceil(Number(item.dataset.to) - passed), item.dataset.to - item.dataset.from);
            item.classList.toggle('is-over', current && left < 0);
            const text = current ? (left < 0 ? desk.dataset.over : desk.dataset.left).replace('{n}', Math.abs(left)) : '';
            if (item.querySelector('[data-region="left"]').textContent !== text) {
                item.querySelector('[data-region="left"]').textContent = text;
            }
        });
        desk.querySelector('[data-action="next"]').hidden = step >= steps.length;
        desk.querySelector('[data-action="end"]').hidden = step < steps.length;
    };

    const share = () => {
        // The class gets the material of this lesson without another click.
        const select = document.querySelector('[data-region="lessons"]');
        select.value = desk.dataset.number;
        select.dispatchEvent(new Event('change', {bubbles: true}));
        shared = true;
    };

    const notePeople = () => desk.querySelectorAll('.dk-person').forEach(person => {
        const {user} = person.dataset;
        if (begun && person.classList.contains('is-here') && !seen.has(user)) {
            seen.add(user);
            save(user, 'present', 1);
        }
    });

    const go = number => {
        step = number;
        begun = number ? begun || Math.floor((Date.now() + skew) / 1000) : 0;
        save(0, 'step', number);
        draw();
        notePeople();
        steps[number - 1]?.scrollIntoView({block: 'nearest'});
    };

    desk.addEventListener('click', event => {
        const button = event.target.closest('[data-action]');
        const action = button?.dataset.action;
        if (action === 'start') {
            go(1);
            share();
        } else if (action === 'next') {
            go(Math.min(step + 1, steps.length));
        } else if (action === 'step' && begun) {
            go(Number(button.dataset.step));
        } else if (action === 'reset') {
            seen.clear();
            go(0);
        } else if (action === 'end' && (waiting.size || saving)) {
            event.preventDefault();
            flush().then(good => good && window.location.assign(button.href));
        }
    });

    desk.closest('[data-region="nika-classroom"]').addEventListener('nika:room', ({detail}) => {
        desk.querySelectorAll('.dk-person').forEach(person => {
            person.classList.toggle('is-here', detail.people.includes(`user-${person.dataset.user}`));
        });
        region('exposed').hidden = !detail.exposed;
        region('private').hidden = detail.exposed;
        notePeople();
        if (begun && !shared) {
            share();
        }
    });
    draw();
    setInterval(draw, 1000);
};
