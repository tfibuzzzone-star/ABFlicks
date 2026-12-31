(() => {
  const field = document.getElementById('tfbz-official-news-sources');
  const preset = document.getElementById('tfbz-load-channel-preset');
  const status = document.getElementById('tfbz-channel-status');
  if (!field || !field.form || !preset || !status) return;

  const form = field.form;
  const rows = () => field.value.split(/\r\n|\n|\r/).map(line => line.trim()).filter(Boolean);
  const locator = line => {
    const parts = line.split('|').map(part => part.trim());
    const value = parts.length === 3 ? parts[1] : line;
    if (/^@[a-z0-9._-]{3,30}$/i.test(value)) return value.toLowerCase();
    if (/^UC[A-Za-z0-9_-]{22}$/.test(value)) return value;
    try {
      const url = new URL(value);
      if (url.protocol !== 'https:' || url.username || url.password || url.port ||
          !['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com'].includes(url.hostname)) return null;
      const match = url.pathname.match(/^\/(@[a-z0-9._-]{3,30}|channel\/UC[A-Za-z0-9_-]{22})(?:\/(?:featured|videos|shorts|streams|playlists|community|about))?\/?$/i);
      if (!match) return null;
      return match[1].startsWith('@') ? match[1].toLowerCase() : match[1].slice(8);
    } catch {
      return null;
    }
  };

  preset.addEventListener('click', () => {
    const lines = rows();
    let changed = 0;
    for (const entry of JSON.parse(preset.dataset.lines)) {
      const [id] = entry.split('|').map(part => part.trim());
      const handle = locator(entry);
      const index = lines.findIndex(line => locator(line) === handle || locator(line) === id ||
        (line.includes('|') && line.split('|')[0].trim() === id));
      if (index === -1) {
        lines.push(entry);
        changed++;
      } else if (!lines[index].includes('|')) {
        lines[index] = entry;
        changed++;
      }
    }
    if (changed) field.value = lines.join('\n');
    status.textContent = changed
      ? `Loaded ${changed} complete channel entries. Save Newsroom Settings to apply them.`
      : 'All available preset channels are already in the list.';
  });

  let resolving = false;
  let ready = false;

  form.addEventListener('submit', async event => {
    if (ready) return;
    if (resolving) {
      event.preventDefault();
      return;
    }
    const lines = rows();
    const pending = new Map();
    const saved = new Set(lines.filter(line => line.includes('|')).map(locator));
    for (const line of lines) {
      if (line.includes('|')) continue;
      const key = locator(line);
      if (!key) {
        event.preventDefault();
        status.textContent = `Check “${line}”. Enter a YouTube @handle or full channel URL.`;
        field.focus();
        return;
      }
      if (!saved.has(key)) pending.set(key, line);
    }
    if (lines.length > 50) {
      event.preventDefault();
      status.textContent = 'Enter up to 50 channel lines.';
      return;
    }
    // A new optional API key is submitted only to the settings handler.
    if (!pending.size || document.getElementById('TFBZ_YOUTUBE_DATA_API_KEY')?.value) return;

    event.preventDefault();
    resolving = true;
    field.readOnly = true;
    preset.disabled = true;
    const submitter = event.submitter;
    if (submitter) submitter.disabled = true;
    const problems = [];
    let completed = 0;

    for (const [key, line] of pending) {
      status.textContent = `Resolving YouTube channel ${completed + 1} of ${pending.size}…`;
      const controller = new AbortController();
      const timeout = setTimeout(() => controller.abort(), 12000);
      try {
        const response = await fetch(field.dataset.endpoint, {
          method: 'POST',
          credentials: 'same-origin',
          signal: controller.signal,
          body: new URLSearchParams({
            action: 'tfbz_newsroom_resolve_channel',
            nonce: field.dataset.nonce,
            channel: key,
          }),
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          problems.push(`${line} — ${result.data?.message || 'Channel verification failed.'}`);
        }
      } catch {
        problems.push(`${line} — Could not reach the channel resolver. Try again.`);
      } finally {
        clearTimeout(timeout);
        completed++;
      }
    }
    resolving = false;
    field.readOnly = false;
    preset.disabled = false;
    if (submitter) submitter.disabled = false;
    if (problems.length) {
      status.textContent = problems.join(' ');
      field.focus();
      return;
    }
    status.textContent = 'Channels resolved. Saving your settings…';
    ready = true;
    if (submitter) form.requestSubmit(submitter);
    else form.requestSubmit();
  });
})();
