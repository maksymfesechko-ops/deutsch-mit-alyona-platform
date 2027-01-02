// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/** Milliseconds to wait for the camera and the microphone before the student may enter without them. */
const PATIENCE = 4000;

/** Milliseconds between two repetitions of the board and the lesson. */
const REPEAT = 4000;

/**
 * The live classroom: video through the school's LiveKit server, a shared board, lesson material and chat.
 *
 * @module     local_nika/classroom
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import {call as fetchMany} from 'core/ajax';
import Notification from 'core/notification';

const loadLibrary = url => new Promise((resolve, reject) => window.require([url], resolve, reject));

const make = (tag, className = '', text = '') => {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = text;
    return element;
};

const isTeacher = participant => {
    try {
        return JSON.parse(participant.metadata || '{}').teacher === true;
    } catch {
        return false;
    }
};

export const init = async() => {
    const root = document.querySelector('[data-region="nika-classroom"]');
    const config = JSON.parse(root.dataset.config);
    const strings = config.strings;
    const region = name => root.querySelector(`[data-region="${name}"]`);
    const button = name => root.querySelector(`[data-action="${name}"]`);
    const boardKey = `nika-board-${config.room}`;
    const LiveKit = await loadLibrary(config.library).catch(Notification.exception);
    if (!LiveKit) {
        return;
    }
    const {Room, RoomEvent, Track, createLocalTracks} = LiveKit;
    const room = new Room({adaptiveStream: true, dynacast: true});
    const tiles = new Map();
    const hands = new Set();
    let lesson = 0;
    let preview = [];
    let meter = 0;
    let leaving = false;

    // Before the lesson: camera preview, sound level and choice of devices.

    const showProblem = text => {
        region('problem').textContent = text;
        region('problem').hidden = !text;
    };

    const stopPreview = () => {
        cancelAnimationFrame(meter);
        preview.forEach(track => track.stop());
        preview = [];
    };

    const showLevel = track => {
        const audio = new AudioContext();
        const analyser = audio.createAnalyser();
        audio.createMediaStreamSource(new MediaStream([track.mediaStreamTrack])).connect(analyser);
        const samples = new Uint8Array(analyser.fftSize);
        const draw = () => {
            if (track.mediaStreamTrack.readyState === 'ended') {
                audio.close();
                return;
            }
            analyser.getByteTimeDomainData(samples);
            const peak = samples.reduce((max, value) => Math.max(max, Math.abs(value - 128)), 0);
            region('level').style.width = `${Math.min(100, peak * 1.6)}%`;
            meter = requestAnimationFrame(draw);
        };
        draw();
    };

    const fillDevices = async(name, kind) => {
        const select = region(name);
        const chosen = select.value;
        const devices = await Room.getLocalDevices(kind, false).catch(() => []);
        select.replaceChildren(...devices.map((device, i) => new Option(device.label || `${i + 1}`, device.deviceId)));
        if (devices.some(device => device.deviceId === chosen)) {
            select.value = chosen;
        }
        select.disabled = !devices.length;
    };

    const startPreview = async() => {
        stopPreview();
        const wanted = {
            audio: {deviceId: region('microphones').value || undefined},
            video: {deviceId: region('cameras').value || undefined},
        };
        // One missing device must not switch off the other.
        const results = await Promise.allSettled([
            createLocalTracks({audio: wanted.audio, video: false}),
            createLocalTracks({audio: false, video: wanted.video}),
        ]);
        preview = results.flatMap(result => result.value ?? []);
        showProblem(results.some(result => result.status === 'rejected') ? strings.nodevice : '');
        const camera = preview.find(track => track.kind === Track.Kind.Video);
        const microphone = preview.find(track => track.kind === Track.Kind.Audio);
        region('preview').parentElement.classList.toggle('has-video', !!camera);
        camera?.attach(region('preview'));
        if (microphone) {
            showLevel(microphone);
        }
        await Promise.all([fillDevices('microphones', 'audioinput'), fillDevices('cameras', 'videoinput')]);
    };

    // Video tiles.

    const removeTile = key => {
        tiles.get(key)?.remove();
        tiles.delete(key);
    };

    const layout = () => {
        const people = [...tiles.keys()].filter(key => !key.startsWith('screen:')).length;
        region('tiles').dataset.count = people;
        region('tiles').classList.toggle('has-screen', people < tiles.size);
        const others = [...room.remoteParticipants.values()];
        const missing = config.teacher ? !others.length : !others.some(isTeacher);
        region('wait').hidden = !missing;
        region('wait').textContent = config.teacher ? strings.waitstudent : strings.wait;
        // The desk of the teacher listens: who is in the room, and can the class see this page.
        const screen = room.localParticipant.getTrackPublication(Track.Source.ScreenShare)?.track;
        root.dispatchEvent(new CustomEvent('nika:room', {detail: {
            people: others.map(participant => participant.identity),
            exposed: !!screen && screen.mediaStreamTrack.getSettings().displaySurface !== 'browser',
        }}));
    };

    const tileFor = (key, label) => {
        if (!tiles.has(key)) {
            const tile = make('div', 'cl-tile');
            tile.append(make('b', 'cl-initial', label.slice(0, 1)), make('span', 'cl-name', label));
            tiles.set(key, tile);
            region('tiles').append(tile);
        }
        return tiles.get(key);
    };

    const drawPerson = participant => {
        const own = participant === room.localParticipant;
        const name = participant.name || participant.identity;
        const role = own ? strings.you : isTeacher(participant) ? strings.teacher : '';
        const tile = tileFor(participant.identity, name);
        const raised = hands.has(participant.identity);
        tile.querySelector('.cl-name').textContent = name + (role ? ` (${role})` : '') + (raised ? `, ${strings.handup}` : '');
        tile.classList.toggle('is-own', own);
        tile.classList.toggle('is-teacher', isTeacher(participant));
        tile.classList.toggle('is-raised', raised);
        tile.classList.toggle('is-muted', !participant.isMicrophoneEnabled);
        tile.classList.toggle('is-speaking', participant.isSpeaking);
        const camera = participant.getTrackPublication(Track.Source.Camera);
        const shown = camera?.track && !camera.isMuted;
        tile.classList.toggle('has-video', !!shown);
        if (shown && tile.dataset.track !== camera.trackSid) {
            tile.querySelector('video')?.remove();
            tile.prepend(camera.track.attach());
            tile.dataset.track = camera.trackSid;
        }
        const screen = participant.getTrackPublication(Track.Source.ScreenShare);
        const key = `screen:${participant.identity}`;
        if (screen?.track && !tiles.has(key)) {
            const share = tileFor(key, strings.screenof.replace('{name}', name));
            share.classList.add('is-screen', 'has-video');
            share.prepend(screen.track.attach());
            region('tiles').prepend(share);
        } else if (!screen?.track) {
            removeTile(key);
        }
        layout();
    };

    const drawEveryone = () => [room.localParticipant, ...room.remoteParticipants.values()].forEach(drawPerson);

    // Board, lesson material, chat and raised hands travel as small messages through the same room.

    const send = (topic, data, to) => room.localParticipant.publishData(
        new TextEncoder().encode(JSON.stringify(data)),
        {reliable: true, topic, ...(to ? {destinationIdentities: [to]} : {})},
    ).catch(() => {
        region('status').textContent = strings.reconnecting;
    });

    // A guest of a trial lesson has only the key of the visit, the teacher in the same room has a login.
    const withLogin = config.teacher || !config.visit;

    const openTab = name => {
        root.querySelectorAll('[data-tab]').forEach(tab => {
            tab.setAttribute('aria-selected', tab.dataset.tab === name);
            tab.classList.toggle('has-news', tab.classList.contains('has-news') && tab.dataset.tab !== name);
        });
        root.querySelectorAll('[data-panel]').forEach(panel => {
            panel.hidden = panel.dataset.panel !== name;
        });
    };

    const markNews = name => {
        const tab = root.querySelector(`[data-tab="${name}"]`);
        tab.classList.toggle('has-news', tab.getAttribute('aria-selected') !== 'true');
    };

    const showLesson = async number => {
        if (number === lesson) {
            return;
        }
        lesson = number;
        if (!number) {
            region('material').replaceChildren();
            return;
        }
        try {
            // A guest of a trial lesson has no login, the key of the visit is enough.
            const args = {courseid: config.courseid, number, visit: config.visit};
            const {html} = await fetchMany([{methodname: 'local_nika_get_lesson', args}], true, withLogin)[0];
            if (lesson === number) {
                region('material').innerHTML = html;
                region('material').parentElement.scrollTop = 0;
            }
        } catch (error) {
            Notification.exception(error);
        }
    };

    const addMessage = (name, text, own) => {
        const item = make('li', own ? 'is-own' : '');
        item.append(make('strong', '', name), make('span', '', text));
        region('messages').append(item);
        item.scrollIntoView({block: 'nearest'});
    };

    // A sticker travels as a name. Only the pictures of the school can be shown.
    const addSticker = (name, sticker, own) => {
        const text = Object.hasOwn(config.stickers, sticker) ? config.stickers[sticker] : '';
        if (!text) {
            return;
        }
        addMessage(name, text, own);
        const item = region('messages').lastElementChild;
        const picture = make('img', 'cl-sticker');
        picture.src = `${config.stickerurl}${sticker}.webp`;
        picture.alt = '';
        picture.width = picture.height = 112;
        item.querySelector('span').lang = 'de';
        item.querySelector('span').before(picture);
        item.scrollIntoView({block: 'nearest'});
    };

    const setHand = (identity, up) => {
        hands[up ? 'add' : 'delete'](identity);
        const participant = room.getParticipantByIdentity(identity);
        if (participant) {
            drawPerson(participant);
        }
    };

    const sendState = to => {
        send('board', {text: region('board').value}, to);
        send('lesson', {number: lesson}, to);
    };

    const receive = (payload, participant, kind, topic) => {
        if (!participant) {
            return;
        }
        const data = JSON.parse(new TextDecoder().decode(payload));
        const fromTeacher = isTeacher(participant);
        if (topic === 'board' && fromTeacher) {
            if (region('board').value !== data.text) {
                region('board').value = data.text;
                markNews('board');
            }
        } else if (topic === 'lesson' && fromTeacher) {
            if (data.number && data.number !== lesson) {
                openTab('lesson');
            }
            showLesson(Number(data.number));
        } else if (topic === 'chat' && region('chatform')) {
            if (data.sticker) {
                addSticker(participant.name, String(data.sticker), false);
            } else {
                addMessage(participant.name, String(data.text).slice(0, 500), false);
            }
            markNews('chat');
        } else if (topic === 'hand') {
            setHand(participant.identity, data.up === true);
        } else if (topic === 'hello' && config.teacher) {
            // Someone came in later: show them what is on the board now.
            sendState(participant.identity);
        }
    };

    // Entering and leaving.

    const press = (name, on) => button(name).setAttribute('aria-pressed', on);

    const showButtons = () => {
        press('mic', room.localParticipant.isMicrophoneEnabled);
        press('cam', room.localParticipant.isCameraEnabled);
        if (button('screen')) {
            press('screen', room.localParticipant.isScreenShareEnabled);
        }
        drawPerson(room.localParticipant);
    };

    const join = async() => {
        button('join').disabled = true;
        const has = kind => preview.some(track => track.kind === kind);
        const wanted = {microphone: has(Track.Kind.Audio) && config.microphone, camera: has(Track.Kind.Video) && config.camera};
        const devices = {microphone: region('microphones').value, camera: region('cameras').value};
        try {
            const args = {courseid: config.courseid, groupid: config.groupid, studentid: config.studentid, visit: config.visit};
            const {pass} = await fetchMany([{methodname: 'local_nika_get_pass', args}], true, withLogin)[0];
            await room.connect(config.server, pass);
        } catch (error) {
            button('join').disabled = false;
            // The school says why it refuses: too early, not paid. Everything else is the connection.
            showProblem(error?.errorcode?.startsWith('classroom_') ? error.message : strings.failed);
            return;
        }
        stopPreview();
        region('lobby').hidden = true;
        region('room').hidden = false;
        root.dataset.state = 'room';
        drawEveryone();
        await room.startAudio().catch(() => null);
        await Promise.allSettled([
            wanted.microphone && room.localParticipant.setMicrophoneEnabled(true, {deviceId: devices.microphone}),
            wanted.camera && room.localParticipant.setCameraEnabled(true, {deviceId: devices.camera}),
        ]);
        showButtons();
        if (config.teacher) {
            sendState();
            // A message may get lost while somebody enters or reconnects, so the board and the lesson are repeated.
            setInterval(() => room.remoteParticipants.size && sendState(), REPEAT);
        } else {
            send('hello', {});
        }
    };

    room
        .on(RoomEvent.TrackSubscribed, (track, publication, participant) => {
            if (track.kind === Track.Kind.Audio) {
                root.append(track.attach());
            }
            drawPerson(participant);
        })
        .on(RoomEvent.TrackUnsubscribed, (track, publication, participant) => {
            track.detach().forEach(element => element.remove());
            if (publication.source === Track.Source.ScreenShare) {
                removeTile(`screen:${participant.identity}`);
                layout();
            } else {
                drawPerson(participant);
            }
        })
        .on(RoomEvent.TrackMuted, (publication, participant) => drawPerson(participant))
        .on(RoomEvent.TrackUnmuted, (publication, participant) => drawPerson(participant))
        .on(RoomEvent.LocalTrackPublished, showButtons)
        .on(RoomEvent.LocalTrackUnpublished, showButtons)
        .on(RoomEvent.ParticipantConnected, drawPerson)
        .on(RoomEvent.ParticipantDisconnected, participant => {
            hands.delete(participant.identity);
            removeTile(participant.identity);
            removeTile(`screen:${participant.identity}`);
            layout();
        })
        .on(RoomEvent.ActiveSpeakersChanged, drawEveryone)
        .on(RoomEvent.DataReceived, receive)
        .on(RoomEvent.Reconnecting, () => {
            region('status').textContent = strings.reconnecting;
        })
        .on(RoomEvent.Reconnected, () => {
            region('status').textContent = '';
        })
        .on(RoomEvent.Disconnected, () => {
            region('room').hidden = true;
            root.dataset.state = 'left';
            region('status').textContent = leaving ? strings.left : strings.lost;
        });

    // Controls.

    const toggles = {
        mic: () => room.localParticipant.setMicrophoneEnabled(!room.localParticipant.isMicrophoneEnabled),
        cam: () => room.localParticipant.setCameraEnabled(!room.localParticipant.isCameraEnabled),
        screen: () => room.localParticipant.setScreenShareEnabled(!room.localParticipant.isScreenShareEnabled),
    };
    Object.entries(toggles).filter(([name]) => button(name)).forEach(([name, toggle]) => button(name).addEventListener('click', async() => {
        region('status').textContent = '';
        button(name).disabled = true;
        try {
            await toggle();
        } catch (error) {
            // Closing the browser's own screen picker is not a problem to report.
            if (name !== 'screen') {
                region('status').textContent = strings.nodevice;
            }
        }
        button(name).disabled = false;
        showButtons();
    }));
    if (button('screen') && !navigator.mediaDevices?.getDisplayMedia) {
        button('screen').disabled = true;
        button('screen').title = strings.noscreen;
    }
    button('hand').addEventListener('click', () => {
        const up = !hands.has(room.localParticipant.identity);
        press('hand', up);
        setHand(room.localParticipant.identity, up);
        send('hand', {up});
    });
    button('leave').addEventListener('click', () => {
        leaving = true;
        room.disconnect();
    });
    button('join').addEventListener('click', join);
    root.querySelectorAll('[data-tab]').forEach(tab => tab.addEventListener('click', () => openTab(tab.dataset.tab)));
    region('chatform')?.addEventListener('submit', event => {
        event.preventDefault();
        const input = event.target.querySelector('input');
        const text = input.value.trim();
        if (text) {
            send('chat', {text});
            addMessage(room.localParticipant.name, text, true);
            input.value = '';
        }
    });
    region('stickers')?.addEventListener('click', event => {
        const sticker = event.target.closest('[data-sticker]')?.dataset.sticker;
        if (sticker) {
            send('chat', {sticker});
            addSticker(room.localParticipant.name, sticker, true);
            region('stickers').open = false;
        }
    });
    if (config.teacher) {
        // The teacher keeps the board after reloading the page.
        region('board').value = sessionStorage.getItem(boardKey) ?? '';
        let timer = 0;
        region('board').addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                sessionStorage.setItem(boardKey, region('board').value);
                send('board', {text: region('board').value});
            }, 150);
        });
        region('lessons').addEventListener('change', event => {
            const number = Number(event.target.value);
            showLesson(number);
            send('lesson', {number});
        });
    }
    ['microphones', 'cameras'].forEach(name => region(name).addEventListener('change', startPreview));

    // Whoever is faster than the camera would enter without it. Whoever does not answer the browser's question may still enter.
    await Promise.race([startPreview(), new Promise(resolve => {
        setTimeout(resolve, PATIENCE);
    })]);
    button('join').disabled = false;
};
