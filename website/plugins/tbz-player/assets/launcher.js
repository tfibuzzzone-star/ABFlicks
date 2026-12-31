(() => {
  'use strict';
  const cfg = window.tbzPlayerConfig;
  if (!cfg || !window.HTMLDialogElement) return;
  const triggers = '[data-tbz-play],[data-dh-video],.tfbz-hero-play,.tz-play,.tfbz-trailer-play';
  const forwarded = new WeakSet();
  let pending, ready;
  function triggerFor(target) {
    const node = target instanceof Element ? target : target?.parentElement;
    if (!node || node.closest('#tbz-player-modal')) return null;
    const marked = node.closest(triggers);
    if (marked) return marked;
    const link = node.closest('a[href]');
    if (!link || !/^(?:www\.|m\.)?(?:youtube\.com|youtube-nocookie\.com|youtu\.be)$/i.test(link.hostname)) return null;
    return /\b(?:play|watch|trailer|teaser|glimpse)\b/i.test((link.getAttribute('aria-label') || '') + ' ' + link.textContent)
      ? link : null;
  }
  function warmOnIntent({ target }) {
    const trigger = triggerFor(target);
    if (trigger) prepare().then(() => window.tbzPlayer.warm(trigger)).catch(() => {});
  }
  function earlyVideo(trigger) {
    const slug = trigger.closest('[data-movie-slug]')?.dataset.movieSlug;
    const stream = trigger.dataset.tbzStream || cfg.heroStreams?.[slug];
    if (!stream) return;
    let url;
    try { url = new URL(stream, location.href); } catch { return; }
    const video = document.createElement('video');
    if (url.protocol !== 'https:' || !/\.(mp4|webm|m3u8)$/i.test(url.pathname) ||
        (/\.m3u8$/i.test(url.pathname) && !video.canPlayType('application/vnd.apple.mpegurl'))) return;
    video.playsInline = true;
    video.preload = 'auto';
    video.src = url.href;
    video.play()?.catch(() => {});
    return video;
  }
  function load(tag, url) {
    return new Promise((resolve, reject) => {
      const node = document.createElement(tag);
      Object.assign(node, tag === 'link' ? { rel: 'stylesheet', href: url } : { async: true, src: url });
      const timeout = setTimeout(failure, 8000);
      function failure() {
        clearTimeout(timeout);
        node.remove();
        reject(Error());
      }
      node.onload = () => { clearTimeout(timeout); resolve(node); };
      node.onerror = failure;
      document.head.append(node);
    });
  }
  function prepare() {
    if (!pending) {
      pending = Promise.allSettled([load('link', cfg.cssUrl), load('script', cfg.playerUrl)]).then(results => {
        ready = results.every(row => row.status === 'fulfilled') && window.tbzPlayer?.launch;
        if (ready) return;
        for (const { value } of results) value?.remove();
        throw Error();
      }).catch(error => { pending = null; throw error; });
    }
    return pending;
  }
  document.addEventListener('pointerenter', warmOnIntent, true);
  document.addEventListener('touchstart', warmOnIntent, { passive: true });
  document.addEventListener('click', event => {
    if (forwarded.has(event) || event.defaultPrevented || event.button !== 0 ||
      event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const trigger = triggerFor(event.target);
    if (!trigger) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    const art = trigger.closest('.dh-hero,.tz-card,.rx-card')?.querySelector('img');
    const poster = trigger.dataset.tbzPoster || art?.currentSrc || art?.src || cfg.poster;
    const video = earlyVideo(trigger);
    const cancelVideo = () => {
      if (!video) return;
      video.pause();
      video.removeAttribute('src');
      video.load();
    };
    const launch = () => {
      if (window.tbzPlayer.launch(trigger, poster, video)) return;
      cancelVideo();
      fallback();
    };
    if (ready) return launch();
    const splash = document.createElement('dialog');
    splash.id = 'tbz-player-modal';
    splash.ariaLabel = 'Video';
    splash.style.cssText = 'position:fixed;inset:0;margin:0;padding:0;border:0;width:100vw;height:100dvh;max-width:none;max-height:none;background:#000';
    if (poster) {
      const image = new Image();
      image.alt = '';
      image.style.cssText = 'width:100%;height:100%;object-fit:cover;filter:brightness(.65)';
      image.src = poster;
      splash.append(image);
    }
    document.body.append(splash);
    splash.showModal();
    splash.addEventListener('close', () => {
      splash.remove();
      cancelVideo();
    }, { once: true });
    prepare().then(() => {
      if (!splash.open) return;
      splash.remove();
      if (trigger.isConnected) launch();
      else cancelVideo();
    }).catch(() => {
      if (!splash.open) return;
      splash.remove();
      cancelVideo();
      fallback();
    });
    function fallback() {
      if (!trigger.isConnected) return;
      const click = new MouseEvent('click', { bubbles: true, cancelable: true, view: window });
      forwarded.add(click);
      trigger.dispatchEvent(click);
    }
  }, true);
})();
