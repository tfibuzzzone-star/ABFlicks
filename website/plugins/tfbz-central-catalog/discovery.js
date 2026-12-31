(() => {
  function attachGenreMenu() {
    const list = document.querySelector('.tbz-genre-index, .tbz-genres > div');
    const drawer = document.querySelector('#tfbz-drawer .dr-body');
    if (!list || !drawer) return false;
    if (drawer.querySelector('.tbz-drawer-genres')) return true;
    const group = document.createElement('details');
    group.className = 'tbz-drawer-genres';
    const heading = document.createElement('summary');
    heading.textContent = 'Browse by Genre';
    const links = list.cloneNode(true);
    links.className = 'dr-links';
    group.append(heading, links);
    drawer.append(group);
    return true;
  }
  if (document.querySelector('.tbz-genre-index, .tbz-genres > div') && !attachGenreMenu()) {
    const observer = new MutationObserver(() => { if (attachGenreMenu()) observer.disconnect(); });
    observer.observe(document.body,{subtree:true,childList:true});
    setTimeout(() => observer.disconnect(),5000);
  }

  const hub = document.querySelector('#tbz-hub');
  if (!hub || hub.dataset.view === 'genres') return;
  const view = hub.dataset.view;
  const grid = hub.querySelector('.tbz-hub-grid');
  const tabs = hub.querySelector('.tbz-hub-tabs');
  const platformBar = hub.querySelector('.tbz-hub-platforms');
  const tools = hub.querySelector('.tbz-hub-tools');
  const status = hub.querySelector('.tbz-hub-status');
  const more = hub.querySelector('.tbz-hub-more');
  const platforms = {
    jiohotstar:['JioHotstar','JH'],netflix:['Netflix','N'],'prime-video':['Prime Video','PV'],
    aha:['Aha','a'],zee5:['Zee5','Z5'],'sun-nxt':['Sun NXT','S'],sonyliv:['SonyLIV','LIV'],'etv-win':['ETV Win','WIN']
  };
  const formats = view === 'genre'
    ? {'':'All',streaming:'Streaming','in-cinemas':'In Cinemas','coming-soon':'Coming Soon'}
    : {'':'All',movie:'Movies',tv:'Web Series'};
  const sorts = view === 'genre'
    ? {latest:'Newest first',rated:'Highest rated'}
    : {rated:'Highest rated',reviewed:'Newest reviewed'};
  const fallbackSort = view === 'genre' ? 'latest' : 'rated';
  const isTop = view === 'top-250';
  const set = (tag,cls,text) => Object.assign(document.createElement(tag),{className:cls || '',textContent:text || ''});
  function readState() {
    const url = new URL(location.href);
    const f = url.searchParams.get('view');
    const p = url.searchParams.get('platform');
    const s = url.searchParams.get('sort');
    return {
      tab:Object.prototype.hasOwnProperty.call(formats,f) ? f : '',
      platform:!isTop && Object.prototype.hasOwnProperty.call(platforms,p) ? p : '',
      sort:!isTop && Object.prototype.hasOwnProperty.call(sorts,s) ? s : fallbackSort,
      language:isTop ? url.searchParams.get('language') || '' : '',
      streaming:isTop && url.searchParams.get('streaming') === '1'
    };
  }
  let state = readState(), rows = [], visible = 24, load, ready = false;
  function update(stateUpdate, mode = 'pushState') {
    state = {...state,...stateUpdate};
    const url = new URL(location.href);
    const params = {view:state.tab,platform:state.platform,sort:state.sort === fallbackSort ? '' : state.sort,
      language:state.language,streaming:state.streaming ? '1' : ''};
    for (const [key,value] of Object.entries(params)) {
      if (value) url.searchParams.set(key,value); else url.searchParams.delete(key);
    }
    if (url.href !== location.href) history[mode](null,'',url);
    visible = 24;
    render();
  }
  window.addEventListener('popstate',() => {state = readState(); visible = 24; render();});
  function mkButtons(parent, items, property) {
    return new Map(items.map(([key,label]) => {
      const button = set('button','',label);
      button.type = 'button';
      button.addEventListener('click',() => update({[property]:key}));
      parent.append(button);
      return [key,button];
    }));
  }
  const tabButtons = mkButtons(tabs,Object.entries(formats),'tab');
  const platformButtons = isTop ? new Map() : mkButtons(platformBar,[['','All'],...Object.entries(platforms).map(([key,[label]]) => [key,label])],'platform');
  const select = set('select','tbz-hub-select');
  select.setAttribute('aria-label',isTop ? 'Language' : 'Sort titles');
  const selectWrap = set('span','tbz-hub-select-wrap');
  selectWrap.append(select);
  tools.append(selectWrap);
  const streaming = set('button','','Streaming Only');
  if (isTop) {
    streaming.type = 'button';
    streaming.addEventListener('click',() => update({streaming:!state.streaming}));
    tools.append(streaming);
  } else {
    for (const [value,label] of Object.entries(sorts)) select.add(new Option(label,value));
  }
  select.addEventListener('change',() => update({[isTop ? 'language' : 'sort']:select.value}));
  more.addEventListener('click',() => {visible += 24; render();});
  const releaseTab = key => view === 'genre' && ['in-cinemas','coming-soon'].includes(key);
  const hasTab = (row,tab) => !tab || (view === 'genre' ? row.statuses.includes(tab) : row.media_type === tab);
  const watchable = row => row.statuses.includes('streaming');
  const hasPlatform = (row,p) => !p || (watchable(row) && row.ott_platforms.includes(p));
  const matchesOptions = row => (!state.language || row.languages.includes(state.language)) && (!state.streaming || watchable(row));
  const score = row => isTop ? row.weighted_score : row.critic ?? row.fan ?? row.community;

  function makeCard(row) {
    const li = set('li','tbz-hub-card');
    const link = set('a','tbz-hub-card-link');
    link.href = row.link;
    const art = set('div','tbz-hub-art');
    if (row.poster) {
      const img = set('img');
      Object.assign(img,{alt:'',decoding:'async',loading:'lazy',src:row.poster,width:240,height:360});
      img.addEventListener('error',() => img.remove(),{once:true});
      art.append(img);
    }
    if (isTop) art.append(set('span','tbz-hub-mark','#' + row.rank));
    else if (!state.tab && view !== 'genre') art.append(set('span','tbz-hub-mark',row.media_type === 'tv' ? 'Series' : 'Movie'));
    if (score(row) != null) {
      const isTmdb = isTop ? row.rank_source === 'tmdb' : row.critic == null && row.fan == null;
      const badge = set('span','tbz-hub-score',(isTmdb ? 'TMDB ★ ' : '★ ') + Number(score(row).toFixed(2)));
      const source = isTmdb ? (isTop ? 'Weighted TMDB audience score ' : 'TMDB audience score ') :
        (isTop ? 'Weighted score ' : row.critic != null ? 'Critic score ' : 'Fan score ');
      badge.setAttribute('aria-label',source + score(row) + ' out of 5');
      art.append(badge);
    }
    const heading = set('h2','tbz-hub-title',row.title);
    const meta = set('div','tbz-hub-meta');
    const available = watchable(row) && (state.platform || row.ott_platforms[0]);
    const active = platforms[available];
    if (active) {
      const provider = set('span','tbz-hub-provider',active[0]);
      const icon = set('i','tbz-hub-icon',active[1]);
      icon.setAttribute('aria-hidden','true');
      provider.prepend(icon);
      meta.append(provider);
    } else if (row.languages.length) {
      meta.append(set('span','',row.languages[0]));
    }
    const year = (row.release || row.ott_release_date).slice(0,4);
    if (year) {
      if (meta.children.length) meta.append(set('span','','•'));
      meta.append(set('span','',year));
    }
    link.append(art,heading,meta);
    li.append(link);
    return li;
  }

  function render() {
    if (!ready) return;
    if (state.tab && !releaseTab(state.tab) && !rows.some(row => hasTab(row,state.tab) && matchesOptions(row))) {
      update({tab:''},'replaceState');
      return;
    }
    if (state.platform && !rows.some(row => hasTab(row,state.tab) && hasPlatform(row,state.platform))) {
      update({platform:''},'replaceState');
      return;
    }
    for (const [key,button] of tabButtons) {
      button.hidden = !releaseTab(key) && !!key && !rows.some(row => hasTab(row,key) && hasPlatform(row,state.platform) && matchesOptions(row));
      button.setAttribute('aria-pressed',String(key === state.tab));
    }
    for (const [key,button] of platformButtons) {
      button.hidden = !!key && !rows.some(row => hasTab(row,state.tab) && hasPlatform(row,key));
      button.setAttribute('aria-pressed',String(key === state.platform));
    }
    const matches = rows.filter(row => hasTab(row,state.tab) && hasPlatform(row,state.platform) && matchesOptions(row));
    if (!isTop && state.sort === 'rated') matches.sort((a,b) => (score(b) ?? -1) - (score(a) ?? -1) || b.reviewed.localeCompare(a.reviewed));
    if (!isTop && state.sort === 'reviewed') matches.sort((a,b) => b.reviewed.localeCompare(a.reviewed) || (score(b) ?? -1) - (score(a) ?? -1));
    select.value = isTop ? state.language : state.sort;
    if (isTop) streaming.setAttribute('aria-pressed',String(state.streaming));
    grid.replaceChildren(...matches.slice(0,visible).map(makeCard));
    more.hidden = visible >= matches.length;
    status.textContent = matches.length ? matches.length + (matches.length === 1 ? ' title' : ' titles') : 'No titles match these filters.';
    if (!matches.length && (state.tab || state.platform || state.language || state.streaming)) {
      const reset = set('button','','Clear filters');
      reset.type = 'button';
      reset.addEventListener('click',() => update({tab:'',platform:'',language:'',streaming:false}));
      status.append(' ',reset);
    }
  }

  async function fetchCatalogue() {
    load?.abort();
    const controller = new AbortController();
    load = controller;
    ready = false;
    grid.setAttribute('aria-busy','true');
    const snapshot = new Map();
    const url = new URL(hub.dataset.endpoint);
    const timeout = setTimeout(() => controller.abort(),20000);
    try {
      let page = 1, total = 1;
      do {
        url.searchParams.set('page',page++);
        const response = await fetch(url,{signal:controller.signal,credentials:'same-origin'});
        if (!response.ok) throw new Error('Catalogue unavailable');
        total = Number(response.headers.get('X-WP-TotalPages') || 1);
        for (const row of await response.json()) snapshot.set(row.id,row);
      } while (page <= total);
      if (load !== controller) return;
      rows = [...snapshot.values()];
      ready = true;
      if (isTop) {
        select.replaceChildren(new Option('All languages',''));
        for (const language of [...new Set(rows.flatMap(row => row.languages))].sort()) select.add(new Option(language,language));
      }
      render();
    } catch {
      if (load !== controller) return;
      status.textContent = 'Titles could not be loaded. ';
      const retry = set('button','','Try again');
      retry.type = 'button';
      retry.addEventListener('click',() => {status.textContent = 'Loading titles…'; fetchCatalogue();});
      status.append(retry);
    } finally {
      clearTimeout(timeout);
      if (load === controller) grid.removeAttribute('aria-busy');
    }
  }
  for (const [key,button] of [...tabButtons,...platformButtons]) button.hidden = !!key;
  fetchCatalogue();
})();
