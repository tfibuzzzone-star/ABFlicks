(() => {
  function renderWatchPanel() {
    const template = document.getElementById('tfbz-title-watch-template');
    if (!template) return false;
    const current = document.querySelector('section[data-tfbz-watch]');
    const legacy = Array.from(document.querySelectorAll('section#where-to-watch, #dz-watch')).find(node =>
      !node.closest('template') && !node.contains(current)
    );
    if (!legacy && current) return true;
    const mount = legacy || document.querySelector('main');
    if (!mount) return false;

    const oldLinks = legacy ? Array.from(legacy.querySelectorAll('a[href]')).filter(link =>
      /^https:\/\/(?:www\.district\.in|in\.bookmyshow\.com)\/movies\//i.test(link.href)
    ) : [];
    if (!current) {
      if (legacy) legacy.replaceChildren(template.content.cloneNode(true));
      else mount.append(template.content.cloneNode(true));
    } else if (legacy) {
      legacy.replaceChildren(current);
    }
    const panel = document.querySelector('section[data-tfbz-watch]');
    const attached = new Set(Array.from(panel.querySelectorAll('a[href]'), link => link.href));
    for (const old of oldLinks) {
      if (attached.has(old.href)) continue;
      const link = document.createElement('a');
      link.href = old.href;
      link.textContent = 'Check title listings';
      const container = document.createElement('p');
      container.append(link);
      panel.append(container);
      attached.add(old.href);
    }
    return true;
  }
  function start() {
    renderWatchPanel();
    const observer = new MutationObserver(() => renderWatchPanel());
    observer.observe(document.body, {childList: true, subtree: true});
    window.addEventListener('load', () => renderWatchPanel(), {once:true});
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true});
  else start();
})();
