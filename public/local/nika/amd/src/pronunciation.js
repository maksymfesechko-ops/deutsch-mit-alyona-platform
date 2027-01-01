/**
 * Read a sentence aloud: record it here, let the school's server check it, colour the words.
 *
 * @module     local_nika/pronunciation
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {call as fetchMany} from 'core/ajax';
import {getStrings} from 'core/str';

const RATE = 16000;
const LONGEST = 12000;

/**
 * The recording as the server wants it: WAV, 16 kHz, mono, 16 bit.
 *
 * @param {Blob} blob
 * @returns {Promise<Uint8Array>}
 */
const toWav = async blob => {
    const reader = new OfflineAudioContext(1, 1, RATE);
    const sound = await reader.decodeAudioData(await blob.arrayBuffer());
    const context = new OfflineAudioContext(1, Math.max(1, Math.ceil(sound.duration * RATE)), RATE);
    const source = context.createBufferSource();
    source.buffer = sound;
    source.connect(context.destination);
    source.start();
    const samples = (await context.startRendering()).getChannelData(0);
    const view = new DataView(new ArrayBuffer(44 + samples.length * 2));
    const text = (at, value) => [...value].forEach((letter, i) => view.setUint8(at + i, letter.charCodeAt(0)));
    text(0, 'RIFF');
    view.setUint32(4, 36 + samples.length * 2, true);
    text(8, 'WAVEfmt ');
    view.setUint32(16, 16, true);
    view.setUint16(20, 1, true);
    view.setUint16(22, 1, true);
    view.setUint32(24, RATE, true);
    view.setUint32(28, RATE * 2, true);
    view.setUint16(32, 2, true);
    view.setUint16(34, 16, true);
    text(36, 'data');
    view.setUint32(40, samples.length * 2, true);
    samples.forEach((sample, i) => view.setInt16(44 + i * 2, Math.max(-1, Math.min(1, sample)) * 32767, true));
    return new Uint8Array(view.buffer);
};

const toBase64 = bytes => {
    let text = '';
    for (let i = 0; i < bytes.length; i += 0x8000) {
        text += String.fromCharCode(...bytes.subarray(i, i + 0x8000));
    }
    return btoa(text);
};

export const init = async() => {
    const root = document.querySelector('[data-region="nika-reading"]');
    const sentences = JSON.parse(root.dataset.sentences);
    if (!sentences.length) {
        return;
    }
    const names = ['start', 'record', 'stop', 'recording', 'checking', 'good', 'some', 'nomicrophone', 'error_busy',
        'good_word', 'fair_word', 'again_word', 'missed_word'];
    const texts = await getStrings(names.map(name => ({key: `pronunciation_${name}`, component: 'local_nika'})));
    const say = Object.fromEntries(names.map((name, i) => [name, texts[i]]));
    const region = name => root.querySelector(`[data-region="${name}"]`);
    const button = name => root.querySelector(`[data-action="${name}"]`);
    let index = 0;
    let recorder = null;
    let timer = 0;
    const player = new Audio();
    const example = new Audio();

    const message = text => {
        region('message').textContent = text;
    };

    const show = () => {
        const sentence = sentences[index];
        player.pause();
        example.pause();
        region('sentence').textContent = sentence.text;
        region('translation').textContent = sentence.translation;
        region('count').textContent = `${index + 1} / ${sentences.length}`;
        region('hints').replaceChildren();
        message(say.start);
    };

    // A click on a word plays the learner's own voice, only this word.
    const replay = word => {
        clearTimeout(timer);
        player.currentTime = Math.max(0, word.start - 0.1);
        player.play();
        timer = setTimeout(() => player.pause(), (word.end - word.start + 0.25) * 1000);
    };

    const showResult = words => {
        region('sentence').replaceChildren(...words.flatMap(word => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = `rd-word is-${word.status}`;
            item.textContent = word.text;
            item.setAttribute('aria-label', `${word.text}: ${say[`${word.status}_word`]}`);
            item.addEventListener('click', () => replay(word));
            return [item, ' '];
        }));
        region('hints').replaceChildren(...words.filter(word => word.hint).map(word => {
            const item = document.createElement('li');
            const name = document.createElement('strong');
            name.lang = 'de';
            name.textContent = word.text;
            item.append(name, ' ', word.hint);
            return item;
        }));
        message(words.every(word => word.status === 'good') ? say.good : say.some);
    };

    const setBusy = busy => ['listen', 'record', 'next'].forEach(name => {
        button(name).disabled = busy;
    });

    const check = async blob => {
        setBusy(true);
        message(say.checking);
        try {
            const recording = await toWav(blob);
            URL.revokeObjectURL(player.src);
            player.src = URL.createObjectURL(new Blob([recording], {type: 'audio/wav'}));
            showResult(await fetchMany([{
                methodname: 'local_nika_check_reading',
                args: {wordid: sentences[index].id, recording: toBase64(recording)},
            }])[0]);
        } catch (error) {
            // Moodle sends its own explanation, a browser that cannot decode the sound does not.
            message(error.errorcode ? error.message : say.error_busy);
        }
        setBusy(false);
        button('record').focus();
    };

    const record = async() => {
        window.speechSynthesis?.cancel();
        example.pause();
        player.pause();
        button('record').disabled = true;
        let stream;
        try {
            stream = await navigator.mediaDevices.getUserMedia({audio: {channelCount: 1}});
        } catch {
            message(say.nomicrophone);
            button('record').disabled = false;
            return;
        }
        const parts = [];
        recorder = new MediaRecorder(stream);
        recorder.addEventListener('dataavailable', event => parts.push(event.data));
        const limit = setTimeout(() => recorder?.stop(), LONGEST);
        recorder.addEventListener('stop', () => {
            clearTimeout(limit);
            stream.getTracks().forEach(track => track.stop());
            const type = recorder.mimeType;
            recorder = null;
            button('record').textContent = say.record;
            button('record').classList.remove('is-recording');
            check(new Blob(parts, {type}));
        });
        show();
        recorder.start();
        setBusy(true);
        button('record').disabled = false;
        button('record').textContent = say.stop;
        button('record').classList.add('is-recording');
        message(say.recording);
    };

    button('record').addEventListener('click', () => recorder ? recorder.stop() : record());
    button('next').addEventListener('click', () => {
        index = (index + 1) % sentences.length;
        show();
    });
    const speak = text => {
        if (window.speechSynthesis) {
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'de-DE';
            utterance.rate = 0.9;
            window.speechSynthesis.speak(utterance);
        }
    };

    button('listen').addEventListener('click', () => {
        const {text, sound} = sentences[index];
        player.pause();
        window.speechSynthesis?.cancel();
        if (!sound) {
            speak(text);
            return;
        }
        example.src = sound;
        example.play().catch(error => {
            if (!['AbortError', 'NotAllowedError'].includes(error.name)) {
                speak(text);
            }
        });
    });
    show();
};
