(() => {
  function initializeIntro() {
    const artwork = document.getElementById('tfbz-theatre-gate');
    const homepage = document.getElementById('tfbzdh');
    const closeButton = artwork?.querySelector('#tfbz-gate-skip');
    const enterButton = artwork?.querySelector('#tfbz-gate-enter');

    if (!homepage || !artwork || !artwork.hidden || !closeButton || !enterButton ||
        typeof HTMLDialogElement === 'undefined') {
      return;
    }

    const dialog = document.createElement('dialog');
    if (typeof dialog.showModal !== 'function') {
      return;
    }

    dialog.id = artwork.id;
    dialog.className = artwork.className;
    dialog.hidden = true;
    dialog.setAttribute('aria-label', artwork.getAttribute('aria-label'));
    dialog.append(...artwork.childNodes);
    artwork.replaceWith(dialog);

    const row = document.createElement('div');
    row.className = 'tfbz-intro-action';
    const playButton = document.createElement('button');
    playButton.type = 'button';
    playButton.textContent = 'Play intro';
    playButton.setAttribute('aria-haspopup', 'dialog');
    playButton.setAttribute('aria-controls', dialog.id);
    row.append(playButton);
    const carousel = homepage.querySelector('.dh-dots');
    if (carousel) {
      carousel.after(row);
    } else {
      homepage.prepend(row);
    }

    closeButton.textContent = 'Close intro';
    closeButton.setAttribute('aria-label', 'Close intro');
    closeButton.autofocus = true;

    function openIntro() {
      if (dialog.open) {
        return;
      }
      dialog.hidden = false;
      dialog.showModal();
      document.documentElement.classList.add('tfbz-gate-active');
    }

    playButton.addEventListener('click', openIntro);
    closeButton.addEventListener('click', () => dialog.close());
    enterButton.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
      dialog.hidden = true;
      document.documentElement.classList.remove('tfbz-gate-active');
      playButton.focus({ preventScroll: true });
    });

    if (new URLSearchParams(location.search).has('tfbz_intro')) {
      openIntro();
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeIntro, { once: true });
  } else {
    initializeIntro();
  }
})();
