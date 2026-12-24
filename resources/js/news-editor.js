import { Editor, Node, mergeAttributes } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { TextStyle, Color } from '@tiptap/extension-text-style';
import Highlight from '@tiptap/extension-highlight';
import { TableKit } from '@tiptap/extension-table';
import { Placeholder } from '@tiptap/extensions';

const LANGS = ['en', 'ur'];
const MAX_PICTURES = 3;
const MAX_BYTES = 250 * 1000;
const MAX_SIDE = 1600;

/* ── Pieces the editor knows besides normal text ─────────────────────────── */

// Only pictures uploaded through the editor are accepted, so pasted web images are dropped.
const Picture = Node.create({
    name: 'picture',
    group: 'block',
    atom: true,
    draggable: true,
    addAttributes() {
        return {
            id: { parseHTML: (el) => Number(el.querySelector('img')?.dataset.id), renderHTML: () => ({}) },
            src: { parseHTML: (el) => el.querySelector('img')?.getAttribute('src'), renderHTML: () => ({}) },
            caption: { default: '', parseHTML: (el) => el.querySelector('figcaption')?.textContent ?? '', renderHTML: () => ({}) },
        };
    },
    parseHTML: () => [{ tag: 'figure[data-picture]' }],
    renderHTML({ node }) {
        const { id, src, caption } = node.attrs;
        const img = ['img', { src, alt: caption, 'data-id': id }];
        return caption ? ['figure', { 'data-picture': '' }, img, ['figcaption', caption]] : ['figure', { 'data-picture': '' }, img];
    },
});

const Video = Node.create({
    name: 'video',
    group: 'block',
    atom: true,
    draggable: true,
    addAttributes() {
        return { id: { parseHTML: (el) => el.dataset.video, renderHTML: () => ({}) } };
    },
    parseHTML: () => [{ tag: 'div[data-video]' }],
    renderHTML({ node, HTMLAttributes }) {
        return ['div', mergeAttributes(HTMLAttributes, { 'data-video': node.attrs.id, class: 'video video-thumb' }),
            ['img', { src: `https://i.ytimg.com/vi/${node.attrs.id}/hqdefault.jpg`, alt: 'YouTube video' }]];
    },
});

export function youtubeId(text) {
    return text.trim().match(/^(?:https?:\/\/)?(?:www\.|m\.)?(?:youtu\.be\/|youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|shorts\/|embed\/|live\/))([\w-]{11})(?:[?&#/].*)?$/i)?.[1] ?? null;
}

function normaliseLink(url) {
    url = url.trim();
    if (! url) return '';
    if (/^(https?:\/\/|mailto:|tel:)/i.test(url)) return url;
    if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(url)) return `mailto:${url}`;
    if (/^\+?[\d\s-]{7,}$/.test(url)) return `tel:${url.replace(/[\s-]/g, '')}`;
    return /^[a-z][a-z\d+.-]*:(?!\d)/i.test(url) ? '' : `https://${url}`;
}

/* ── Pictures ────────────────────────────────────────────────────────────── */

// Always redrawn as a JPEG: gets it under the limit, and drops hidden data such as where the photo was taken.
async function shrink(file) {
    let bitmap;
    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        throw new Error(`“${file.name}” can’t be opened as a picture. Use a JPG, PNG or WebP file.`);
    }

    let scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
    for (let step = 0; step < 12; step++, scale *= 0.8) {
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(bitmap.width * scale));
        canvas.height = Math.max(1, Math.round(bitmap.height * scale));
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

        for (const quality of [0.86, 0.76, 0.66]) {
            const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', quality));
            if (blob && blob.size <= MAX_BYTES) return blob;
        }
    }
    throw new Error(`“${file.name}” couldn’t be made smaller than 250 KB.`);
}

function pictureIds(doc, ids = new Set()) {
    if (doc?.type === 'picture') ids.add(doc.attrs.id);
    doc?.content?.forEach((child) => pictureIds(child, ids));
    return ids;
}

/* ── The page component ──────────────────────────────────────────────────── */

const newsEditor = ({ userId, uploadUrl }) => {
    // Kept out of Alpine's reactive data: proxying an editor breaks it
    const editors = {};
    let timer = null;
    let changed = false;

    return {
        ready: false,
        lang: 'en',
        title: { en: '', ur: '' },
        pictures: [],
        used: [],
        post: { id: null, status: 'new', revision: null, viewUrl: null },
        active: {},
        panel: null,
        field: '',
        caption: null,
        busy: '',
        uploading: 0,
        errors: [],
        notice: '',
        draftState: '',
        draftTime: '',
        restored: false,
        older: null,

        async init() {
            const server = await this.$wire.load();
            this.post = server.post;

            let start = server;
            const draft = this.readDraft();
            if (draft && draft.revision === server.post.revision) {
                start = draft;
                this.restored = true;
                this.draftTime = this.clock(draft.savedAt);
                this.draftState = 'saved';
                changed = true;
            } else if (draft) {
                this.writeRaw(this.key + ':older', draft);
                this.forget();
            }
            const older = this.readDraft(this.key + ':older');
            if (older) this.older = { ...older, when: this.clock(older.savedAt) };

            this.title = { en: start.title.en ?? '', ur: start.title.ur ?? '' };
            this.pictures = start.pictures;
            this.lang = start.lang ?? 'en';
            LANGS.forEach((lang) => this.mount(lang, start.body[lang]));
            this.countPictures();
            this.ready = true;

            this.$watch('title', () => this.touch());
            this.flush = () => this.writeDraft();
            this.onHide = () => document.visibilityState === 'hidden' && this.flush();
            window.addEventListener('pagehide', this.flush);
            document.addEventListener('visibilitychange', this.onHide);
        },

        destroy() {
            this.flush?.();
            window.removeEventListener('pagehide', this.flush);
            document.removeEventListener('visibilitychange', this.onHide);
            Object.values(editors).forEach((editor) => editor.destroy());
        },

        mount(lang, content) {
            const el = this.$refs[lang];
            el.replaceChildren();
            editors[lang] = new Editor({
                element: el,
                content: content ?? '',
                extensions: [
                    StarterKit.configure({
                        heading: { levels: [2, 3] }, code: false, codeBlock: false,
                        link: { openOnClick: false, defaultProtocol: 'https' },
                    }),
                    TextStyle, Color, Highlight.configure({ multicolor: true }),
                    TableKit.configure({ table: { resizable: false } }),
                    Placeholder.configure({ placeholder: lang === 'ur' ? 'یہاں اردو میں لکھیں…' : 'Write your news here…' }),
                    Picture, Video,
                ],
                editorProps: {
                    attributes: { class: 'prose-news', lang, dir: lang === 'ur' ? 'rtl' : 'ltr', role: 'textbox', 'aria-multiline': 'true', 'aria-label': lang === 'ur' ? 'News text in Urdu' : 'News text in English' },
                    // Text from Word or websites keeps its structure but not its fonts and colours
                    transformPastedHTML: (html) => html.includes('data-pm-slice') ? html : html.replace(/\s(style|color|bgcolor)=("[^"]*"|'[^']*')/gi, ''),
                    handlePaste: (view, event) => {
                        if (this.takeFiles(event.clipboardData?.files)) return true;
                        const video = youtubeId(event.clipboardData?.getData('text/plain') ?? '');
                        if (! video || ! view.state.selection.empty) return false;
                        this.insertVideo(video);
                        return true;
                    },
                    handleDrop: (view, event, slice, moved) => ! moved && this.takeFiles(event.dataTransfer?.files),
                },
                onUpdate: () => { this.countPictures(); this.touch(); },
                onTransaction: () => this.lang === lang && this.refresh(),
            });
        },

        grow(el) {
            this.$nextTick(() => {
                el.style.height = 'auto';
                if (el.scrollHeight) el.style.height = `${el.scrollHeight}px`;
            });
        },

        editor() { return editors[this.lang]; },

        /* Toolbar */
        refresh() {
            const e = this.editor();
            if (! e) return;
            this.active = {
                h2: e.isActive('heading', { level: 2 }), h3: e.isActive('heading', { level: 3 }),
                ...Object.fromEntries(['bold', 'italic', 'underline', 'strike', 'link', 'bulletList', 'orderedList', 'blockquote', 'table'].map((n) => [n, e.isActive(n)])),
                color: e.getAttributes('textStyle').color ?? null,
                highlight: e.getAttributes('highlight').color ?? null,
                undo: e.can().undo(), redo: e.can().redo(),
            };
            this.caption = e.isActive('picture') ? (e.getAttributes('picture').caption ?? '') : null;
        },

        run(command, ...args) {
            this.editor().chain().focus()[command](...args).run();
        },

        toggle(panel) {
            this.panel = this.panel === panel ? null : panel;
            this.field = panel === 'link' ? (this.editor().getAttributes('link').href ?? '') : '';
            if (['link', 'video'].includes(this.panel)) this.$nextTick(() => this.$refs[`${panel}Field`]?.focus());
        },

        setColor(color) {
            const chain = this.editor().chain().focus();
            (color ? chain.setColor(color) : chain.unsetColor()).run();
            this.panel = null;
        },

        setHighlight(color) {
            const chain = this.editor().chain().focus();
            (color ? chain.setHighlight({ color }) : chain.unsetHighlight()).run();
            this.panel = null;
        },

        applyLink() {
            const href = normaliseLink(this.field);
            if (this.field.trim() && ! href) return this.say('That link doesn’t look right.');
            const e = this.editor();
            const chain = e.chain().focus().extendMarkRange('link');
            if (! href) chain.unsetLink().run();
            else if (e.state.selection.empty && ! e.isActive('link')) {
                e.chain().focus().insertContent([{ type: 'text', text: this.field.trim(), marks: [{ type: 'link', attrs: { href } }] }, { type: 'text', text: ' ' }]).run();
            } else chain.setLink({ href }).run();
            this.panel = null;
        },

        applyVideo() {
            const id = youtubeId(this.field);
            if (! id) return this.say('Paste a YouTube link, for example https://youtu.be/…');
            this.insertVideo(id);
            this.panel = null;
        },

        insertVideo(id) { this.insertBlock({ type: 'video', attrs: { id } }); },

        // Added after the current block, with somewhere to keep typing
        insertBlock(node) {
            this.editor().chain().focus().insertContent([node, { type: 'paragraph' }]).run();
        },

        setCaption(text) {
            this.editor().commands.updateAttributes('picture', { caption: text.slice(0, 200) });
        },

        switchTo(lang) {
            this.lang = lang;
            this.panel = null;
            this.refresh();
            this.touch(changed);
        },

        /* Pictures */
        countPictures() {
            this.used = [...LANGS.reduce((ids, lang) => pictureIds(editors[lang]?.getJSON(), ids), new Set())];
        },

        takeFiles(files) {
            const images = [...(files ?? [])].filter((f) => f.type.startsWith('image/'));
            if (! images.length) return false;
            this.addPictures(images);
            return true;
        },

        async addPictures(files) {
            for (const file of [...files]) {
                if (this.pictures.length + this.uploading >= MAX_PICTURES) {
                    // A picture no longer in the text makes room for the new one
                    const spare = this.pictures.find((p) => ! this.used.includes(p.id));
                    if (! spare) { this.say(`A post can have up to ${MAX_PICTURES} pictures. Remove one to add another.`); break; }
                    this.pictures = this.pictures.filter((p) => p.id !== spare.id);
                }
                this.uploading++;
                try {
                    const form = new FormData();
                    form.append('image', await shrink(file), 'picture.jpg');
                    const { data } = await window.axios.post(uploadUrl, form);
                    this.pictures.push(data);
                    this.insertPicture(data);
                } catch (error) {
                    const status = error.response?.status;
                    this.say([401, 419].includes(status) ? 'You’ve been logged out. Your text is safe in this browser: log in again and come back to this page.'
                        : error.response?.data?.errors?.image?.[0] ?? (error.response || error.request ? 'The picture couldn’t be uploaded. Check your connection and try again.' : error.message));
                } finally {
                    this.uploading--;
                }
            }
        },

        insertPicture({ id, src }) { this.insertBlock({ type: 'picture', attrs: { id, src, caption: '' } }); },

        removePicture(id) {
            LANGS.forEach((lang) => {
                const spots = [];
                editors[lang].state.doc.descendants((node, pos) => { if (node.type.name === 'picture' && node.attrs.id === id) spots.push(pos); });
                const tr = editors[lang].state.tr;
                spots.reverse().forEach((pos) => tr.delete(pos, pos + 1));
                if (spots.length) editors[lang].view.dispatch(tr);
            });
            this.pictures = this.pictures.filter((p) => p.id !== id);
            this.countPictures();
            this.touch();
        },

        /* Draft kept in this browser */
        get key() { return `news-draft:${userId}:${this.post.id ?? 'new'}`; },

        clock(iso) {
            const d = new Date(iso);
            const time = d.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
            return d.toDateString() === new Date().toDateString() ? time : `${d.toLocaleDateString([], { day: 'numeric', month: 'short' })}, ${time}`;
        },

        snapshot() {
            return {
                title: { ...this.title },
                body: Object.fromEntries(LANGS.map((lang) => [lang, editors[lang].isEmpty ? null : editors[lang].getJSON()])),
            };
        },

        touch(isChange = true) {
            if (! this.ready || ! isChange) return;
            changed = true;
            this.draftState = 'typing';
            clearTimeout(timer);
            timer = setTimeout(() => this.writeDraft(), 500);
        },

        writeDraft() {
            clearTimeout(timer);
            if (! changed || ! this.ready) return;
            const content = this.snapshot();
            const empty = ! this.post.id && ! content.title.en.trim() && ! content.title.ur.trim() && ! content.body.en && ! content.body.ur;
            if (empty) { this.forget(); this.draftState = ''; return; }

            const savedAt = new Date().toISOString();
            const ok = this.writeRaw(this.key, { ...content, lang: this.lang, pictures: [...this.pictures], revision: this.post.revision, savedAt });
            this.draftState = ok ? 'saved' : 'failed';
            this.draftTime = this.clock(savedAt);
        },

        writeRaw(key, value) {
            try { localStorage.setItem(key, JSON.stringify(value)); return true; } catch { return false; }
        },

        readDraft(key = this.key) {
            try {
                const draft = JSON.parse(localStorage.getItem(key));
                return draft?.title && draft?.body ? { ...draft, pictures: draft.pictures ?? [] } : null;
            } catch { return null; }
        },

        forget() { try { localStorage.removeItem(this.key); } catch { /* storage is blocked */ } },

        async discard() {
            if (! confirm(this.post.id ? 'Discard your unsaved changes and go back to the saved post?' : 'Discard this unfinished post and start again?')) return;
            this.stopSaving();
            location.reload();
        },

        useOlder() {
            const { title, body, pictures } = this.older;
            this.title = { en: title.en ?? '', ur: title.ur ?? '' };
            this.pictures = pictures;
            LANGS.forEach((lang) => editors[lang].commands.setContent(body[lang] ?? '', { emitUpdate: true }));
            this.dropOlder();
        },

        dropOlder() {
            try { localStorage.removeItem(this.key + ':older'); } catch { /* storage is blocked */ }
            this.older = null;
        },

        stopSaving() {
            clearTimeout(timer);
            changed = false;
            this.forget();
        },

        /* Saving to the website */
        async save(action) {
            if (this.busy) return;
            if (this.uploading) return this.say('Wait for the picture to finish uploading.');
            this.writeDraft();
            this.busy = action;
            this.errors = [];
            LANGS.forEach((lang) => editors[lang].setEditable(false, false));
            try {
                const result = await this.$wire.save(JSON.stringify({ ...this.snapshot(), revision: this.post.revision }), action);
                if (! result) return;
                if (result.errors) {
                    this.errors = result.errors;
                    this.$nextTick(() => this.$refs.errors.scrollIntoView({ block: 'center', behavior: 'smooth' }));
                    return;
                }
                this.stopSaving();
                if (result.redirect) { location.href = result.redirect; return; }
                this.post = result.post;
                this.pictures = this.pictures.filter((p) => this.used.includes(p.id));
                this.restored = false;
                this.draftState = '';
                this.say(result.message);
            } catch {
                this.errors = ['The post couldn’t be saved. Check your connection and try again. Your text is safe in this browser.'];
            } finally {
                this.busy = '';
                LANGS.forEach((lang) => editors[lang].setEditable(true, false));
            }
        },

        say(message) {
            this.notice = message;
            clearTimeout(this.noticeTimer);
            this.noticeTimer = setTimeout(() => { this.notice = ''; }, 6000);
        },
    };
};

const register = () => window.Alpine.data('newsEditor', newsEditor);
window.Alpine ? register() : document.addEventListener('alpine:init', register);
