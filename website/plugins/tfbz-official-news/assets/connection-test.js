(() => {
  const button = document.getElementById('tfbz-test-connections');
  if (!button) return;
  const root = button.closest('td');

  button.addEventListener('click', async () => {
    const badges = root.querySelectorAll('[data-service]');
    button.disabled = true;
    for (const badge of badges) {
      badge.textContent = 'Checking…';
      badge.classList.remove('is-ok', 'is-error');
    }
    try {
      const response = await fetch(button.dataset.endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        body: new URLSearchParams({
          action: 'tfbz_newsroom_test_connections',
          nonce: button.dataset.nonce,
        }),
      });
      if (!response.ok) throw new Error('The connection test could not be completed.');
      const result = await response.json();
      if (!result.success) throw new Error('The connection test could not be completed.');
      for (const badge of badges) {
        const status = result.data[badge.dataset.service];
        badge.textContent = status.message;
        badge.classList.toggle('is-ok', status.ok);
        badge.classList.toggle('is-error', !status.ok);
      }
    } catch (error) {
      for (const badge of badges) {
        badge.textContent = error.message;
        badge.classList.add('is-error');
      }
    } finally {
      button.disabled = false;
    }
  });
})();
