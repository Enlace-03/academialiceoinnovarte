// Visor de PDF. pdf.js pesa mucho: se descarga solo cuando hay un visor en la página.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('pdfViewer', (url, wasmUrl) => {
        // Fuera del estado de Alpine: el documento no debe volverse reactivo.
        let viewer = null;
        let removed = false;

        return {
            page: 1,
            total: 0,
            zoom: 100,
            loading: true,
            failed: false,

            async init() {
                try {
                    const { createViewer } = await import('./pdf-viewer.js');
                    if (removed) return;

                    viewer = createViewer({
                        url,
                        wasmUrl,
                        pages: this.$refs.pages,
                        thumbs: this.$refs.thumbs,
                        onReady: (total) => { this.total = total; this.loading = false; },
                        onPage: (page) => { this.page = page; },
                    });
                    await viewer.ready;
                } catch (error) {
                    console.warn('PDF', error);
                    this.failed = true;
                    this.loading = false;
                }
            },

            setZoom(value) {
                this.zoom = Math.min(200, Math.max(50, value));
                viewer?.setZoom(this.zoom);
            },

            destroy() {
                removed = true;
                viewer?.destroy();
            },
        };
    });
});

// navigator.clipboard solo existe en https; en http se copia con un campo temporal.
// El campo va junto al botón para que la ventana con foco atrapado no lo suelte.
window.copyText = async (text, anchor) => {
    if (navigator.clipboard && window.isSecureContext) {
        return navigator.clipboard.writeText(text);
    }

    const field = document.createElement('textarea');
    field.value = text;
    field.style.cssText = 'position:fixed;opacity:0';
    anchor.parentNode.appendChild(field);
    field.select();
    const copied = document.execCommand('copy');
    field.remove();

    if (! copied) {
        throw new Error('No se pudo copiar');
    }
};

// Recorte cuadrado de fotos: acercar y mover se hace en el navegador y solo se sube el recorte.
const photoCrop = () => ({
    image: null,
    zoom: 1,
    x: 0,
    y: 0,
    drag: null,
    busy: false,
    failed: false,
    unreadable: false,

    load(file) {
        if (! file || ! file.type.startsWith('image/')) return;

        const img = new Image();
        img.onload = () => {
            this.image = img;
            this.unreadable = false;
            this.zoom = 1;
            this.x = 0;
            this.y = 0;
            this.draw();
        };
        img.onerror = () => { this.unreadable = true; };
        img.src = URL.createObjectURL(file);
    },

    draw() {
        const c = this.$refs.canvas;
        const i = this.image;
        if (! i) return;

        const scale = Math.max(c.width / i.width, c.height / i.height) * this.zoom;
        const w = i.width * scale;
        const h = i.height * scale;
        this.x = Math.min(Math.max(this.x, (c.width - w) / 2), (w - c.width) / 2);
        this.y = Math.min(Math.max(this.y, (c.height - h) / 2), (h - c.height) / 2);

        const ctx = c.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, c.width, c.height);
        ctx.drawImage(i, (c.width - w) / 2 + this.x, (c.height - h) / 2 + this.y, w, h);
    },

    start(e) {
        this.drag = { x: e.clientX, y: e.clientY };
        e.target.setPointerCapture(e.pointerId);
    },

    move(e) {
        if (! this.drag) return;

        const ratio = this.$refs.canvas.width / this.$refs.canvas.clientWidth;
        this.x += (e.clientX - this.drag.x) * ratio;
        this.y += (e.clientY - this.drag.y) * ratio;
        this.drag = { x: e.clientX, y: e.clientY };
        this.draw();
    },

    // Sube el recorte a la propiedad 'photo' y después llama la acción indicada.
    upload(action) {
        this.busy = true;
        this.failed = false;
        const fail = () => { this.busy = false; this.failed = true; };

        this.$refs.canvas.toBlob((blob) => this.$wire.upload(
            'photo',
            new File([blob], 'foto.jpg', { type: 'image/jpeg' }),
            () => this.$wire[action]().finally(() => { this.busy = false; }),
            fail,
        ), 'image/jpeg', 0.9);
    },
});

document.addEventListener('alpine:init', () => {
    window.Alpine.data('photoCrop', photoCrop);
});
