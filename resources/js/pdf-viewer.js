// Visor de PDF con pdf.js. Solo se carga cuando hay un visor en la página (import desde app.js).
import * as pdfjs from 'pdfjs-dist/legacy/build/pdf.mjs';
import PdfWorker from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?worker';

let worker = null;
const MAX_WIDTH = 700;
const THUMB_WIDTH = 110;

export function createViewer({ url, wasmUrl, pages, thumbs, onReady, onPage }) {
    worker ??= new PdfWorker();
    pdfjs.GlobalWorkerOptions.workerPort = worker;

    const task = pdfjs.getDocument({ url, wasmUrl, isEvalSupported: false });
    let doc = null;
    let zoom = 100;
    let ratio = 1.414;
    let current = 1;
    let destroyed = false;
    const slots = [];
    const thumbSlots = [];
    const observers = [];

    const width = () => Math.max(200, Math.min(MAX_WIDTH, pages.clientWidth - 32)) * (zoom / 100);

    function box(slot, w, h) {
        slot.style.width = `${w}px`;
        slot.style.height = `${h}px`;
    }

    // Dibuja una página en su hueco; si el zoom cambia mientras tanto, se vuelve a pedir.
    async function draw(slot, number, targetWidth, withText) {
        if (slot.dataset.drawn === String(targetWidth) || slot.dataset.busy) return;
        slot.dataset.busy = '1';
        try {
            const page = await doc.getPage(number);
            const base = page.getViewport({ scale: 1 });
            const viewport = page.getViewport({ scale: targetWidth / base.width });
            const density = window.devicePixelRatio || 1;
            const canvas = document.createElement('canvas');
            canvas.width = Math.floor(viewport.width * density);
            canvas.height = Math.floor(viewport.height * density);
            canvas.className = 'block h-full w-full';
            await page.render({ canvas, viewport, transform: density === 1 ? null : [density, 0, 0, density, 0, 0] }).promise;
            if (destroyed || slot.dataset.wanted !== '1') return;

            box(slot, viewport.width, viewport.height);
            slot.replaceChildren(canvas);

            if (withText) {
                const text = document.createElement('div');
                text.className = 'textLayer';
                slot.style.setProperty('--total-scale-factor', viewport.scale);
                slot.append(text);
                await new pdfjs.TextLayer({ textContentSource: page.streamTextContent(), container: text, viewport }).render();
            }
            slot.dataset.drawn = String(targetWidth);
        } catch (error) {
            if (! destroyed) console.warn('PDF', error);
        } finally {
            delete slot.dataset.busy;
            if (! destroyed && slot.dataset.wanted === '1' && slot.dataset.drawn !== String(targetWidth)) {
                const next = withText ? width() : THUMB_WIDTH;
                if (next !== targetWidth) draw(slot, number, next, withText);
            }
        }
    }

    function release(slot) {
        slot.replaceChildren();
        delete slot.dataset.drawn;
    }

    // Solo se dibuja lo cercano a lo visible: un PDF de cientos de páginas no cabe en memoria.
    function watch(root, list, withText) {
        const observer = new IntersectionObserver((entries) => entries.forEach(({ target, isIntersecting }) => {
            target.dataset.wanted = isIntersecting ? '1' : '';
            if (isIntersecting) draw(target, Number(target.dataset.page), withText ? width() : THUMB_WIDTH, withText);
            else release(target);
        }), { root, rootMargin: '600px 0px' });
        list.forEach((slot) => observer.observe(slot));
        observers.push(observer);
    }

    function onScroll() {
        const middle = pages.scrollTop + pages.clientHeight / 2;
        let found = 1;
        for (const slot of slots) {
            if (slot.offsetTop > middle) break;
            found = Number(slot.dataset.page);
        }
        if (found !== current) {
            current = found;
            mark();
            onPage(current);
        }
    }

    function mark() {
        thumbSlots.forEach((slot, index) => {
            const active = index + 1 === current;
            slot.parentElement.setAttribute('aria-current', active ? 'page' : 'false');
        });
        thumbSlots[current - 1]?.parentElement.scrollIntoView({ block: 'nearest' });
    }

    function goTo(number) {
        const slot = slots[number - 1];
        if (slot) pages.scrollTo({ top: slot.offsetTop - 12 });
    }

    const ready = (async () => {
        doc = await task.promise;
        if (destroyed) return;
        const first = (await doc.getPage(1)).getViewport({ scale: 1 });
        ratio = first.height / first.width;

        for (let number = 1; number <= doc.numPages; number++) {
            const slot = document.createElement('div');
            slot.className = 'relative mx-auto mb-3 shrink-0 overflow-hidden rounded bg-white shadow-sm';
            slot.dataset.page = number;
            box(slot, width(), width() * ratio);
            pages.append(slot);
            slots.push(slot);

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'flex cursor-pointer flex-col items-center gap-1 text-xs font-extrabold [&[aria-current=page]>div]:border-innov-purple [&[aria-current=page]>div]:border-[3px]';
            button.setAttribute('aria-label', `Ir a la página ${number}`);
            button.addEventListener('click', () => goTo(number));
            const thumb = document.createElement('div');
            thumb.className = 'overflow-hidden rounded border border-innov-lilac bg-white';
            thumb.dataset.page = number;
            box(thumb, THUMB_WIDTH, THUMB_WIDTH * ratio);
            const label = document.createElement('span');
            label.textContent = number;
            button.append(thumb, label);
            thumbs.append(button);
            thumbSlots.push(thumb);
        }

        watch(pages, slots, true);
        watch(thumbs, thumbSlots, false);
        pages.addEventListener('scroll', onScroll, { passive: true });
        mark();
        onReady(doc.numPages);
    })();

    return {
        ready,
        setZoom(value) {
            const at = current;
            zoom = value;
            slots.forEach((slot) => {
                box(slot, width(), width() * ratio);
                if (slot.dataset.wanted === '1') draw(slot, Number(slot.dataset.page), width(), true);
            });
            goTo(at);
        },
        destroy() {
            destroyed = true;
            observers.forEach((observer) => observer.disconnect());
            pages.removeEventListener('scroll', onScroll);
            task.destroy();
        },
    };
}
