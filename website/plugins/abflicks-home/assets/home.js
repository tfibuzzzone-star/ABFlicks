{
const $=i=>document.getElementById(i),root=document.documentElement.style,{home:HOME,find:FIND,pass:PASS}=document.currentScript.dataset,KEY='abflicks-home-list';

// If a resized poster fails, try the original once. If that fails too, the film's title shows instead.
const bad=i=>{const u=new URL(i.src);if(u.host=='i0.wp.com'&&!i.dataset.again){i.dataset.again=1;i.src='https:/'+u.pathname}else i.classList.add('bad')};
document.querySelectorAll('img').forEach(i=>i.complete&&!i.naturalWidth&&i.loading!='lazy'?bad(i):i.addEventListener('error',()=>bad(i)));

// Hero: artwork and page colour follow the swipe.
const tr=$('track');if(tr){const slides=[...tr.children],arts=[...$('arts').children],dots=[...$('dots').children],col=slides.map(s=>s.dataset.c.split(',').map(Number)),N=slides.length;
let cur=-1,tick=0;
const paint=()=>{tick=0;const x=Math.max(0,Math.min(N-1,tr.scrollLeft/tr.clientWidth)),a=Math.floor(x),b=Math.min(a+1,N-1),f=x-a;
 arts.forEach((e,i)=>e.style.opacity=i==a?1:i==b?f:0);
 const c=col[a].map((v,i)=>v+(col[b][i]-v)*f);root.setProperty('--tint',c.map(Math.round));root.setProperty('--deep',`rgb(${c.map(v=>Math.round(v*.42))})`);
 const n=Math.round(x);if(n!=cur){cur=n;dots.forEach((d,i)=>d.setAttribute('aria-current',i==n))}};
const to=i=>tr.scrollTo({left:((i+N)%N)*tr.clientWidth,behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'auto':'smooth'});
tr.addEventListener('scroll',()=>tick||(tick=requestAnimationFrame(paint)),{passive:true});addEventListener('resize',paint);paint();
dots.forEach((d,i)=>d.onclick=()=>to(i));$('prev').onclick=()=>to(cur-1);$('next').onclick=()=>to(cur+1);
tr.onkeydown=e=>{const d={ArrowRight:1,ArrowLeft:-1}[e.key];if(d){e.preventDefault();to(cur+d)}}}

// Search and My List. Values are set as text and properties, never as HTML.
const all=new Map();document.querySelectorAll('.film').forEach(e=>{const {l,t,m,i}=e.dataset;if(l&&!all.has(l))all.set(l,{l,t,m,i})});
const web=u=>/^https?:\/\//.test(u||'');
let mine=[];try{const v=JSON.parse(localStorage.getItem(KEY)||'[]');if(Array.isArray(v))mine=v.filter(x=>x&&web(x.l)&&typeof x.t=='string')}catch{}
// On the private link, film pages open in their new design too.
const go=u=>{if(!PASS)return u;const x=new URL(u,HOME);return x.host==new URL(HOME).host&&/^\/movies\/[^/]+\/$/.test(x.pathname)&&!x.search?x.origin+x.pathname+'?'+PASS+x.hash:u};
if(PASS)document.querySelectorAll('a[href]').forEach(a=>{const u=go(a.href);if(u!=a.href)a.href=u});
const el=(t,c,p={})=>{const e=document.createElement(t);if(c)e.className=c;return Object.assign(e,p)};
const icons=document.querySelector('.save').innerHTML;
const hit=f=>{const r=el('div','hit'),p=el('a','pic',{href:go(f.l),tabIndex:-1}),a=el('a','',{href:go(f.l)}),b=el('button','ic save',{innerHTML:icons});p.setAttribute('aria-hidden','true');
 if(web(f.i)){const g=el('img','',{alt:''});g.onerror=()=>bad(g);g.src=f.i;p.append(g)}
 a.append(el('b','',{textContent:f.t}),el('small','',{textContent:f.m||''}));b.setAttribute('aria-label',`Save ${f.t} to My List`);b.film=f;r.append(p,a,b);return r};
const filmOf=b=>b.film||all.get(b.closest('.film').dataset.l);
const sync=()=>document.querySelectorAll('.save').forEach(b=>b.setAttribute('aria-pressed',mine.some(x=>x.l==filmOf(b).l)));
const none=t=>el('p','none',{textContent:t});
let asked=0;
// Film pages hold few films, so their search also asks the site's full film list.
const wider=(q,r)=>{clearTimeout(asked);if(!FIND||q.length<2)return;asked=setTimeout(async()=>{try{const u=new URL(FIND);u.search=new URLSearchParams([...u.searchParams,['search',q],['type','post'],['subtype','tfbz_movie'],['per_page',12],['_fields','title,url']]);
 const x=await(await fetch(u)).json();if($('q').value.trim()!=q||!Array.isArray(x))return;const h=x.map(f=>{const t=el('textarea');t.innerHTML=f.title;const m=t.value.match(/^(.*?)\s*(?:\((\d{4})\))?$/);return{l:f.url,t:m?m[1]:t.value,m:m&&m[2]||'',i:''}}).filter(f=>web(f.l)&&!r.some(o=>o.l==f.l));
 if(h.length){$('hits').querySelector('.none')?.remove();const g=$('hits').querySelector('.go');h.forEach(f=>$('hits').insertBefore(hit(f),g));sync()}else{const n=$('hits').querySelector('.none');if(n)n.textContent='No film found.'}}catch{}},250)};
const find=()=>{const q=$('q').value.trim(),k=q.toLowerCase(),r=[...all.values()].filter(f=>(f.t+' '+f.m).toLowerCase().includes(k)).slice(0,q?30:8);
 $('hits').replaceChildren(...(r.length?r.map(hit):[none(FIND?(q?'Searching all films…':'Type a film name.'):'No film on this page matches.')]));
 if(q){const a=el('a','go',{href:HOME+'?s='+encodeURIComponent(q),textContent:'Search all of ABFlicks'});a.style.marginTop='16px';$('hits').append(a)}sync();wider(q,r)};
const list=()=>{$('saved').replaceChildren(...(mine.length?mine.map(hit):[none('Nothing saved yet. Tap + on a film to keep it here.')]));sync()};
document.addEventListener('click',e=>{const b=e.target.closest('.save');
 if(b){const f=filmOf(b);mine=mine.some(x=>x.l==f.l)?mine.filter(x=>x.l!=f.l):[f,...mine];try{localStorage.setItem(KEY,JSON.stringify(mine))}catch{}sync();return}
 if(e.target.closest('.opensearch')){find();$('dsearch').showModal();$('q').focus()}
 if(e.target.closest('.openlist')){list();$('dlist').showModal()}
 const d=e.target.closest('dialog');if(d&&(e.target==d||e.target.closest('.close')))d.close()});
$('q').oninput=find;$('q').onkeydown=e=>{if(e.key=='Enter'&&$('q').value.trim())location.href=HOME+'?s='+encodeURIComponent($('q').value.trim())};sync();

// Load the remaining posters as soon as the first screen is ready, so rows never swipe in blank.
const rest=()=>document.querySelectorAll('img[loading=lazy]').forEach(i=>i.loading='eager');
document.readyState=='complete'?rest():addEventListener('load',rest);

const hd=document.querySelector('header'),tabs=document.querySelectorAll('.pill a'),dates=$('dates');let last=scrollY;
const top=()=>{const y=Math.max(0,scrollY),r=dates&&dates.getBoundingClientRect(),on=!!r&&r.top<innerHeight*.4&&r.bottom>innerHeight*.55;
 hd.classList.toggle('on',y>60);document.body.classList.toggle('atop',y<40);if(Math.abs(y-last)>6){hd.classList.toggle('off',y>last&&y>120);last=y}
 document.body.classList.contains('fp')||tabs.forEach((t,i)=>(i==1)==on?t.setAttribute('aria-current','true'):t.removeAttribute('aria-current'))};
addEventListener('scroll',top,{passive:true});top();
// At the very end the page behind takes the footer's colour, so no strip of another colour shows below it.
const ft=document.querySelector('footer');if(ft)new IntersectionObserver(e=>document.documentElement.classList.toggle('end',e[0].isIntersecting)).observe(ft);

// Film page: back, share, and the trailer in a window over the page.
const bk=document.querySelector('.back');if(bk)bk.onclick=()=>history.length>1?history.back():location.href=bk.dataset.back;
const sh=document.querySelector('.share');if(sh&&navigator.share){sh.hidden=false;sh.onclick=()=>navigator.share({title:document.title,url:location.origin+location.pathname}).catch(()=>{})}
const dp=$('dplay');if(dp){const box=dp.querySelector('div');document.querySelectorAll('.tr').forEach(t=>t.onclick=e=>{if(e.metaKey||e.ctrlKey)return;e.preventDefault();dp.querySelector('a').href=t.href;
 const f=el('iframe','',{title:'Trailer',allow:'autoplay; encrypted-media; fullscreen; picture-in-picture',allowFullscreen:true,referrerPolicy:'strict-origin-when-cross-origin',src:'https://www.youtube-nocookie.com/embed/'+t.dataset.y+'?autoplay=1&playsinline=1&rel=0'});box.replaceChildren(f);dp.showModal()});dp.addEventListener('close',()=>box.replaceChildren())}

// New design only: show at once that a film is opening, and carry its poster across.
if(PASS||document.body.matches('.nx,.fp')){const FILM=PASS?'a[href*="abflicks_home=preview"]':'a[href]';const calm=()=>document.querySelectorAll('.going').forEach(a=>{a.classList.remove('going');const p=a.querySelector('.pic,img');if(p)p.style.viewTransitionName=''});
 document.addEventListener('click',e=>{const a=e.target.closest(FILM);if(!a||e.defaultPrevented||e.metaKey||e.ctrlKey||!/\/movies\/[^/?#]+\//.test(a.href))return;calm();a.classList.add('going');const p=a.querySelector('.pic,img');if(p){const k=document.querySelector('.key');if(k)k.style.viewTransitionName='none';p.style.viewTransitionName='film'}});addEventListener('pageshow',calm)}
}
