{
// "More" shows only when the story is really cut short.
const s=document.querySelector('.story'),m=document.querySelector('.more');
if(s&&m){const p=s.querySelector('p'),fit=()=>{if(!s.classList.contains('open'))m.hidden=p.scrollHeight<=p.clientHeight+2};
fit();addEventListener('resize',fit);document.fonts&&document.fonts.ready.then(fit);
m.onclick=()=>{const o=s.classList.toggle('open');m.textContent=o?'Less':'More';m.setAttribute('aria-expanded',o)}}

// Trailer picture: if one is missing, try the next. YouTube answers a missing picture with a tiny grey one, 120 wide.
const t=document.querySelector('.tcard img');
if(t){const left=(t.dataset.next||'').split(' ').filter(Boolean),next=()=>{if(left.length){t.classList.remove('bad');t.removeAttribute('data-again');t.src=left.shift()}},look=()=>{if(t.naturalWidth<=120)next()};
t.addEventListener('error',next);t.addEventListener('load',look);if(t.complete&&t.src)look()}
}
