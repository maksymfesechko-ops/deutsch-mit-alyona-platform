/**
 * The nut trainer: pick the article, crack the nut, say whether you knew the word.
 *
 * @module     local_nika/trainer
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {call as fetchMany} from 'core/ajax';
import Notification from 'core/notification';

const speak = text => {
    if (!window.speechSynthesis) {
        return;
    }
    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = 'de-DE';
    utterance.rate = 0.9;
    window.speechSynthesis.cancel();
    window.speechSynthesis.speak(utterance);
};

const player = new Audio();

// The recorded word, or the voice of the browser while there is no recording.
const say = card => {
    const text = `${card.article} ${card.word}`;
    window.speechSynthesis?.cancel();
    if (!card.sound) {
        speak(text);
        return;
    }
    player.src = card.sound;
    player.play().catch(error => {
        // Another word has started or the browser does not allow sound yet: not a reason for a second voice.
        if (!['AbortError', 'NotAllowedError'].includes(error.name)) {
            speak(text);
        }
    });
};

export const init = () => {
    const root = document.querySelector('[data-region="nika-trainer"]');
    const cards = JSON.parse(root.dataset.cards);
    if (!cards.length) {
        return;
    }
    const region = name => root.querySelector(`[data-region="${name}"]`);
    const nut = root.querySelector('.tr-nut');
    const dots = [...region('shelf').children];
    let index = 0;
    // Words the learner missed come back at the end of the round; only the first answer counts for the dot.
    const queue = cards.map((card, position) => ({...card, position, missed: false}));

    const setActions = name => ['ask-article', 'ask-crack', 'rate'].forEach(item => {
        region(item).hidden = item !== name;
    });

    const show = () => {
        const card = queue[index];
        nut.classList.remove('is-open');
        nut.disabled = Boolean(card.article);
        region('prompt').textContent = card.translation;
        region('word').textContent = '';
        region('example').textContent = '';
        setActions(card.article ? 'ask-article' : 'ask-crack');
    };

    const open = () => {
        const card = queue[index];
        const word = region('word');
        word.textContent = '';
        if (card.article) {
            const article = document.createElement('span');
            article.className = `nut-article art-${card.article}`;
            article.textContent = card.article;
            word.append(article, ' ');
        }
        word.append(card.word);
        if (card.forms) {
            const forms = document.createElement('small');
            forms.textContent = card.forms;
            word.append(forms);
        }
        const german = document.createElement('span');
        german.lang = 'de';
        german.textContent = card.example;
        const translation = document.createElement('span');
        translation.textContent = card.exampletranslation;
        region('example').replaceChildren(german, translation);
        nut.classList.add('is-open');
        nut.disabled = true;
        // After a wrong article the word can only be repeated.
        region('rate').querySelector('[data-known="1"]').hidden = card.missed;
        setActions('rate');
        say(card);
    };

    const rate = async known => {
        const card = queue[index];
        const buttons = region('rate').querySelectorAll('button');
        buttons.forEach(button => {
            button.disabled = true;
        });
        try {
            // A word missed in this round stays due today, even if the repeat goes well.
            if (!card.repeat) {
                await fetchMany([{methodname: 'local_nika_save_answer', args: {wordid: card.id, known}}])[0];
                dots[card.position].className = known ? 'done' : 'again';
            }
            if (!known) {
                queue.push({...card, repeat: true, missed: false});
            } else if (card.repeat) {
                dots[card.position].className = 'done';
            }
            index++;
            if (index < queue.length) {
                show();
                root.querySelector('.tr-actions:not([hidden]) button').focus();
            } else {
                region('stage').hidden = true;
                region('done').hidden = false;
            }
        } catch (error) {
            Notification.exception(error);
        }
        buttons.forEach(button => {
            button.disabled = false;
        });
    };

    root.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button) {
            return;
        }
        if (button.dataset.article) {
            const card = queue[index];
            if (button.dataset.article !== card.article) {
                card.missed = true;
                nut.classList.remove('is-shaking');
                // Restart the animation.
                void nut.offsetWidth;
                nut.classList.add('is-shaking');
                button.disabled = true;
                return;
            }
            region('ask-article').querySelectorAll('button').forEach(item => {
                item.disabled = false;
            });
            open();
        } else if (button.dataset.action === 'crack') {
            open();
        } else if (button.dataset.action === 'listen') {
            say(queue[index]);
        } else if (button.dataset.known) {
            rate(button.dataset.known === '1');
        }
    });
    show();
};
