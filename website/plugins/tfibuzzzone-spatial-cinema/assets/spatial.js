(() => {
    'use strict';

    const root = document.getElementById('tfbzdh');
    if (!root || !document.body.classList.contains('tfbz-spatial-stage')) return;

    const desktop = matchMedia('(min-width: 1024px)');
    const pointer = matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)');
    const posterTracks = '.tfbz-poster-shelf,.dh-brands,#tfbz-home-story-grid';
    const desktopImages = new Map();
    const invalidArtwork = /(?:placeholder|blank|spacer|transparent|no[-_]?poster|site-icon|hqdefault|mqdefault|maxresdefault|sddefault)(?:[._/?-]|$)|(?:^|\.)ytimg\.com/i;
    const scoreRecords = window.tfbzSpatialScores || new WeakMap();
    let pendingRender;
    let upcomingTask;
    let criticTask;
    let activeTile;
    let pointerFrame;
    let bounds;
    let coordinates;
    let nextScoreId = 0;
    let ambientGlow;
    const sampledColors = new WeakMap();

    function clearMotion() {
        cancelAnimationFrame(pointerFrame);
        pointerFrame = 0;
        if (activeTile) delete activeTile.dataset.tfbzSxActive;
        ambientGlow?.removeAttribute('data-active');
        activeTile = null;
        bounds = null;
    }

    function move(event) {
        if (!activeTile || !bounds) return;
        coordinates = [event.clientX, event.clientY];
        if (pointerFrame) return;
        pointerFrame = requestAnimationFrame(() => {
            pointerFrame = 0;
            if (!activeTile || !bounds) return;
            const x = Math.max(0, Math.min(1, (coordinates[0] - bounds.left) / bounds.width));
            const y = Math.max(0, Math.min(1, (coordinates[1] - bounds.top) / bounds.height));
            const style = activeTile.style;
            style.setProperty('--sx-x', (x * 100).toFixed(1) + '%');
            style.setProperty('--sx-y', (y * 100).toFixed(1) + '%');
            style.setProperty('--sx-rx', ((.5 - y) * 6).toFixed(2) + 'deg');
            style.setProperty('--sx-ry', ((x - .5) * 6).toFixed(2) + 'deg');
        });
    }

    function sampleColor(context, image) {
        const fallback = '#bd8742';
        if (!image?.complete || !image.naturalWidth) return fallback;
        const source = new URL(image.currentSrc || image.src, location.href);
        if (source.origin !== location.origin && !image.crossOrigin) return fallback;
        if (sampledColors.has(image)) return sampledColors.get(image);
        let color = fallback;
        try {
            context.clearRect(0, 0, 16, 16);
            context.drawImage(image, 0, 0, 16, 16);
            const pixels = context.getImageData(0, 0, 16, 16).data;
            const colors = new Map();
            for (let i = 0; i < pixels.length; i += 4) {
                const rgb = [pixels[i], pixels[i + 1], pixels[i + 2]];
                if (pixels[i + 3] < 180 || Math.max(...rgb) < 40) continue;
                const key = rgb.map(channel => Math.min(255, Math.round(channel / 32) * 32)).join(',');
                colors.set(key, (colors.get(key) || 0) + 1);
            }
            const dominant = [...colors].sort((a, b) => b[1] - a[1])[0]?.[0];
            if (dominant) color = 'rgb(' + dominant + ')';
        } catch {
            // The gold fallback also covers an image that cannot be sampled.
        }
        sampledColors.set(image, color);
        return color;
    }

    function setGlow(tile) {
        const section = tile.closest('section, #tfbz-latest-stories');
        if (!section) return;
        if (!ambientGlow) {
            ambientGlow = document.createElement('canvas');
            ambientGlow.id = 'tbz-ambient-glow';
            ambientGlow.width = ambientGlow.height = 16;
            ambientGlow.setAttribute('aria-hidden', 'true');
        }
        if (ambientGlow.parentElement !== section) section.append(ambientGlow);

        const context = ambientGlow.getContext('2d', { willReadFrequently: true });
        if (!context) return;
        const color = sampleColor(context, tile.querySelector('img'));
        context.clearRect(0, 0, 16, 16);
        const glow = context.createRadialGradient(8, 8, 0, 8, 8, 8);
        glow.addColorStop(0, color);
        glow.addColorStop(1, 'transparent');
        context.fillStyle = glow;
        context.fillRect(0, 0, 16, 16);

        const parent = ambientGlow.offsetParent?.getBoundingClientRect() || section.getBoundingClientRect();
        ambientGlow.style.setProperty('--tbz-glow-x', (bounds.left + bounds.width / 2 - parent.left) + 'px');
        ambientGlow.style.setProperty('--tbz-glow-y', (bounds.top + bounds.height / 2 - parent.top) + 'px');
        ambientGlow.dataset.active = '';
    }

    function trackPointer(event) {
        if (window.innerWidth < 1024) return;
        if (!pointer.matches || event.pointerType !== 'mouse') return;
        const tile = event.target.closest('.rx-tile[data-tfbz-sx-motion]');
        if (!tile) return;
        if (tile !== activeTile) {
            clearMotion();
            activeTile = tile;
            bounds = tile.getBoundingClientRect();
            if (!bounds.width || !bounds.height) {
                clearMotion();
                return;
            }
            setGlow(tile);
            tile.dataset.tfbzSxActive = '';
        }
        move(event);
    }

    root.addEventListener('pointerover', trackPointer);
    root.addEventListener('pointermove', trackPointer, { passive: true });
    root.addEventListener('pointerout', event => {
        if (activeTile?.contains(event.target) && !activeTile.contains(event.relatedTarget)) clearMotion();
    });
    root.addEventListener('scroll', clearMotion, { capture: true, passive: true });
    window.addEventListener('scroll', clearMotion, { passive: true });
    window.addEventListener('resize', clearMotion, { passive: true });
    pointer.addEventListener('change', clearMotion);

    function addOverlay(tile, className, text) {
        if (!text || tile.querySelector('.' + className)) return null;
        const overlay = document.createElement('span');
        overlay.className = className;
        overlay.textContent = text;
        overlay.setAttribute('aria-hidden', 'true');
        tile.append(overlay);
        return overlay;
    }

    function fullArtwork(source) {
        const raw = source?.getAttribute('data-tfbz-fallback-src') ||
            source?.getAttribute('src') || source?.getAttribute('data-src');
        if (!raw || invalidArtwork.test(raw)) return '';
        let url;
        try { url = new URL(raw, location.href); } catch { return ''; }
        if (url.protocol !== 'https:' || invalidArtwork.test(url.hostname)) return '';

        if (/^i[0-3]\.wp\.com$/.test(url.hostname)) {
            for (const key of ['w', 'h', 'fit', 'resize', 'crop', 'quality']) url.searchParams.delete(key);
        } else if (url.hostname === 'cdn.district.in') {
            url.searchParams.delete('im');
        } else if (url.hostname === 'image.tmdb.org') {
            url.pathname = url.pathname.replace(/^\/t\/p\/w\d+\//, '/t/p/w780/');
        }
        return url.href;
    }

    function updateHeroSources() {
        for (const picture of root.querySelectorAll('.dh-carw .dh-imax-art picture')) {
            if (picture.querySelector(':scope > .tfbz-sx-hero-source')) continue;
            const image = picture.querySelector('img');
            const full = fullArtwork(image);
            if (!full || (!picture.querySelector('source') && image.getAttribute('src') === full && !image.srcset)) continue;
            const source = document.createElement('source');
            source.className = 'tfbz-sx-hero-source';
            source.media = '(min-width: 1024px)';
            source.srcset = full;
            picture.prepend(source);
        }
    }

    function updateHeroEditorial() {
        if (window.innerWidth < 1024) return;

        const info = root.querySelector('.dh-imax-varanasi .dh-imax-info');
        const actions = info?.querySelector('.dh-acts');
        if (!actions || info.querySelector('.tfbz-sx-hero-synopsis')) return;

        const eyebrow = document.createElement('p');
        eyebrow.className = 'tfbz-sx-hero-eyebrow';
        eyebrow.textContent = 'UPCOMING EPIC';
        info.prepend(eyebrow);

        const metadata = info.querySelector('.dh-k');
        if (metadata) {
            const genres = document.createElement('span');
            genres.className = 'tfbz-sx-hero-genres';
            genres.textContent = ' · Action · Adventure';
            metadata.append(genres);
        }

        const synopsis = document.createElement('p');
        synopsis.className = 'tfbz-sx-hero-synopsis';
        synopsis.textContent = 'Mahesh Babu leads a globe-spanning adventure from S. S. Rajamouli.';
        actions.before(synopsis);
    }

    function upgradeCardImage(art, card, isStar) {
        if (desktopImages.has(art)) return;
        const source = card.querySelector('img:not(.rx-tile img)') || art;
        const raw = source.getAttribute('src') || source.getAttribute('data-src');
        const full = fullArtwork(source);
        if (!isStar && (!raw || (invalidArtwork.test(raw) && !full))) {
            card.dataset.tfbzSxInvalid = '';
            return;
        }

        desktopImages.set(art, {
            srcset: art.getAttribute('srcset'), sizes: art.getAttribute('sizes'),
        });
        if (isStar) {
            if (art.srcset) art.sizes = '128px';
            return;
        }
        if (!full) return;

        // Keep one original-size desktop candidate and the existing src fallback.
        // The legacy adapter's lazy loading still determines when a card is fetched.
        art.srcset = full;
        art.sizes = '(min-width: 1024px) 25vw, 50vw';
    }

    function restoreDesktopImages() {
        for (const [image, values] of desktopImages) {
            for (const [key, value] of Object.entries(values)) {
                if (value === null) image.removeAttribute(key);
                else image.setAttribute(key, value);
            }
        }
        desktopImages.clear();
        root.querySelectorAll('.tfbz-sx-hero-source,.tfbz-sx-story-name,.tfbz-sx-hero-eyebrow,.tfbz-sx-hero-synopsis,.tfbz-sx-hero-genres').forEach(node => node.remove());
        root.querySelectorAll('[data-tfbz-sx-invalid]').forEach(card => delete card.dataset.tfbzSxInvalid);
    }

    function updateCard(card, track) {
        if (card.hasAttribute('data-rx-omit') || card.hasAttribute('hidden')) return;
        const tile = card.querySelector(':scope > .rx-tile');
        const art = tile?.querySelector(':scope > img');
        if (!art) return;
        const isStar = track.matches('.dh-strow');
        const name = (card.getAttribute('aria-label') || tile.getAttribute('aria-label') || '').trim();

        upgradeCardImage(art, card, isStar);

        if (isStar) {
            if (name && !card.querySelector('.tfbz-sx-star-name')) {
                const label = document.createElement('strong');
                label.className = 'tfbz-sx-star-name';
                label.setAttribute('aria-hidden', 'true');
                label.textContent = name;
                card.append(label);
            }
            return;
        }

        tile.dataset.tfbzSxMotion = '';
        if (track.matches('#dh-panel-0 .tfbz-poster-shelf')) {
            addOverlay(tile, 'tfbz-sx-overlay', name);
        }
        if (track.id === 'tfbz-home-story-grid') {
            addOverlay(tile, 'tfbz-sx-story-name', name);
        }

        if (!track.closest('#dh-picks')) return;
        const original = card.querySelector('[data-critic-value]');
        const record = scoreRecords?.get(card) || (original && {
            score: Number(original.dataset.criticValue),
            label: original.getAttribute('aria-label'),
        });
        if (!record || !(record.score > 0 && record.score <= 5)) return;
        const badge = addOverlay(tile, 'tfbz-sx-score', '★ ' + record.score.toFixed(2).replace(/0$/, ''));
        if (!badge) return;
        const link = card.matches('a') ? card : tile.closest('a');
        const scoreId = card.dataset.tfbzSxScoreId || 'tfbz-sx-score-' + ++nextScoreId;
        card.dataset.tfbzSxScoreId = scoreId;
        badge.id = scoreId;
        // Keep the pill visual only, while the complete rating is announced
        // as the link's description via a separate reference.
        if (link) {
            const descriptionId = scoreId + '-description';
            const description = document.createElement('span');
            description.id = descriptionId;
            description.hidden = true;
            description.textContent = record.label || 'Critic rating ' + record.score + ' out of 5';
            badge.after(description);
            const existing = new Set((link.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
            existing.add(descriptionId);
            link.setAttribute('aria-describedby', [...existing].join(' '));
        }
    }

    function suppressDuplicateHeadings() {
        for (const [selector, id] of [['#dh-picks', 'dh-spk'], ['[data-tfbz-section="essential"]', 'dh-s2']]) {
            const section = root.querySelector(selector);
            const canonical = section?.querySelector('#' + id);
            if (!canonical) continue;
            for (const heading of section.querySelectorAll('h2')) {
                if (heading !== canonical && heading.textContent.trim() === canonical.textContent.trim()) {
                    heading.dataset.tfbzSxDuplicate = '';
                }
            }
        }
    }

    function update() {
        pendingRender = 0;
        if (window.innerWidth < 1024) return;
        for (const image of desktopImages.keys()) {
            if (!image.isConnected) desktopImages.delete(image);
        }
        updateHeroSources();
        updateHeroEditorial();
        suppressDuplicateHeadings();
        for (const track of root.querySelectorAll(posterTracks + ',.dh-strow')) {
            for (const card of track.children) updateCard(card, track);
        }
    }

    function schedule() {
        if (desktop.matches && !pendingRender) pendingRender = requestAnimationFrame(update);
    }

    function makePosterCard(record) {
        const link = document.createElement('a');
        link.className = 'dh-t tfbz-poster-card';
        link.href = record.url;
        link.setAttribute('aria-label', record.title);
        if (record.date) link.dataset.release = record.date;
        if (record.rating) scoreRecords.set(link, record.rating);
        link.dataset.tfbzSxAdded = '';
        const frame = document.createElement('span');
        frame.className = 'dh-f';
        const image = document.createElement('img');
        image.src = record.poster;
        image.alt = '';
        image.decoding = 'async';
        image.width = record.width;
        image.height = record.height;
        frame.append(image);
        link.append(frame);
        return link;
    }

    function checkPoster(record) {
        return new Promise(resolve => {
            const image = new Image();
            const timeout = setTimeout(() => finish(false), 4000);
            function finish(valid) {
                clearTimeout(timeout);
                image.onload = image.onerror = null;
                resolve(valid ? { ...record, width: image.naturalWidth, height: image.naturalHeight } : null);
            }
            image.onload = () => {
                const ratio = image.naturalWidth / image.naturalHeight;
                finish(image.naturalWidth >= 340 && image.naturalHeight >= 500 && ratio >= .54 && ratio <= .78);
            };
            image.onerror = () => finish(false);
            image.src = record.poster;
        });
    }

    function readUpcoming() {
        const payload = document.getElementById('tfbz-spatial-upcoming')?.textContent;
        if (!payload) return [];
        try {
            const records = JSON.parse(payload);
            if (!Array.isArray(records)) return [];
            return records.filter(record => {
                if (!(record?.title && record.url && record.poster && /^\d{4}-\d{2}-\d{2}$/.test(record.date))) return false;
                const url = new URL(record.url, location.href);
                const poster = new URL(record.poster, location.href);
                return url.origin === location.origin && poster.protocol === 'https:'
                    && (poster.origin === location.origin || poster.hostname === 'image.tmdb.org');
            });
        } catch {
            return [];
        }
    }

    function countCards(track) {
        return track.querySelectorAll(':scope > .rx-card:not([data-rx-omit]):not([data-tfbz-sx-invalid]):not([hidden])').length;
    }

    async function fillUpcoming() {
        const track = root.querySelector('#dh-panel-2 .tfbz-poster-shelf');
        if (!track || !desktop.matches || countCards(track) >= 10) return;
        const existing = new Set([...track.querySelectorAll('a[href]')].map(link => new URL(link.href).pathname));
        const records = [];
        for (const record of readUpcoming()) {
            const key = new URL(record.url, location.href).pathname;
            if (existing.has(key)) continue;
            existing.add(key);
            records.push(record);
        }

        // Check several at a time, retaining the catalog's chronological order.
        let count = countCards(track);
        for (let index = 0; index < records.length && count < 10 && desktop.matches; index += 5) {
            const candidates = await Promise.all(records.slice(index, index + 5).map(checkPoster));
            if (!desktop.matches) return;
            for (const record of candidates) {
                if (!record || count >= 10) continue;
                track.append(makePosterCard(record));
                count++;
            }
        }
    }

    async function fillCritics() {
        const track = root.querySelector('#dh-picks .tfbz-poster-shelf');
        if (!track || !desktop.matches || countCards(track) >= 8) return;

        const shown = new Set([...track.querySelectorAll('a[href]')]
            .map(link => new URL(link.href).pathname.split('/').filter(Boolean).at(-1)));
        const ratings = new Map();
        for (const source of document.querySelectorAll('.dh-score-src[data-slug]')) {
            const slug = source.dataset.slug;
            if (!/^[a-z0-9-]+$/.test(slug) || shown.has(slug)) continue;
            const sample = source.querySelector('.tfbz-meter-critic');
            const numeric = sample?.querySelector('p strong')?.textContent.match(/^([0-9.]+)\s*\/\s*10$/);
            const reviews = sample?.textContent.match(/(\d+) verified reviews?\b/i);
            if (!numeric || !reviews || Number(reviews[1]) < 5) continue;
            const score = Number(numeric[1]) / 2;
            if (!(score > 0 && score <= 5)) continue;
            ratings.set(slug, {
                score,
                label: 'Critic rating ' + score.toFixed(2) + ' out of 5, ' + reviews[1] + ' verified reviews',
            });
        }
        if (!ratings.size) return;

        const endpoint = new URL('/wp-json/wp/v2/tfbz-movies', location.origin);
        endpoint.searchParams.set('slug', [...ratings.keys()].join(','));
        endpoint.searchParams.set('per_page', String(Math.min(ratings.size, 30)));
        endpoint.searchParams.set('_fields', 'slug,link,title,meta.tfbz_poster_url');
        try {
            const response = await fetch(endpoint, { credentials: 'same-origin' });
            if (!response.ok || !desktop.matches) return;
            const records = (await response.json()).flatMap(film => {
                const rating = ratings.get(film.slug);
                const poster = film.meta?.tfbz_poster_url;
                if (!rating || !poster || !film.link || !film.title?.rendered) return [];
                const media = new URL(poster);
                if (media.protocol !== 'https:' ||
                    (media.origin !== location.origin && media.hostname !== 'image.tmdb.org') ||
                    new URL(film.link).origin !== location.origin) return [];
                const title = new DOMParser().parseFromString(film.title.rendered, 'text/html').body.textContent;
                return [{ url: film.link, title, poster, rating }];
            });
            records.sort((a, b) => b.rating.score - a.rating.score);
            const validated = await Promise.all(records.slice(0, 8).map(checkPoster));
            if (!desktop.matches) return;
            let count = countCards(track);
            for (const record of validated) {
                if (!record || count >= 10) continue;
                track.append(makePosterCard(record));
                count++;
            }
        } catch {
            // The existing editorial ratings stay visible if the catalog is unavailable.
        }
    }

    function activate() {
        if (window.innerWidth < 1024) return;
        schedule();
        if (!upcomingTask) {
            upcomingTask = fillUpcoming().finally(() => { upcomingTask = null; });
        }
        if (!criticTask) {
            criticTask = fillCritics().finally(() => { criticTask = null; });
        }
    }

    root.addEventListener('error', event => {
        if (!desktop.matches || !event.target.matches?.('.rx-tile > img')) return;
        event.target.closest('.rx-card')?.setAttribute('data-tfbz-sx-invalid', '');
    }, true);

    new MutationObserver(records => {
        if (desktop.matches && records.some(record => [...record.addedNodes].some(node =>
            node.matches?.('.rx-tile,.rx-rail,h2') || node.querySelector?.('.rx-tile,h2')
        ))) schedule();
    }).observe(root, { childList: true, subtree: true });

    desktop.addEventListener('change', event => {
        if (event.matches) {
            activate();
            return;
        }
        clearMotion();
        ambientGlow?.remove();
        restoreDesktopImages();
        root.querySelectorAll('[data-tfbz-sx-added]').forEach(card => card.remove());
    });
    activate();
})();
