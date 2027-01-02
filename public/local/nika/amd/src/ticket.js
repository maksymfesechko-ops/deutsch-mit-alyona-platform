/**
 * Pictures and short videos of the screen for a report.
 *
 * @module     local_nika/ticket
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
export const init = () => {
    const form = document.querySelector('[data-region="ticket"]');
    const input = form.querySelector('input[type="file"]');
    form.elements.screen.value = `${innerWidth}x${innerHeight}`;
    // A second press would send the same report again.
    form.addEventListener('submit', () => {
        setTimeout(() => {
            form.querySelector('.btn-primary').disabled = true;
        });
    });
    addEventListener('pageshow', () => {
        form.querySelector('.btn-primary').disabled = false;
    });
    if (!input) {
        return;
    }
    const list = form.querySelector('[data-region="chosen"]');
    const problem = form.querySelector('[data-region="problem"]');
    const most = Number(form.dataset.files);
    let files = [];

    const show = () => {
        // All files travel in one form, so together they have to fit too.
        const large = files.reduce((sum, file) => sum + file.size, 0) > Number(form.dataset.size) * 1024 * 1024;
        problem.textContent = files.length > most ? problem.dataset.toomany : large ? problem.dataset.large : '';
        input.setCustomValidity(problem.textContent);
        const transfer = new DataTransfer();
        files.forEach(file => transfer.items.add(file));
        input.files = transfer.files;
        list.replaceChildren(...files.map(file => {
            const item = document.createElement('li');
            const name = document.createElement('span');
            name.textContent = `${file.name}, ${(file.size / 1024 / 1024).toFixed(1)} MB`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-link';
            remove.textContent = list.dataset.remove;
            remove.setAttribute('aria-label', `${list.dataset.remove}: ${file.name}`);
            remove.addEventListener('click', () => {
                files = files.filter(other => other !== file);
                show();
            });
            item.append(name, remove);
            return item;
        }));
    };
    input.addEventListener('change', () => {
        files = [...files, ...input.files];
        show();
    });

    // Phones have no screen capture in the browser. There people choose a picture or a video they have made.
    if (!navigator.mediaDevices?.getDisplayMedia || !window.MediaRecorder) {
        return;
    }
    form.querySelector('.tk-capture').hidden = false;
    const capture = () => navigator.mediaDevices.getDisplayMedia({video: {frameRate: 10}, audio: false}).catch(() => null);
    const end = stream => stream.getTracks().forEach(track => track.stop());

    form.querySelector('[data-action="shot"]').addEventListener('click', async() => {
        const stream = await capture();
        if (!stream) {
            return;
        }
        const video = document.createElement('video');
        video.muted = true;
        video.srcObject = stream;
        await video.play();
        // The window in which the browser asks is still closing.
        await new Promise(resolve => setTimeout(resolve, 400));
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        end(stream);
        canvas.toBlob(blob => {
            files = [...files, new File([blob], `screen-${files.length + 1}.png`, {type: 'image/png'})];
            show();
        }, 'image/png');
    });

    const record = form.querySelector('[data-action="record"]');
    const label = record.textContent;
    let stop = null;
    record.addEventListener('click', async() => {
        if (stop) {
            stop();
            return;
        }
        const stream = await capture();
        if (!stream) {
            return;
        }
        const type = ['video/mp4', 'video/webm'].find(one => MediaRecorder.isTypeSupported(one)) ?? '';
        const recorder = new MediaRecorder(stream, {mimeType: type, videoBitsPerSecond: 1500000});
        const parts = [];
        let left = Number(form.dataset.seconds);
        const tell = () => {
            record.textContent = `${record.dataset.stop} (${left})`;
        };
        const timer = setInterval(() => {
            left--;
            tell();
            if (left <= 0) {
                stop?.();
            }
        }, 1000);
        stop = () => {
            stop = null;
            clearInterval(timer);
            recorder.stop();
        };
        stream.getVideoTracks()[0].addEventListener('ended', () => stop?.());
        recorder.addEventListener('dataavailable', event => parts.push(event.data));
        recorder.addEventListener('stop', () => {
            end(stream);
            record.textContent = label;
            const kind = type || 'video/webm';
            files = [...files, new File(parts, `screen-${files.length + 1}.${kind.split('/')[1]}`, {type: kind})];
            show();
        });
        recorder.start();
        tell();
    });
};
