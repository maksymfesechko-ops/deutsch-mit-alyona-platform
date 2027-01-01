// Behaviour of the public website: menus, the sample talk, tabs and nuts. No libraries.
(() => {
    const all = (selector, root = document) => [...root.querySelectorAll(selector)];
    const one = (selector, root = document) => root.querySelector(selector);
    document.documentElement.classList.remove('no-js');

    // Menus close with Escape, with a click outside and when the focus leaves them.
    const menus = all('[data-menu]');
    const close = (menu, focus) => {
        if (menu.open) {
            menu.open = false;
            if (focus) {
                one('summary', menu).focus();
            }
        }
    };
    menus.forEach(menu => {
        menu.addEventListener('toggle', () => {
            if (menu.open) {
                menus.filter(other => other !== menu).forEach(other => close(other));
            }
        });
        menu.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                close(menu, true);
            }
        });
        menu.addEventListener('focusout', e => {
            if (e.relatedTarget && !menu.contains(e.relatedTarget)) {
                close(menu);
            }
        });
        menu.addEventListener('click', e => {
            if (e.target.closest('a')) {
                close(menu);
            }
        });
    });
    document.addEventListener('click', e => menus.filter(menu => !menu.contains(e.target)).forEach(menu => close(menu)));

    // Motion can be switched off for good on this device.
    const calm = one('[data-calm]');
    if (calm) {
        const show = on => {
            document.documentElement.classList.toggle('calm', on);
            calm.setAttribute('aria-pressed', on);
        };
        show(localStorage.getItem('nika-calm') === '1');
        calm.addEventListener('click', () => {
            const on = !document.documentElement.classList.contains('calm');
            localStorage.setItem('nika-calm', on ? '1' : '0');
            show(on);
        });
    }

    // The sample talk: the visitor answers, Nika explains what a wrong answer would mean.
    const talk = one('[data-talk]');
    if (talk) {
        const data = JSON.parse(one('script', talk).textContent);
        const log = one('[data-log]', talk);
        const view = one('[data-scroll]', talk);
        const hint = one('[data-hint]', talk);
        const choices = one('[data-choices]', talk);
        const line = (text, me) => {
            const item = document.createElement('li');
            item.className = me ? 'me' : '';
            const german = document.createElement('b');
            german.lang = 'de';
            german.textContent = text[0];
            const translation = document.createElement('span');
            translation.textContent = text[1];
            item.append(german, translation);
            log.append(item);
            view.scrollTop = view.scrollHeight;
        };
        const button = (text, german, action) => {
            const element = document.createElement('button');
            element.type = 'button';
            element.className = 'chip';
            element.textContent = text;
            if (german) {
                element.lang = 'de';
            }
            element.addEventListener('click', () => action(element));
            choices.append(element);
            return element;
        };
        const turn = (number, focus) => {
            const step = data.turns[number];
            line(step.says);
            choices.replaceChildren();
            if (!step.answers) {
                hint.textContent = data.done;
                const again = button(data.again, false, () => start(true));
                if (focus) {
                    again.focus({preventScroll: true});
                }
                return;
            }
            hint.textContent = step.hint;
            const buttons = step.answers.map(answer => button(answer.text[0], true, element => {
                if (answer.why) {
                    hint.textContent = answer.why;
                    element.disabled = true;
                    choices.querySelector('button:not(:disabled)').focus({preventScroll: true});
                    return;
                }
                line(answer.text, true);
                turn(number + 1, true);
            }));
            if (focus) {
                buttons[0].focus({preventScroll: true});
            }
        };
        const start = focus => {
            log.replaceChildren();
            turn(0, focus);
        };
        start(false);
    }

    // Phrases on the table: one sound at a time.
    const sound = new Audio();
    let playing = null;
    const stop = () => {
        sound.pause();
        playing?.classList.remove('is-playing');
        playing = null;
    };
    sound.addEventListener('ended', stop);
    all('[data-play]').forEach(button => button.addEventListener('click', () => {
        const again = playing === button;
        stop();
        if (!again) {
            playing = button;
            button.classList.add('is-playing');
            sound.src = button.dataset.play;
            sound.play().catch(stop);
        }
    }));

    // The header is part of the picture until the page moves.
    const head = one('.head');
    const moved = () => head.classList.toggle('is-moved', scrollY > 24);
    addEventListener('scroll', moved, {passive: true});
    moved();

    // Tabs.
    all('[data-tabs]').forEach(tabs => {
        const buttons = all('[role="tab"]', tabs);
        const select = (button, focus) => {
            buttons.forEach(other => {
                const on = other === button;
                other.setAttribute('aria-selected', on);
                other.tabIndex = on ? 0 : -1;
                document.getElementById(other.getAttribute('aria-controls')).hidden = !on;
            });
            if (focus) {
                button.focus();
            }
        };
        buttons.forEach((button, i) => {
            button.addEventListener('click', () => select(button));
            button.addEventListener('keydown', e => {
                const move = {ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: buttons.length - 1}[e.key];
                if (move !== undefined) {
                    e.preventDefault();
                    select(buttons[(move + buttons.length) % buttons.length], true);
                }
            });
        });
        select(buttons[0]);
    });

    // Nuts.
    const nuts = one('[data-nuts]');
    if (nuts) {
        const buttons = all('.nut', nuts);
        const hint = one('[data-nuts-hint]', nuts);
        const reset = one('[data-nuts-reset]', nuts);
        const first = hint.textContent;
        const show = (button, on) => button.setAttribute('aria-pressed', on);
        const update = () => {
            const done = buttons.every(button => button.getAttribute('aria-pressed') === 'true');
            hint.textContent = done ? hint.dataset.done : first;
            reset.hidden = !done;
        };
        buttons.forEach(button => button.addEventListener('click', () => {
            show(button, button.getAttribute('aria-pressed') !== 'true');
            update();
        }));
        reset.addEventListener('click', () => {
            buttons.forEach(button => show(button, false));
            update();
            buttons[0].focus();
        });
    }
})();
