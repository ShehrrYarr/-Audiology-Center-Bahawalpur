import { openPicture, toJpeg } from './pictures';

// Faint repeated name across the whole picture, so cropping can't remove it.
const watermark = (text) => (ctx, width, height) => {
    const size = Math.max(9, Math.round(Math.max(width, height) / 38));
    ctx.save();
    ctx.font = `600 ${size}px "Plus Jakarta Sans Variable", system-ui, sans-serif`;
    ctx.textBaseline = 'middle';
    ctx.lineWidth = Math.max(1, size / 14);
    ctx.translate(width / 2, height / 2);
    ctx.rotate(-Math.PI / 7);

    const stepX = ctx.measureText(text).width + size * 3;
    const stepY = size * 6;
    const reach = Math.hypot(width, height) / 2;
    for (let row = 0, y = -reach; y <= reach; y += stepY, row++) {
        for (let x = -reach - (row % 2) * (stepX / 2); x <= reach; x += stepX) {
            ctx.strokeStyle = 'rgba(255,255,255,.16)'; // keeps it visible on dark areas
            ctx.strokeText(text, x, y);
            ctx.fillStyle = 'rgba(15,36,39,.17)';
            ctx.fillText(text, x, y);
        }
    }
    ctx.restore();
};

// Admin: pick one or more pictures, give each a title, then upload them one by one.
const certificateUploader = ({ url, mark, person, maxTitle }) => ({
    person,
    items: [], // { key, title, preview, image, thumb, error }
    preparing: 0,
    saving: false,
    errors: [],
    notice: '',
    dragging: false,

    get busy() { return this.saving || this.preparing > 0; },

    async add(files) {
        this.errors = [];
        this.notice = '';
        await document.fonts?.load('600 20px "Plus Jakarta Sans Variable"').catch(() => {});
        for (const file of [...files]) {
            this.preparing++;
            try {
                const bitmap = await openPicture(file);
                const decorate = watermark(mark);
                const image = await toJpeg(bitmap, { maxSide: 1800, maxBytes: 500_000, decorate, name: file.name });
                const thumb = await toJpeg(bitmap, { maxSide: 640, maxBytes: 100_000, decorate, name: file.name });
                bitmap.close();
                this.items.push({ key: crypto.randomUUID?.() ?? `${Date.now()}-${Math.random()}`, title: '', preview: URL.createObjectURL(image), image, thumb, error: '' });
            } catch (error) {
                this.errors.push(error.message);
            } finally {
                this.preparing--;
            }
        }
    },

    remove(key) {
        URL.revokeObjectURL(this.items.find((i) => i.key === key)?.preview);
        this.items = this.items.filter((i) => i.key !== key);
    },

    async save() {
        this.errors = [];
        this.notice = '';
        this.items.forEach((item) => { item.error = item.title.trim() ? '' : 'Write a title for this certificate.'; });
        if (! this.person) this.errors.push('Choose whose certificates these are.');
        if (this.errors.length || this.items.some((i) => i.error)) return;

        this.saving = true;
        let added = 0;
        for (const item of [...this.items]) {
            const form = new FormData();
            form.append('person', this.person);
            form.append('title', item.title.trim().slice(0, maxTitle));
            form.append('image', item.image, 'certificate.jpg');
            form.append('thumb', item.thumb, 'thumb.jpg');
            try {
                await window.axios.post(url, form);
                added++;
                this.remove(item.key);
            } catch (error) {
                const status = error.response?.status;
                const messages = Object.values(error.response?.data?.errors ?? {}).flat();
                this.items.find((i) => i.key === item.key).error = [401, 419].includes(status) ? 'You’ve been logged out. Log in again, then add it once more.'
                    : messages[0] ?? 'This one couldn’t be uploaded. Check your connection and try again.';
            }
        }
        this.saving = false;
        if (added) {
            this.notice = added === 1 ? 'Certificate added. It’s on the About us page now.' : `${added} certificates added. They’re on the About us page now.`;
            this.$wire.$refresh();
        }
    },
});

// Public About page: filter by person, and a full-size viewer.
const certificateWall = ({ items, limit }) => ({
    items, // [{ id, person, title, name, latin, src }]
    person: 'all',
    all: false,
    open: null, // index in `list`
    touch: null,

    get list() { return this.person === 'all' ? this.items : this.items.filter((i) => i.person === this.person); },
    get shown() { return new Set((this.all ? this.list : this.list.slice(0, limit)).map((i) => i.id)); },
    get current() { return this.open === null ? null : this.list[this.open]; },

    filter(person) { this.person = person; this.all = false; },
    view(id) { this.open = this.list.findIndex((i) => i.id === id); },
    close() { this.open = null; },
    go(step) { if (this.open !== null) this.open = (this.open + step + this.list.length) % this.list.length; },
    // In Urdu the next one is on the left
    side(step) { this.go(document.documentElement.dir === 'rtl' ? -step : step); },

    touchStart(event) {
        // Leave two-finger zooming, and moving around while zoomed in, to the browser
        this.touch = event.touches.length === 1 && (window.visualViewport?.scale ?? 1) < 1.05 ? { x: event.touches[0].clientX, y: event.touches[0].clientY } : null;
    },
    touchEnd(event) {
        if (! this.touch) return;
        const dx = event.changedTouches[0].clientX - this.touch.x;
        const dy = event.changedTouches[0].clientY - this.touch.y;
        this.touch = null;
        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) this.side(dx < 0 ? 1 : -1);
    },
});

document.addEventListener('alpine:init', () => {
    window.Alpine.data('certificateUploader', certificateUploader);
    window.Alpine.data('certificateWall', certificateWall);
});
