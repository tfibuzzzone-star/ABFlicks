(() => {
  function enhanceNavigation() {
    for (const form of document.querySelectorAll('.tfbz-site-header form, #tfbzdh form')) {
      if (!form.querySelector('input[name="s"]') || form.querySelector('input[name="tfbz_search_preview"]')) {
        continue;
      }
      const draft = document.createElement('input');
      draft.type = 'hidden';
      draft.name = 'tfbz_search_preview';
      draft.value = String(window.tfbzNavigationDraft);
      form.append(draft);
    }

    const shortcuts = document.querySelector('.tfbz-site-header .tfbz-pills');
    if (!shortcuts || shortcuts.classList.contains('tfbz-enhanced-links')) {
      return;
    }

    const films = document.createElement('a');
    const catalogue = document.querySelector('.tfbz-site-header a[href$="/movies/"], #tfbz-drawer a[href$="/movies/"]');
    films.href = catalogue?.href || '/movies/';
    films.textContent = 'Films';
    if (location.pathname === '/movies/' || location.pathname.startsWith('/movies/')) {
      films.setAttribute('aria-current', location.pathname === '/movies/' ? 'page' : 'location');
    }
    shortcuts.prepend(films);
    for (const link of shortcuts.querySelectorAll('a[href]')) {
      if (link.textContent === 'Coming soon') {
        link.textContent = 'Upcoming';
      } else if (link.textContent === 'Stars') {
        link.textContent = 'People';
      }
    }
    shortcuts.id = 'tfbz-mobile-quick-links';
    shortcuts.classList.add('tfbz-enhanced-links');
    shortcuts.scrollLeft = 0;
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', enhanceNavigation, { once: true });
  } else {
    enhanceNavigation();
  }
  window.addEventListener('load', enhanceNavigation, { once: true });
})();
