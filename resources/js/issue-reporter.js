/**
 * "Report a problem": takes a picture of what is on screen, lets the person
 * mark it up with a pen, and sends it with a description.
 * The screenshot library is loaded only when the button is pressed.
 */

const MAX_SIDE = 2400; // px; bigger pictures are scaled down before sending
const MAX_CANVAS = 15000; // browsers refuse canvases much taller than this
const BLANK_PIXEL = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

function stripAlpine(node) {
    if (!(node instanceof Element)) return;
    for (const { name } of [...node.attributes]) {
        if (/^(x-|:|@)/.test(name) || (name.includes(':') && !/^(xml|xmlns|xlink):/.test(name))) {
            node.removeAttribute(name);
        }
    }
}

export default function issueReporter(config) {
    return {
        open: false,
        busy: null, // 'capturing' | 'sending' | null
        base: null, // canvas holding the picture without marks
        strokes: [],
        current: null,
        captureFailed: false,
        description: '',
        email: '',
        error: '',

        get hasImage() {
            return this.base !== null;
        },

        async start() {
            if (this.busy) return;
            this.busy = 'capturing';
            this.error = '';
            this.captureFailed = false;
            this.strokes = [];
            this.base = null;

            try {
                this.base = await this.capturePage();
            } catch (e) {
                console.warn('Screenshot failed', e);
                this.captureFailed = true;
            }

            this.busy = null;
            this.open = true;
            this.$nextTick(() => {
                this.redraw();
                this.$refs.description?.focus();
            });
        },

        /** The part of the page that is on screen now. */
        async capturePage() {
            const { domToCanvas } = await import('modern-screenshot');
            const root = document.documentElement;
            const width = root.clientWidth;
            const top = window.scrollY;
            const height = Math.min(root.scrollHeight, top + window.innerHeight);
            const scale = Math.max(0.5, Math.min(window.devicePixelRatio || 1, 2, MAX_CANVAS / height));

            // Only download the images on screen; the rest is cut off anyway.
            const offscreen = new Set();
            for (const img of document.images) {
                const rect = img.getBoundingClientRect();
                if (rect.bottom < 0 || rect.top > window.innerHeight) {
                    [img.currentSrc, img.src].filter(Boolean).forEach((src) => offscreen.add(src));
                }
            }
            for (const img of document.images) {
                const rect = img.getBoundingClientRect();
                if (rect.bottom >= 0 && rect.top <= window.innerHeight) {
                    [img.currentSrc, img.src].forEach((src) => offscreen.delete(src));
                }
            }

            // <body>, not <html>: an <html> element inside the SVG the library draws renders blank.
            const full = await domToCanvas(document.body, {
                width,
                height,
                scale,
                backgroundColor: getComputedStyle(document.body).backgroundColor || '#ffffff',
                filter: (node) => !(node instanceof Element && (node.hasAttribute('data-issue-reporter') || node.hasAttribute('data-screenshot-ignore'))),
                // Alpine attributes (:class, @click, x-on:…) are not valid XML names and
                // make the whole picture blank, so the copy drops them.
                onCloneEachNode: stripAlpine,
                fetchFn: async (url) => (offscreen.has(url) ? BLANK_PIXEL : false),
                timeout: 8000,
            });

            // Keep only what was visible.
            const cropTop = Math.round(top * scale);
            const cropHeight = Math.min(full.height - cropTop, Math.round(window.innerHeight * scale));
            return this.fit(full, 0, cropTop, full.width, cropHeight);
        },

        /** Copy a region into a new canvas no larger than MAX_SIDE. */
        fit(source, sx, sy, sw, sh) {
            const ratio = Math.min(1, MAX_SIDE / Math.max(sw, sh));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(sw * ratio);
            canvas.height = Math.round(sh * ratio);
            canvas.getContext('2d').drawImage(source, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);
            return canvas;
        },

        async retake() {
            this.open = false;
            // Let the dialog disappear before taking the picture.
            await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            await this.start();
        },

        upload(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (!file || !file.type.startsWith('image/')) return;

            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                this.base = this.fit(img, 0, 0, img.naturalWidth, img.naturalHeight);
                this.strokes = [];
                this.captureFailed = false;
                URL.revokeObjectURL(url);
                this.$nextTick(() => this.redraw());
            };
            img.src = url;
        },

        removeImage() {
            this.base = null;
            this.strokes = [];
        },

        // ---- Pen ----

        penWidth() {
            return this.base ? Math.max(4, Math.round(this.base.width / 220)) : 4;
        },

        point(event) {
            const canvas = this.$refs.canvas;
            const rect = canvas.getBoundingClientRect();
            return [
                ((event.clientX - rect.left) / rect.width) * canvas.width,
                ((event.clientY - rect.top) / rect.height) * canvas.height,
            ];
        },

        penDown(event) {
            if (!this.base) return;
            event.preventDefault();
            this.$refs.canvas.setPointerCapture?.(event.pointerId);
            this.current = [this.point(event)];
            this.strokes.push(this.current);
            this.redraw();
        },

        penMove(event) {
            if (!this.current) return;
            this.current.push(this.point(event));
            this.redraw();
        },

        penUp() {
            this.current = null;
        },

        undo() {
            this.strokes.pop();
            this.redraw();
        },

        clearMarks() {
            this.strokes = [];
            this.redraw();
        },

        redraw() {
            const canvas = this.$refs.canvas;
            if (!canvas || !this.base) return;
            canvas.width = this.base.width;
            canvas.height = this.base.height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(this.base, 0, 0);
            ctx.strokeStyle = '#e11d48';
            ctx.lineWidth = this.penWidth();
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            for (const stroke of this.strokes) {
                ctx.beginPath();
                ctx.moveTo(stroke[0][0], stroke[0][1]);
                // A single tap still leaves a dot.
                stroke.forEach(([x, y], i) => (i === 0 ? ctx.lineTo(x + 0.1, y + 0.1) : ctx.lineTo(x, y)));
                ctx.stroke();
            }
        },

        // ---- Send ----

        close() {
            if (this.busy === 'sending') return;
            this.open = false;
        },

        async send() {
            if (this.busy || this.description.trim().length < 3) return;
            this.busy = 'sending';
            this.error = '';

            const form = new FormData();
            form.append('description', this.description.trim());
            form.append('page_url', window.location.href);
            form.append('viewport', `${window.innerWidth}x${window.innerHeight}`);
            if (config.guest && this.email.trim()) form.append('email', this.email.trim());

            if (this.base) {
                const blob = await new Promise((resolve) => this.$refs.canvas.toBlob(resolve, 'image/jpeg', 0.85));
                if (blob) form.append('screenshot', blob, 'screenshot.jpg');
            }

            try {
                const response = await fetch(config.url, {
                    method: 'POST',
                    headers: {
                        // The admin layout has no csrf meta tag, so the token comes with the config.
                        'X-CSRF-TOKEN': config.token ?? document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        Accept: 'application/json',
                    },
                    body: form,
                });
                const data = await response.json().catch(() => ({}));

                if (response.ok) {
                    this.open = false;
                    this.description = '';
                    this.email = '';
                    this.base = null;
                    this.strokes = [];
                    window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', message: data.message || config.texts.sent } }));
                } else if (response.status === 429) {
                    this.error = config.texts.tooMany;
                } else if (response.status === 422 && data.errors) {
                    this.error = Object.values(data.errors)[0]?.[0] ?? config.texts.failed;
                } else {
                    this.error = config.texts.failed;
                }
            } catch (e) {
                this.error = config.texts.failed;
            }

            this.busy = null;
        },
    };
}
