/**
 * Tripin Pexels Lazy-Loading Engine
 *
 * Memuat foto wisata dari endpoint /pexels/resolve secara lazy (IntersectionObserver)
 * dengan batching otomatis, efek shimmer loading, LQIP avg_color, dan transisi fade-in halus.
 */

const clientPhotoCache = new Map();
const pendingSlots = new Map();
let batchTimer = null;
let intersectionObserver = null;

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function getCacheSignature(slot) {
    return [
        slot.dataset.pexelsKey || '',
        slot.dataset.pexelsQuery || '',
        slot.dataset.pexelsCategory || '',
        slot.dataset.pexelsLocation || '',
        slot.dataset.pexelsOrientation || 'landscape',
    ].join('|');
}

function pickPhotoUrl(photo, preferredSize) {
    if (!photo) return '';
    if (preferredSize === 'medium') {
        return photo.medium_url || photo.url || photo.landscape_url || '';
    }
    if (preferredSize === 'landscape') {
        return photo.landscape_url || photo.large_url || photo.url || '';
    }
    return photo.large_url || photo.url || photo.landscape_url || photo.medium_url || '';
}

function showFallback(slot) {
    slot.dataset.pexelsState = 'fallback';
    const loader = slot.querySelector('[data-pexels-loader]');
    const img = slot.querySelector('[data-pexels-img]');
    const fallback = slot.querySelector('[data-pexels-fallback]');

    if (loader) {
        loader.classList.add('opacity-0', 'hidden');
    }
    if (img) {
        img.classList.add('hidden');
    }
    if (fallback) {
        fallback.classList.remove('hidden');
    }
}

function revealPhoto(slot, photo) {
    if (!photo) {
        showFallback(slot);
        return;
    }

    const preferredSize = slot.dataset.pexelsSize || 'large';
    const imageUrl = pickPhotoUrl(photo, preferredSize);
    if (!imageUrl) {
        showFallback(slot);
        return;
    }

    const img = slot.querySelector('[data-pexels-img]');
    const loader = slot.querySelector('[data-pexels-loader]');
    const fallback = slot.querySelector('[data-pexels-fallback]');
    const credit = slot.querySelector('[data-pexels-attribution]');

    if (!img) {
        showFallback(slot);
        return;
    }

    // Terapkan warna dominan foto sebagai latar belakang LQIP sebelum gambar selesai diunduh
    if (photo.avg_color) {
        slot.style.backgroundColor = photo.avg_color;
    }

    slot.dataset.pexelsState = 'loading-image';

    let settled = false;

    const onLoaded = () => {
        if (settled) return;
        settled = true;
        slot.dataset.pexelsState = 'loaded';
        img.classList.remove('hidden', 'opacity-0', 'scale-[1.03]');
        img.classList.add('opacity-100', 'scale-100');

        if (fallback) {
            fallback.classList.add('hidden');
        }

        if (loader) {
            loader.classList.add('opacity-0');
            setTimeout(() => loader.classList.add('hidden'), 450);
        }

        if (credit && photo.photographer) {
            credit.textContent = `Foto: ${photo.photographer} · Pexels`;
            credit.classList.remove('hidden');
        }
    };

    const onError = () => {
        if (settled) return;
        settled = true;
        showFallback(slot);
    };

    img.addEventListener('load', onLoaded, { once: true });
    img.addEventListener('error', onError, { once: true });

    img.alt = slot.dataset.pexelsAlt || photo.alt || 'Destinasi Wisata Indonesia';
    // Slot sudah lolos IntersectionObserver / prefetch, pastikan browser langsung mengunduh gambar
    img.loading = 'eager';
    img.classList.remove('hidden');
    img.src = imageUrl;

    if (img.complete && img.naturalWidth > 0) {
        onLoaded();
    }
}

function flushBatch() {
    batchTimer = null;
    if (pendingSlots.size === 0) return;

    const entries = Array.from(pendingSlots.entries());
    pendingSlots.clear();

    // Pecah per 16 item agar respons tetap cepat dan sesuai batas validasi backend (maks 24)
    for (let i = 0; i < entries.length; i += 16) {
        const chunk = entries.slice(i, i + 16);
        requestChunk(chunk);
    }
}

function normalizeOrientation(raw) {
    const value = String(raw || '').trim().toLowerCase();
    return ['landscape', 'portrait', 'square'].includes(value) ? value : 'landscape';
}

async function requestChunk(chunk) {
    const itemsPayload = [];
    const keyToSlots = new Map();

    chunk.forEach(([signature, slots]) => {
        if (clientPhotoCache.has(signature)) {
            const cached = clientPhotoCache.get(signature);
            slots.forEach((slot) => revealPhoto(slot, cached));
            return;
        }

        const primary = slots[0];
        const cleanQuery = (primary.dataset.pexelsQuery || '').trim().slice(0, 160);
        if (cleanQuery.length < 2) {
            slots.forEach((slot) => showFallback(slot));
            return;
        }

        const rawKey = (primary.dataset.pexelsKey || 'px').trim().slice(0, 130);
        const requestKey = `${rawKey || 'px'}-${itemsPayload.length}`;
        const cleanCategory = (primary.dataset.pexelsCategory || '').trim().slice(0, 40);
        const cleanLocation = (primary.dataset.pexelsLocation || '').trim().slice(0, 140);

        itemsPayload.push({
            key: requestKey,
            query: cleanQuery,
            category: cleanCategory || null,
            location: cleanLocation || null,
            orientation: normalizeOrientation(primary.dataset.pexelsOrientation),
        });

        keyToSlots.set(requestKey, { signature, slots });
    });

    if (itemsPayload.length === 0) {
        return;
    }

    try {
        const response = await fetch('/pexels/resolve', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ items: itemsPayload }),
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const payload = await response.json();
        const photos = payload && payload.photos ? payload.photos : {};

        keyToSlots.forEach(({ signature, slots }, requestKey) => {
            const photo = photos[requestKey] || null;
            if (payload && payload.configured && photo) {
                clientPhotoCache.set(signature, photo);
            }
            slots.forEach((slot) => revealPhoto(slot, photo));
        });
    } catch {
        keyToSlots.forEach(({ slots }) => {
            slots.forEach((slot) => showFallback(slot));
        });
    }
}

function enqueueSlot(slot) {
    if (!slot || (slot.dataset.pexelsState && slot.dataset.pexelsState !== 'idle')) {
        return;
    }

    const query = (slot.dataset.pexelsQuery || '').trim();
    if (query.length < 2) {
        showFallback(slot);
        return;
    }

    const signature = getCacheSignature(slot);
    if (clientPhotoCache.has(signature)) {
        revealPhoto(slot, clientPhotoCache.get(signature));
        return;
    }

    slot.dataset.pexelsState = 'queued';

    if (!pendingSlots.has(signature)) {
        pendingSlots.set(signature, []);
    }
    pendingSlots.get(signature).push(slot);

    if (!batchTimer) {
        batchTimer = setTimeout(flushBatch, 65);
    }
}

function ensureObserver() {
    if (intersectionObserver || typeof IntersectionObserver === 'undefined') {
        return intersectionObserver;
    }

    intersectionObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const slot = entry.target;
                intersectionObserver.unobserve(slot);
                enqueueSlot(slot);
            });
        },
        {
            rootMargin: '280px 280px',
            threshold: 0.01,
        }
    );

    return intersectionObserver;
}

function initStaticMediaFrames(root = document) {
    root.querySelectorAll('[data-static-media-frame]').forEach((frame) => {
        const img = frame.querySelector('[data-static-img]');
        const loader = frame.querySelector('[data-media-loader]');
        const fallback = frame.querySelector('[data-pexels-fallback]');
        if (!img) return;
        if (img.complete && img.naturalWidth > 0) {
            img.classList.remove('opacity-0');
            loader?.classList.add('opacity-0', 'hidden');
        } else if (img.complete && img.naturalWidth === 0) {
            img.classList.add('hidden');
            loader?.classList.add('opacity-0', 'hidden');
            fallback?.classList.remove('hidden');
        }
    });
}

export function enqueuePexelsSlots(root) {
    if (!root) return;
    const targets = root.matches && root.matches('[data-pexels-slot]')
        ? [root]
        : Array.from(root.querySelectorAll ? root.querySelectorAll('[data-pexels-slot]') : []);

    targets.forEach((slot) => {
        slot.dataset.pexelsObserved = '1';
        if (intersectionObserver) {
            intersectionObserver.unobserve(slot);
        }
        enqueueSlot(slot);
    });
}

export function observePexelsSlots(root = document) {
    initStaticMediaFrames(root);

    const slots = root.querySelectorAll('[data-pexels-slot]');
    if (!slots.length) return;

    const observer = ensureObserver();

    slots.forEach((slot) => {
        if (slot.dataset.pexelsObserved === '1') return;
        slot.dataset.pexelsObserved = '1';
        slot.dataset.pexelsState = 'idle';

        if (slot.dataset.pexelsEager === '1' || !observer) {
            enqueueSlot(slot);
            return;
        }

        observer.observe(slot);
    });
}

/**
 * Buat elemen slot Pexels untuk kartu yang dirender dinamis via JavaScript
 * (mis. hasil Pencarian Cerdas & Rekomendasi Personal Trippin Assistant).
 */
export function createPexelsSlotElement({
    src = null,
    query = '',
    category = '',
    location = '',
    alt = 'Destinasi Wisata Indonesia',
    seed = '',
    heightClass = 'h-32',
    showCredit = true,
    pexelsEnabled = true,
}) {
    const emojiMap = {
        pantai: '🏖️',
        gunung: '⛰️',
        budaya: '🏛️',
        kuliner: '🍲',
    };
    const emoji = emojiMap[(category || '').toLowerCase()] || '🌴';

    const wrapper = document.createElement('div');
    wrapper.className = `pexels-media-frame relative ${heightClass} w-full overflow-hidden rounded-xl bg-slate-200/80 dark:bg-slate-800`;

    if (src) {
        wrapper.setAttribute('data-static-media-frame', '');
        const loader = document.createElement('div');
        loader.setAttribute('data-media-loader', '');
        loader.className = 'pexels-loading-layer absolute inset-0 z-10 flex items-center justify-center pointer-events-none transition-opacity duration-300';
        const spinner = document.createElement('span');
        spinner.className = 'pexels-loader-spinner size-5';
        loader.appendChild(spinner);

        const img = document.createElement('img');
        img.src = src;
        img.alt = alt;
        img.loading = 'lazy';
        img.decoding = 'async';
        img.setAttribute('data-static-img', '');
        img.className = 'w-full h-full object-cover opacity-0 transition-all duration-500 ease-out group-hover:scale-105';
        img.addEventListener('load', () => {
            img.classList.remove('opacity-0');
            loader.classList.add('opacity-0', 'hidden');
        });
        img.addEventListener('error', () => {
            img.classList.add('hidden');
            loader.classList.add('hidden');
            fallback.classList.remove('hidden');
        });

        const fallback = document.createElement('div');
        fallback.setAttribute('data-pexels-fallback', '');
        fallback.className = 'hidden absolute inset-0 bg-gradient-to-br from-emerald-500/20 via-teal-600/20 to-sky-600/25 flex items-center justify-center';
        const fallbackIcon = document.createElement('span');
        fallbackIcon.className = 'text-3xl';
        fallbackIcon.textContent = emoji;
        fallback.appendChild(fallbackIcon);

        wrapper.appendChild(loader);
        wrapper.appendChild(img);
        wrapper.appendChild(fallback);
        return wrapper;
    }

    if (!pexelsEnabled || !query || query.trim().length < 2) {
        const fallback = document.createElement('div');
        fallback.className = 'w-full h-full bg-gradient-to-br from-emerald-500/20 via-teal-600/20 to-sky-600/25 flex items-center justify-center';
        const fallbackIcon = document.createElement('span');
        fallbackIcon.className = 'text-3xl';
        fallbackIcon.textContent = emoji;
        fallback.appendChild(fallbackIcon);
        wrapper.appendChild(fallback);
        return wrapper;
    }

    wrapper.setAttribute('data-pexels-slot', '');
    wrapper.dataset.pexelsKey = seed || `dyn-${query.toLowerCase().replace(/[^a-z0-9]+/g, '-').slice(0, 40)}`;
    wrapper.dataset.pexelsQuery = query;
    if (category) wrapper.dataset.pexelsCategory = category;
    if (location) wrapper.dataset.pexelsLocation = location;
    wrapper.dataset.pexelsOrientation = 'landscape';
    wrapper.dataset.pexelsSize = 'medium';
    wrapper.dataset.pexelsAlt = alt;
    if (showCredit) wrapper.dataset.pexelsCredit = '1';

    const loader = document.createElement('div');
    loader.setAttribute('data-pexels-loader', '');
    loader.className = 'pexels-loading-layer absolute inset-0 z-10 flex flex-col items-center justify-center gap-1.5 pointer-events-none transition-opacity duration-500';
    const spinner = document.createElement('span');
    spinner.className = 'pexels-loader-spinner size-5';
    const pill = document.createElement('span');
    pill.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold text-slate-600 dark:text-slate-200 bg-white/80 dark:bg-slate-900/75';
    pill.textContent = 'Memuat foto...';
    loader.appendChild(spinner);
    loader.appendChild(pill);

    const img = document.createElement('img');
    img.setAttribute('data-pexels-img', '');
    img.alt = alt;
    img.loading = 'lazy';
    img.decoding = 'async';
    img.className = 'hidden w-full h-full object-cover opacity-0 scale-[1.03] transition-all duration-700 ease-out group-hover:scale-105';

    const fallback = document.createElement('div');
    fallback.setAttribute('data-pexels-fallback', '');
    fallback.className = 'hidden absolute inset-0 bg-gradient-to-br from-emerald-500/20 via-teal-600/20 to-sky-600/25 flex items-center justify-center';
    const fallbackIcon = document.createElement('span');
    fallbackIcon.className = 'text-3xl';
    fallbackIcon.textContent = emoji;
    fallback.appendChild(fallbackIcon);

    wrapper.appendChild(loader);
    wrapper.appendChild(img);
    wrapper.appendChild(fallback);

    if (showCredit) {
        const credit = document.createElement('span');
        credit.setAttribute('data-pexels-attribution', '');
        credit.className = 'hidden absolute bottom-2 left-2 z-10 max-w-[75%] truncate px-2 py-0.5 rounded-full text-[10px] font-semibold text-white/95 bg-slate-950/55 backdrop-blur-xs pointer-events-none';
        wrapper.appendChild(credit);
    }

    return wrapper;
}

/**
 * Muat galeri multi-foto Pexels secara lazy untuk halaman detail destinasi
 * ketika destinasi belum memiliki foto unggahan lokal.
 */
export async function initDestinationPexelsGallery(root = document) {
    const galleryEl = root.querySelector('[data-pexels-gallery]');
    if (!galleryEl) return;

    const endpoint = galleryEl.dataset.pexelsGalleryUrl;
    const destName = galleryEl.dataset.destinationName || 'Destinasi Wisata';
    const loader = galleryEl.querySelector('[data-pexels-gallery-loader]');
    const mainImg = galleryEl.querySelector('#galleryMain');
    const fallback = galleryEl.querySelector('[data-pexels-gallery-fallback]');
    const thumbsWrap = galleryEl.querySelector('[data-pexels-gallery-thumbs]');
    const counter = galleryEl.querySelector('#galleryCounter');
    const credit = galleryEl.querySelector('#galleryCredit');

    if (!endpoint || !mainImg) return;

    const showGalleryFallback = () => {
        loader?.classList.add('opacity-0', 'hidden');
        mainImg.classList.add('hidden');
        fallback?.classList.remove('hidden');
    };

    try {
        const response = await fetch(endpoint, {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);

        const payload = await response.json();
        const photos = Array.isArray(payload?.photos) ? payload.photos : [];

        if (!payload?.configured || photos.length === 0) {
            showGalleryFallback();
            return;
        }

        const firstPhoto = photos[0];
        const firstSrc = firstPhoto.large_url || firstPhoto.url;
        if (firstPhoto.avg_color) {
            mainImg.parentElement.style.backgroundColor = firstPhoto.avg_color;
        }

        let firstSettled = false;
        const onFirstLoad = () => {
            if (firstSettled) return;
            firstSettled = true;
            mainImg.classList.remove('hidden', 'opacity-0', 'scale-[1.03]');
            mainImg.classList.add('opacity-100', 'scale-100');
            fallback?.classList.add('hidden');
            if (loader) {
                loader.classList.add('opacity-0');
                setTimeout(() => loader.classList.add('hidden'), 450);
            }
        };

        mainImg.addEventListener('load', onFirstLoad, { once: true });
        mainImg.addEventListener(
            'error',
            () => {
                if (firstSettled) return;
                firstSettled = true;
                showGalleryFallback();
            },
            { once: true }
        );

        mainImg.alt = firstPhoto.alt || destName;
        mainImg.classList.remove('hidden');
        mainImg.src = firstSrc;
        if (mainImg.complete && mainImg.naturalWidth > 0) {
            onFirstLoad();
        }

        if (credit && firstPhoto.photographer) {
            credit.textContent = `Foto: ${firstPhoto.photographer} · Pexels`;
            credit.classList.remove('hidden');
        }

        if (photos.length > 1 && thumbsWrap) {
            thumbsWrap.innerHTML = '';
            photos.forEach((photo, index) => {
                const thumbSrc = photo.medium_url || photo.url;
                const fullSrc = photo.large_url || photo.url;
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-gallery-thumb', '');
                btn.setAttribute('data-src', fullSrc);
                btn.setAttribute('data-index', String(index + 1));
                btn.setAttribute('data-photographer', photo.photographer || 'Pexels');
                if (photo.avg_color) {
                    btn.setAttribute('data-avg-color', photo.avg_color);
                }
                btn.setAttribute('aria-pressed', index === 0 ? 'true' : 'false');
                btn.className = `shrink-0 size-14 sm:size-16 rounded-xl overflow-hidden border-2 cursor-pointer transition ${
                    index === 0
                        ? 'border-emerald-500 ring-2 ring-emerald-500/25'
                        : 'border-transparent opacity-80 hover:opacity-100'
                } hover:border-emerald-400`;

                btn.addEventListener('click', () => {
                    if (typeof window.setGalleryImage === 'function') {
                        window.setGalleryImage(btn);
                    }
                    if (credit && photo.photographer) {
                        credit.textContent = `Foto: ${photo.photographer} · Pexels`;
                        credit.classList.remove('hidden');
                    }
                });

                const thumbImg = document.createElement('img');
                thumbImg.src = thumbSrc;
                thumbImg.alt = `Foto ${index + 1} ${destName}`;
                thumbImg.loading = 'lazy';
                thumbImg.decoding = 'async';
                thumbImg.className = 'w-full h-full object-cover';

                btn.appendChild(thumbImg);
                thumbsWrap.appendChild(btn);
            });

            thumbsWrap.classList.remove('hidden');
            if (counter) {
                counter.textContent = `1 / ${photos.length}`;
                counter.parentElement?.classList.remove('hidden');
            }
        }
    } catch {
        showGalleryFallback();
    }
}

export const TripinPexels = {
    observe: observePexelsSlots,
    enqueue: enqueuePexelsSlots,
    createSlot: createPexelsSlotElement,
    initDestinationGallery: initDestinationPexelsGallery,
};
