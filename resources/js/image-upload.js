/**
 * The image upload field.
 *
 * The plain file input gave no feedback: the owner picked a file and
 * nothing said which file was picked, or whether it was the right one.
 * This adds the behaviour around it — the name of the chosen file, a
 * preview of it, and a drop target that accepts a file dragged onto it.
 *
 * The real input is left in place, so the browser still posts the file
 * the ordinary way. Nothing here touches the form's submit.
 */

const MAX_BYTES = 4 * 1024 * 1024;

const ACCEPTED = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif', 'image/bmp', 'image/svg+xml'];

function humanSize(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/** Show the chosen file, and warn when it is not usable. */
function describeFile(field, file) {
    const nameEl = field.querySelector('[data-upload-name]');
    if (!nameEl) return;

    if (!file) {
        nameEl.hidden = true;
        nameEl.textContent = '';
        return;
    }

    const problems = [];

    if (file.size > MAX_BYTES) {
        problems.push(`too large (${humanSize(file.size)}, the limit is 4 MB)`);
    }
    if (file.type && !ACCEPTED.includes(file.type)) {
        problems.push(`not an image (${file.type})`);
    }

    nameEl.hidden = false;

    if (problems.length) {
        nameEl.textContent = `${file.name} — ${problems.join(', ')}`;
        nameEl.classList.add('text-red-300/90');
        nameEl.classList.remove('text-white/60');
    } else {
        nameEl.textContent = `${file.name} — ${humanSize(file.size)}. It will be stored as AVIF.`;
        nameEl.classList.remove('text-red-300/90');
        nameEl.classList.add('text-white/60');
    }
}

/** Preview the chosen file straight away, before it is uploaded. */
function previewChosenFile(field, file) {
    if (!file || !file.type.startsWith('image/')) return;

    const holder = field.querySelector('.upload-field-preview');
    if (!holder) return;

    const url = URL.createObjectURL(file);

    let img = holder.querySelector('img');
    if (!img) {
        holder.innerHTML = '';
        img = document.createElement('img');
        img.className = 'upload-field-image';
        holder.appendChild(img);
    }
    img.src = url;
    img.alt = file.name;

    // The object URL is released once the image has painted, so the
    // memory is not held for the life of the page.
    img.addEventListener('load', () => URL.revokeObjectURL(url), { once: true });
}

export function initImageUploads(root = document) {
    const fields = root.querySelectorAll('[data-upload-field]');
    if (!fields.length) return;

    fields.forEach((field) => {
        if (field.dataset.uploadReady === '1') return;
        field.dataset.uploadReady = '1';

        const input = field.querySelector('[data-upload-input]');
        const drop = field.querySelector('[data-upload-drop]');
        if (!input) return;

        input.addEventListener('change', () => {
            const file = input.files?.[0];
            describeFile(field, file);
            previewChosenFile(field, file);
        });

        if (!drop) return;

        // A file dragged onto the page would otherwise make the browser
        // navigate away from it and lose the form.
        ['dragenter', 'dragover'].forEach((event) => {
            drop.addEventListener(event, (e) => {
                e.preventDefault();
                drop.classList.add('is-dragging');
            });
        });

        ['dragleave', 'drop'].forEach((event) => {
            drop.addEventListener(event, (e) => {
                e.preventDefault();
                drop.classList.remove('is-dragging');
            });
        });

        drop.addEventListener('drop', (e) => {
            const file = e.dataTransfer?.files?.[0];
            if (!file) return;

            // The browser's own file picker cannot be pointed at a file
            // that was dropped, so the files are set through the data
            // transfer instead. That is enough for the file to be posted.
            try {
                const transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
            } catch {
                // A browser that refuses the assignment still shows the
                // name and size, so the owner knows what was picked.
            }

            describeFile(field, file);
            previewChosenFile(field, file);
        });
    });
}
