(()=>{
function start(){
 if(document.getElementById('abf-nav'))return;
 const nav=document.createElement('nav');
 nav.id='abf-nav';nav.setAttribute('aria-label','Mobile navigation');
 const tabs=[
 ['Home','/','M3 10L12 3 21 10V21H15V14H9V21H3Z'],
 ['Search','/?s=','M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6'],
 ['Movies','/movies/','M3 4h18v16H3ZM7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4'],
 ['Box Office','/box-office/','M3 20h18M5 16v-5M12 16V4M19 16V8'],
 ['Watchlist','/#dh-mywl','M5 3h14v18l-7-5-7 5Z']
 ];
 const visible=s=>Array.from(document.querySelectorAll(s)).find(e=>e.getClientRects().length);
 tabs.forEach(([name,url,path],i)=>{
  const a=document.createElement('a');a.href=url;
  a.innerHTML='<svg aria-hidden="true" viewBox="0 0 24 24"><path d="'+path+'"/></svg>'+name;
  if(i===1)a.onclick=e=>{
    e.preventDefault();
    const btn=visible('#tfbz-premium-nav .search-toggle,.tfbz-search-toggle');
    if(btn){btn.click();return}
    const dialog=document.createElement('dialog');
    dialog.style.cssText='margin:auto;padding:24px;background:#16161e;color:white;border:0;border-radius:16px;width:min(80vw,380px);box-sizing:border-box';
    dialog.innerHTML='<form action="/" method="get"><label>Search ABFlicks<input type="search" name="s" required style="display:block;width:100%;margin:15px 0;padding:12px;box-sizing:border-box"></label><button>Search</button> <button type="button">Cancel</button></form>';
    document.body.append(dialog);dialog.onclose=()=>dialog.remove();
    dialog.querySelector('[type=button]').onclick=()=>dialog.close();dialog.showModal();dialog.querySelector('input').focus();
  };
  if(i===4)a.onclick=e=>{
   const button=visible('.watchlist-link,.tfbz-desktop-watchlist');
   if(button && location.pathname==='/'){e.preventDefault();e.stopPropagation();button.click()}
  };
  nav.append(a);
 });
 document.body.append(nav);
 function mark(){
  const current=location.hash==='#dh-mywl'?4:new URLSearchParams(location.search).has('s')?1:tabs.findIndex(t=>t[1]===location.pathname);
  Array.from(nav.children).forEach((a,i)=>i===current?a.setAttribute('aria-current','page'):a.removeAttribute('aria-current'));
 }
 mark();window.addEventListener('hashchange',mark);
 function brand(){
  document.querySelectorAll('.tfbz-brand,.tfbz-desktop-brand,#tfbz-premium-nav .brand,.dr-brand,.publication-footer .wp-block-site-title a').forEach(a=>{
   if(!/tfibuzzzone/i.test(a.textContent.trim()))return;
   a.setAttribute('aria-label','ABFlicks home');
   if(a.closest('.publication-footer')){a.textContent='ABFlicks';return}
   const mark=a.querySelector('svg,.brand-icon');
   const part=document.createElement('span');part.className='abf-red';part.textContent='Flicks';
   const word=document.createElement("span");word.append("AB",part);a.replaceChildren(word);if(mark)a.prepend(mark);
  });
  document.querySelectorAll('.tfbz-breadcrumbs__link,.publication-footer p,#tfbz-nav-search-title,label[for=tfbz-search-input]').forEach(el=>{
   if(el.childElementCount===0 && /tfibuzzzone/i.test(el.textContent))el.textContent=el.textContent.replace(/tfibuzzzone/ig,'ABFlicks');
  });
  document.querySelectorAll('#tfbz-premium-nav,.tfbz-site-header,.tfbz-brand-band,.tfbz-nav2').forEach(el=>{
    if(['fixed','sticky'].includes(getComputedStyle(el).position))el.style.setProperty('translate','0 env(safe-area-inset-top, 0px)','important');
  });
 }
 brand();window.addEventListener('load',brand);setTimeout(brand,1200);
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start();
})();
