/**
 * Admin course editor — single page app.
 *
 * Everything here updates the page in place. Saving a course field, adding a
 * module, importing a playlist or editing a lesson calls the admin JSON API
 * and patches the DOM, so the page never reloads and the admin never loses
 * their place.
 */
import { api, toast, withBusy, debounce, escapeHtml } from './admin';

const el = (sel, root = document) => root.querySelector(sel);
const els = (sel, root = document) => [...root.querySelectorAll(sel)];

/**
 * Mount the editor on the page.
 *
 * Exported so the admin shell can call it again after a client-side
 * navigation swaps the page content — a plain DOMContentLoaded listener
 * would only ever fire once.
 */
export function initCourseEditor() {
    const root = document.getElementById('course-editor');
    if (!root) return;

    // A swapped-in page re-runs this; bail out if it is already mounted so
    // listeners are not attached twice.
    if (root.dataset.editorMounted === '1') return;
    root.dataset.editorMounted = '1';

    const urls = JSON.parse(root.dataset.urls || '{}');
    const courseId = root.dataset.courseId;

    /**
     * Build a URL for a module or lesson route.
     *
     * The templates arrive with an __ID__ marker where the record id goes.
     * Appending the id instead used to leave the placeholder in the path,
     * so the request bound the wrong record and the edit silently did
     * nothing.
     */
    const forId = (template, id) => {
        if (!template) return '';
        return template.replace('__ID__', String(id));
    };

    /* ---------------------------------------------------------------- */
    /* State                                                            */
    /* ---------------------------------------------------------------- */

    /** Last known curriculum, kept in step with the server. */
    let curriculum = JSON.parse(root.dataset.curriculum || '{"modules":[]}');

    /* ---------------------------------------------------------------- */
    /* Rendering                                                        */
    /* ---------------------------------------------------------------- */

    const fmtDuration = (seconds) => {
        if (!seconds && seconds !== 0) return '';
        const s = Math.max(0, Math.floor(seconds));
        const m = Math.floor(s / 60);
        const h = Math.floor(m / 60);
        return h ? `${h}:${String(m % 60).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}` : `${m}:${String(s % 60).padStart(2, '0')}`;
    };

    function renderCurriculum() {
        const host = el('#curriculum');
        if (!host) return;

        if (!curriculum.modules.length) {
            host.innerHTML = `
                <div class="rounded-xl border border-dashed border-white/12 px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-white/70">No modules yet</p>
                    <p class="mt-1 text-xs text-white/40">Add a module below, or import a YouTube playlist to create lessons in one go.</p>
                </div>`;
            updateCounts();
            return;
        }

        host.innerHTML = curriculum.modules.map(moduleCard).join('');
        updateCounts();
    }

    function moduleCard(module) {
        const lessons = module.lessons.length
            ? module.lessons.map(lessonRow).join('')
            : `<li class="rounded-lg border border-dashed border-white/10 px-3 py-3 text-center text-[11px] text-white/35">No lessons in this module yet</li>`;

        return `
        <section class="admin-module rounded-2xl border border-white/[0.08] bg-[#0d0d0d]" data-module-id="${module.id}">
            <header class="flex flex-wrap items-center gap-2 border-b border-white/[0.06] px-4 py-3">
                <input class="field !w-auto !flex-1 !py-1.5 text-[13px] font-semibold" data-module-title
                       value="${escapeHtml(module.title)}" aria-label="Module title">
                <input class="field !w-32 !py-1.5 text-[11px]" data-module-days
                       value="${escapeHtml(module.day_range ?? '')}" placeholder="Days 1–9" aria-label="Day range">
                <button class="rounded-lg border border-white/10 px-2.5 py-1.5 text-[11px] text-white/60 transition hover:border-white/25 hover:text-white"
                        data-action="save-module" title="Save module name">Save</button>
                <button class="rounded-lg border border-red-500/25 px-2.5 py-1.5 text-[11px] text-red-300/80 transition hover:bg-red-500/10 hover:text-red-300"
                        data-action="delete-module" title="Delete module">Delete</button>
            </header>

            <ul class="space-y-2 p-3">
                ${lessons}
            </ul>

            <footer class="flex flex-wrap items-center gap-2 border-t border-white/[0.06] px-4 py-3">
                <input class="field !w-auto !flex-1 !py-1.5 text-[11px]" data-new-lesson-title placeholder="Lesson title (optional)">
                <input class="field !w-auto !flex-[2] !py-1.5 text-[11px]" data-new-lesson-input
                       placeholder="Paste a YouTube link or video ID" autocomplete="off">
                <button class="rounded-lg bg-[var(--color-gold)] px-3 py-1.5 text-[11px] font-semibold text-[#121212] transition hover:opacity-90"
                        data-action="add-lesson">Add lesson</button>
            </footer>
        </section>`;
    }

    function lessonRow(lesson) {
        const hasVideo = !!lesson.youtube_video_id;
        return `
        <li class="admin-row" data-lesson-id="${lesson.id}">
            <span class="admin-dot ${hasVideo ? 'bg-emerald-400' : 'bg-white/25'}" title="${hasVideo ? 'Has a video' : 'No video'}"></span>
            <span class="w-5 text-center text-[11px] tabular-nums text-white/30">${lesson.position ?? ''}</span>
            <input class="field !w-auto !flex-1 !py-1 !text-[12px]" data-lesson-title value="${escapeHtml(lesson.title)}" aria-label="Lesson title">
            <input class="field !w-56 !py-1 !text-[11px]" data-lesson-video
                   value="${escapeHtml(lesson.youtube_video_id ?? '')}" placeholder="video ID or link" aria-label="YouTube video ID">
            <input class="field !w-20 !py-1 !text-[11px] tabular-nums" data-lesson-duration
                   value="${lesson.duration_seconds ?? ''}" placeholder="secs" aria-label="Duration in seconds">
            <span class="w-11 text-[11px] tabular-nums text-white/40" data-lesson-length>${fmtDuration(lesson.duration_seconds)}</span>
            <label class="flex items-center gap-1 text-[11px] text-white/50" title="Visible to students">
                <input type="checkbox" data-lesson-published ${lesson.published ? 'checked' : ''} class="accent-[var(--color-gold)]">
            </label>
            <button class="rounded-md border border-white/10 px-2 py-1 text-[11px] text-white/60 transition hover:border-white/25 hover:text-white"
                    data-action="save-lesson">Save</button>
            ${hasVideo ? `<a class="rounded-md border border-white/10 px-2 py-1 text-[11px] text-white/50 transition hover:border-white/25 hover:text-white"
                    href="${lesson.url}" target="_blank" title="Open on YouTube">↗</a>` : ''}
            <button class="rounded-md border border-red-500/25 px-2 py-1 text-[11px] text-red-300/80 transition hover:bg-red-500/10"
                    data-action="delete-lesson" title="Delete lesson">✕</button>
        </li>`;
    }

    function updateCounts() {
        const lessons = curriculum.modules.reduce((n, m) => n + m.lessons.length, 0);
        const videos = curriculum.modules.reduce(
            (n, m) => n + m.lessons.filter((l) => l.youtube_video_id).length, 0);

        const set = (id, value) => {
            const node = document.getElementById(id);
            if (node) node.textContent = value;
        };
        set('curriculum-lesson-count', lessons);
        set('curriculum-video-count', videos);
    }

    /** Replace the curriculum from a server payload. */
    const applyCurriculum = (payload) => {
        if (!payload) return;
        curriculum = payload;
        renderCurriculum();
    };

    /* ---------------------------------------------------------------- */
    /* Save helpers                                                     */
    /* ---------------------------------------------------------------- */

    /** Save one course field, quietly. */
    const saveCourseField = debounce(async (input) => {
        const field = input.dataset.courseField;
        if (!field) return;

        const value = input.type === 'checkbox' ? input.checked : input.value;
        const body = { [field]: value };

        if (field === 'bullets') {
            body.bullets = value;
        }

        try {
            const res = await api(urls.updateCourse, { method: 'PUT', body });
            applyCurriculum(res.course);
            flashSaved(input);
        } catch (e) {
            toast(e.message, 'error');
        }
    }, 650);

    function flashSaved(input) {
        const hint = el('#autosave-hint');
        if (!hint) return;
        hint.textContent = '✓ Saved';
        hint.style.opacity = '1';
        clearTimeout(hint._timer);
        hint._timer = setTimeout(() => { hint.style.opacity = '0'; }, 1600);
    }

    /* ---------------------------------------------------------------- */
    /* Events                                                           */
    /* ---------------------------------------------------------------- */

    // ---- Course fields: autosave on blur / change ----
    root.addEventListener('change', (e) => {
        const input = e.target.closest('[data-course-field]');
        if (input) {
            if (input.dataset.courseField === 'thumbnail') {
                uploadThumbnail(input);
            } else {
                saveCourseField(input);
            }
        }
    });

    // Ctrl/Cmd+S saves the focused field immediately.
    root.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') {
            const input = e.target.closest('[data-course-field]');
            if (input) {
                e.preventDefault();
                saveCourseField(input);
            }
        }
    });

    async function uploadThumbnail(input) {
        if (!input.files?.length) return;
        const form = new FormData();
        form.append('thumbnail', input.files[0]);

        try {
            const res = await api(urls.updateCourse, { method: 'PUT', form });
            applyCurriculum(res.course);

            // The upload field shows the current image in a <picture>, so
            // the sources are refreshed rather than a single <img>.
            //
            // The server sends the formats the image was written in, so the
            // preview points at the same files the public page serves. The
            // path used to be rebuilt from the file name, which produced a
            // broken preview whenever the stored path was not what the code
            // expected.
            const field = input.closest('[data-upload-field]');
            const holder = field?.querySelector('.upload-field-preview');
            const course = res.course;

            if (holder && course?.thumbnail) {
                const picture = holder.querySelector('picture') || document.createElement('picture');
                picture.innerHTML = '';

                const variants = course.thumbnail_variants ?? [];
                const base = course.thumbnail_base;

                for (const [ext, type] of [['avif', 'image/avif'], ['webp', 'image/webp']]) {
                    if (!base || !variants.includes(ext)) continue;
                    const source = document.createElement('source');
                    source.type = type;
                    source.srcset = `${base}.${ext}`;
                    picture.appendChild(source);
                }

                const img = document.createElement('img');
                img.src = course.thumbnail;
                img.alt = 'Course thumbnail';
                img.className = 'upload-field-image';
                picture.appendChild(img);

                holder.replaceChildren(picture);
            }
            toast('Thumbnail updated.', 'ok');
        } catch (e) {
            toast(e.message, 'error');
        } finally {
            input.value = '';
        }
    }

    // ---- Curriculum actions (delegated) ----
    root.addEventListener('click', async (e) => {
        const button = e.target.closest('[data-action]');
        if (!button) return;

        const action = button.dataset.action;
        const row = button.closest('[data-module-id], [data-lesson-id]');
        const moduleEl = button.closest('[data-module-id]');
        const lessonEl = button.closest('[data-lesson-id]');

        e.preventDefault();

        // --- Save the whole course in one request ---
        //
        // Every field on the page autosaves on its own, but the admin wants
        // one explicit action that commits the course as a whole. This
        // collects all the course fields and sends them together, so a
        // course is never left half-saved.
        if (action === 'save-course') {
            const body = {};

            els('[data-course-field]', root).forEach((input) => {
                const field = input.dataset.courseField;
                if (!field) return;
                // A file input is uploaded by its own change handler.
                if (input.type === 'file') return;
                body[field] = input.type === 'checkbox' ? input.checked : input.value;
            });

            // The playlist link lives in its own box rather than in the
            // course fields, but it belongs to the course and must not be
            // lost when the course is saved. The bullets textarea is sent
            // as one-per-line text; the server splits it back into a list.
            const playlistInput = document.getElementById('playlist-input');
            if (playlistInput) {
                body.playlist_id = playlistInput.value.trim();
            }

            // Price and status are required by the server. If a field is
            // somehow missing from the page, fall back to the value the
            // course already has so the save does not fail on a technicality.
            if (body.price === '' || body.price === undefined) {
                body.price = curriculum.price ?? 0;
            }
            if (!body.status) {
                body.status = curriculum.status ?? 'draft';
            }
            // An empty position means "leave the order alone" — the server
            // only accepts a number there, so the empty string is dropped.
            if (body.position === '') {
                delete body.position;
            }

            await withBusy(button, async () => {
                try {
                    const res = await api(urls.updateCourse, { method: 'PUT', body });
                    applyCurriculum(res.course);
                    flashSaved(button);
                    toast(res.message || 'Course saved.', 'ok');
                } catch (err) {
                    toast(err.message, 'error');
                }
            });
            return;
        }

        // --- Module actions ---
        if (action === 'save-module') {
            const moduleId = moduleEl?.dataset.moduleId;
            const title = el('[data-module-title]', moduleEl)?.value ?? '';
            const dayRange = el('[data-module-days]', moduleEl)?.value ?? '';

            await withBusy(button, async () => {
                try {
                    const res = await api(forId(urls.updateModule, moduleId), {
                        method: 'PUT',
                        body: { title, day_range: dayRange },
                    });
                    const idx = curriculum.modules.findIndex((m) => m.id === Number(moduleId));
                    if (idx > -1) curriculum.modules[idx] = { ...curriculum.modules[idx], ...res.module };
                    renderCurriculum();
                    flashSaved(button);
                } catch (err) {
                    toast(err.message, 'error');
                }
            });
            return;
        }

        if (action === 'delete-module') {
            const moduleId = moduleEl?.dataset.moduleId;
            if (!confirm('Delete this module and all of its lessons?')) return;

            await withBusy(button, async () => {
                try {
                    const res = await api(forId(urls.destroyModule, moduleId), { method: 'DELETE' });
                    applyCurriculum(res.course);
                    toast('Module deleted.', 'ok');
                } catch (err) {
                    toast(err.message, 'error');
                }
            });
            return;
        }

        // --- Lesson actions ---
        if (action === 'save-lesson') {
            const lessonId = lessonEl?.dataset.lessonId;
            const title = el('[data-lesson-title]', lessonEl)?.value ?? '';
            const video = el('[data-lesson-video]', lessonEl)?.value ?? '';
            const duration = el('[data-lesson-duration]', lessonEl)?.value ?? '';
            const published = el('[data-lesson-published]', lessonEl)?.checked ?? false;

            await withBusy(button, async () => {
                try {
                    const res = await api(forId(urls.updateLesson, lessonId), {
                        method: 'PUT',
                        body: {
                            title,
                            youtube_video_id: video,
                            duration_seconds: duration === '' ? null : Number(duration),
                            published,
                        },
                    });
                    replaceLesson(res.lesson);
                    toast('Lesson saved.', 'ok');
                } catch (err) {
                    toast(err.message, 'error');
                }
            });
            return;
        }

        if (action === 'delete-lesson') {
            const lessonId = lessonEl?.dataset.lessonId;
            if (!confirm('Delete this lesson?')) return;

            await withBusy(button, async () => {
                try {
                    const res = await api(forId(urls.destroyLesson, lessonId), { method: 'DELETE' });
                    applyCurriculum(res.course);
                    toast('Lesson deleted.', 'ok');
                } catch (err) {
                    toast(err.message, 'error');
                }
            });
            return;
        }

        if (action === 'add-lesson') {
            const moduleId = moduleEl?.dataset.moduleId;
            const title = el('[data-new-lesson-title]', moduleEl)?.value ?? '';
            const input = el('[data-new-lesson-input]', moduleEl)?.value ?? '';

            if (!input.trim()) {
                toast('Paste a YouTube link or video ID first.', 'error');
                return;
            }

            await withBusy(button, async () => {
                try {
                    const res = await api(forId(urls.storeLesson, moduleId), {
                        method: 'POST',
                        body: { title, input },
                    });
                    applyCurriculum(res.course);
                    el('[data-new-lesson-title]', moduleEl).value = '';
                    el('[data-new-lesson-input]', moduleEl).value = '';
                    toast(res.message || 'Lesson added.', 'ok');
                } catch (err) {
                    toast(err.message, 'error');
                }
            });
            return;
        }

        // --- Playlist import ---
        if (action === 'sync-playlist') {
            const input = el('#playlist-input');
            const playlist = input?.value ?? '';

            await withBusy(button, async () => {
                const status = el('#playlist-status');
                if (status) {
                    status.textContent = 'Importing… this can take a moment for long playlists.';
                    status.className = 'mt-2 text-[11px] text-white/50';
                }

                try {
                    const res = await api(urls.syncYoutube, {
                        method: 'POST',
                        body: { playlist },
                    });
                    applyCurriculum(res.course);
                    if (status) {
                        status.textContent = res.message + ' — the lessons are ready. Use "Save course" to commit the course.';
                        status.className = 'mt-2 text-[11px] text-emerald-300';
                    }
                    toast(res.message || 'Playlist imported.', 'ok');
                    // Point the admin at the one button that commits the
                    // course, so the import is never left half-finished.
                    flashSaved(button);
                    const saveBtn = el('[data-action="save-course"]');
                    if (saveBtn) {
                        saveBtn.classList.add('ring-2', 'ring-[var(--color-gold)]', 'ring-offset-2', 'ring-offset-[#0d1117]');
                        setTimeout(() => {
                            saveBtn.classList.remove('ring-2', 'ring-[var(--color-gold)]', 'ring-offset-2', 'ring-offset-[#0d1117]');
                        }, 4000);
                    }
                } catch (err) {
                    if (status) {
                        status.textContent = err.message;
                        status.className = 'mt-2 text-[11px] text-red-300';
                    }
                    toast(err.message, 'error');
                }
            });
            return;
        }

        // --- Add module ---
        if (action === 'add-module') {
            const title = el('#new-module-title')?.value ?? '';
            const dayRange = el('#new-module-days')?.value ?? '';

            if (!title.trim()) {
                toast('Give the module a title first.', 'error');
                return;
            }

            await withBusy(button, async () => {
                try {
                    const res = await api(urls.storeModule, {
                        method: 'POST',
                        body: { title, day_range: dayRange },
                    });
                    applyCurriculum(res.course);
                    el('#new-module-title').value = '';
                    el('#new-module-days').value = '';
                    toast('Module added.', 'ok');
                } catch (err) {
                    toast(err.message, 'error');
                }
            });
            return;
        }
    });

    /** Swap a single lesson in the DOM without re-rendering everything. */
    function replaceLesson(lesson) {
        const module = curriculum.modules.find((m) => m.lessons.some((l) => l.id === lesson.id));
        if (!module) return;

        const idx = module.lessons.findIndex((l) => l.id === lesson.id);
        if (idx > -1) module.lessons[idx] = lesson;

        const node = document.querySelector(`[data-lesson-id="${lesson.id}"]`);
        if (node) {
            const temp = document.createElement('tbody');
            temp.innerHTML = lessonRow(lesson);
            node.replaceWith(temp.firstElementChild);
        }
        updateCounts();
    }

    // ---- Live duration formatting while typing ----
    root.addEventListener('input', (e) => {
        const input = e.target.closest('[data-lesson-duration]');
        if (!input) return;
        const label = input.parentElement.querySelector('[data-lesson-length]');
        if (label) label.textContent = fmtDuration(input.value);
    });

    renderCurriculum();
}

// Mount on a normal page load, and expose the function so the admin shell
// can re-initialise it after a client-side navigation.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCourseEditor);
} else {
    initCourseEditor();
}

window.initCourseEditor = initCourseEditor;
