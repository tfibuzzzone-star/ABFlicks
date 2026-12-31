// Extras for the new homepage design. home.js does the rest.
{
// The browser's own bar takes the colour of the film on screen.
const bar=document.querySelector('meta[name=theme-color]'),root=document.documentElement;
const tone=()=>{const c=root.style.getPropertyValue('--deep');if(c&&bar.content!=c)bar.content=c};
document.getElementById('track').addEventListener('scroll',()=>requestAnimationFrame(tone),{passive:true});tone();
// Posters the server has not measured yet: read the shape here, so nothing is cut.
document.querySelectorAll('.pic[data-new] img').forEach(i=>{const f=()=>i.naturalWidth&&i.closest('.pic').style.setProperty('--r',(i.naturalWidth/i.naturalHeight).toFixed(3));i.complete?f():i.addEventListener('load',f)});
}
