// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.


/** Milliseconds to wait for the partner before giving up. */
const PATIENCE = 20000;

/**
 * Speaking with the artificial partner: one microphone, one voice and the words of both on the screen. Nothing is stored.
 *
 * @module     local_nika/talk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {call as fetchMany} from 'core/ajax';
import Notification from 'core/notification';

const loadLibrary = url => new Promise((resolve, reject) => window.require([url], resolve, reject));

export const init = async() => {
    const root = document.querySelector('[data-region="nika-talk"]');
    const config = JSON.parse(root.dataset.config);
    const strings = config.strings;
    const region = name => root.querySelector(`[data-region="${name}"]`);
    const buttons = root.querySelectorAll('[data-action="dialogue"], [data-action="free"]');
    const lesson = root.querySelector('[name="lesson"]');
    const roles = root.querySelectorAll('[name="role"]');
    const lock = locked => buttons.forEach(button => {
        button.disabled = locked;
    });
    const LiveKit = await loadLibrary(config.library).catch(Notification.exception);
    if (!LiveKit) {
        return;
    }
    const {Room, RoomEvent, Track, createLocalAudioTrack} = LiveKit;
    let room = null;
    let clock = 0;
    let patience = 0;

    const finish = text => {
        clearInterval(clock);
        clearTimeout(patience);
        root.querySelectorAll('audio').forEach(element => element.remove());
        region('room').hidden = true;
        region('lobby').hidden = false;
        region('result').textContent = text;
        region('result').hidden = false;
        root.dataset.state = 'lobby';
        region('result').focus();
        lock(false);
    };

    const showClock = seconds => {
        const end = Date.now() + seconds * 1000;
        const draw = () => {
            const left = Math.max(0, Math.round((end - Date.now()) / 1000));
            region('clock').textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;
        };
        draw();
        clock = setInterval(draw, 1000);
    };

    // The words arrive piece by piece. A sentence of the student may be replaced by a better version of itself.
    const showWords = async(reader, {identity}) => {
        const own = identity === room.localParticipant.identity;
        const key = reader.info.attributes?.['lk.segment_id'] ?? reader.info.id;
        let line = region('lines').querySelector(`[data-key="${CSS.escape(key)}"]`);
        if (!line) {
            line = document.createElement('li');
            line.dataset.key = key;
            line.className = own ? 'is-own' : '';
            const name = document.createElement('b');
            name.textContent = own ? strings.you : strings.partner;
            const words = document.createElement('span');
            words.lang = 'de';
            line.append(name, words);
            region('lines').append(line);
        }
        let text = '';
        try {
            for await (const piece of reader) {
                text += piece;
                line.lastChild.textContent = text;
                region('lines').scrollTop = region('lines').scrollHeight;
            }
        } catch {
            // The talk ended in the middle of a sentence. What has arrived stays on the page.
        }
    };

    const start = async topic => {
        lock(true);
        region('result').hidden = true;
        let microphone = null;
        try {
            microphone = await createLocalAudioTrack({echoCancellation: true, noiseSuppression: true});
        } catch {
            finish(strings.nomic);
            return;
        }
        let talk = null;
        try {
            talk = await fetchMany([{methodname: 'local_nika_start_talk', args: {topic}}])[0];
        } catch (error) {
            microphone.stop();
            finish(error.message ?? strings.failed);
            return;
        }
        let reason = '';
        let met = false;
        let score = '';
        room = new Room();
        region('lines').replaceChildren();
        region('clock').textContent = '';
        region('line').hidden = true;
        region('state').textContent = strings.connecting;
        region('lobby').hidden = true;
        region('room').hidden = false;
        root.dataset.state = 'room';
        room.registerTextStreamHandler('lk.transcription', showWords);
        room
            .on(RoomEvent.TrackSubscribed, track => {
                if (track.kind === Track.Kind.Audio) {
                    root.append(track.attach());
                }
            })
            .on(RoomEvent.ParticipantAttributesChanged, changed => {
                if (changed['nika.end']) {
                    reason = changed['nika.end'];
                }
                if ('nika.line' in changed) {
                    region('line').hidden = !changed['nika.line'];
                    region('line').lastChild.textContent = changed['nika.line'];
                }
                score = changed['nika.score'] ?? score;
                const state = changed['lk.agent.state'];
                if (!strings[state]) {
                    return;
                }
                if (!met) {
                    met = true;
                    clearTimeout(patience);
                    showClock(talk.seconds);
                }
                region('state').textContent = strings[state];
                root.dataset.partner = state;
            })
            .on(RoomEvent.Disconnected, () => {
                microphone.stop();
                if (reason === 'done') {
                    // The same dialogue again, now the other way round.
                    [...roles].find(role => !role.checked).checked = true;
                }
                const end = met ? strings[`end_${reason}`] ?? strings.end_left : reason ? strings.end_error : strings.nobody;
                finish(met && score ? `${end} ${strings.score.replace('{$a}', score)}` : end);
            });
        try {
            await room.connect(config.server, talk.pass);
            await room.startAudio().catch(() => null);
            await room.localParticipant.publishTrack(microphone, {source: Track.Source.Microphone});
        } catch {
            if (root.dataset.state === 'room') {
                reason = 'error';
                room.disconnect();
                microphone.stop();
                finish(strings.failed);
            }
            return;
        }
        patience = setTimeout(() => room.disconnect(), PATIENCE);
        if (met) {
            clearTimeout(patience);
        }
    };

    const showRoles = () => {
        const names = JSON.parse(lesson.selectedOptions[0].dataset.roles);
        roles.forEach((role, i) => {
            role.nextElementSibling.textContent = names[i];
        });
    };
    if (lesson) {
        lesson.addEventListener('change', showRoles);
        showRoles();
    }
    buttons.forEach(button => button.addEventListener('click', () => start(button.dataset.action === 'free' ?
        root.querySelector('[name="topic"]:checked').value :
        `lesson-${lesson.value}-${root.querySelector('[name="role"]:checked').value}`)));
    root.querySelector('[data-action="stop"]').addEventListener('click', () => room?.disconnect());
    lock(false);
};
