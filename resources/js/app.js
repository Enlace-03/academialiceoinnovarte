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
