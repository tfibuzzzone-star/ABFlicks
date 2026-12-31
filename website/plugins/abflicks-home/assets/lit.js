// Picture effects for the homepage: depth, light and film grain on the big picture, and poster colours behind the rows.
// An extra only. Without it, or on a phone that cannot keep up, the page looks and works as before.
{
const hero=document.getElementById('hero'),track=document.getElementById('track'),arts=document.getElementById('arts'),still=matchMedia('(prefers-reduced-motion:reduce)'),clamp=(v,a,b)=>Math.min(b,Math.max(a,v));

// The strongest colour in a poster, read from a tiny copy of it. Greys, near-black and near-white have none to give.
const strong=src=>new Promise(ok=>{if(!src||navigator.connection?.saveData)return ok('');const u=new URL(src);if(/^i\d\.wp\.com$/.test(u.host))u.searchParams.set('w',32);const i=new Image;i.crossOrigin='anonymous';i.onerror=()=>ok('');
 i.onload=()=>{try{const c=document.createElement('canvas');c.width=16;c.height=24;const x=c.getContext('2d',{willReadFrequently:true});x.drawImage(i,0,0,16,24);const d=x.getImageData(0,0,16,24).data,bin=Array.from({length:12},()=>[0,0,0,0]);
  for(let k=0;k<d.length;k+=4){const r=d[k],g=d[k+1],b=d[k+2],M=Math.max(r,g,b),C=M-Math.min(r,g,b);if(C<28||M<40)continue;const h=M==r?((g-b)/C+6)%6:M==g?(b-r)/C+2:(r-g)/C+4,e=bin[Math.floor(h*2)%12],w=C*C/M;e[0]+=w;e[1]+=r*w;e[2]+=g*w;e[3]+=b*w}
  const t=bin.sort((a,b)=>b[0]-a[0])[0];if(!t[0])return ok('');const v=[t[1],t[2],t[3]].map(n=>n/t[0]),m=Math.max(...v);ok(v.map(n=>Math.round(n*170/m)).join())}catch{ok('')}};i.src=u});

// Rows: each poster's own colour glows softly behind it, and follows the swipe.
const glow=row=>{const s=row.parentElement,kids=[...row.children],cols=kids.map(()=>'44,44,50');let due=0,near=false,read=false;
 const paint=()=>{due=0;if(!near)return;const w=row.clientWidth,x=row.scrollLeft,out=[];kids.forEach((e,i)=>{const at=(e.offsetLeft-row.offsetLeft+e.offsetWidth/2-x)/w*100;if(at>-40&&at<140)out.push(`rgb(${cols[i]}) ${at.toFixed(1)}%`)});if(out.length>1)s.style.setProperty('--glow',`linear-gradient(90deg,${out})`)};
 const ask=()=>due||(due=requestAnimationFrame(paint));
 const look=()=>{read=true;Promise.all(kids.map(async(e,i)=>{const p=e.querySelector('.pic img'),c=p&&await strong(p.src);if(c)cols[i]=c})).then(()=>{ask();s.classList.add('gl')})};
 row.addEventListener('scroll',ask,{passive:true});addEventListener('resize',ask);new IntersectionObserver(e=>{near=e[e.length-1].isIntersecting;if(near&&!read)look();ask()},{rootMargin:'300px'}).observe(row)};

const VS='attribute vec2 p;varying vec2 v;void main(){v=vec2(p.x+1.,1.-p.y)*.5;gl_Position=vec4(p,0,1);}';
const FS=`precision highp float;varying vec2 v;uniform sampler2D A,B,Da,Db;uniform vec4 Ca,Cb;uniform vec2 move,lamp,px;uniform float mixAB,seed;
float hash(vec2 q){vec3 r=fract(vec3(q.xyx)*.1031);r+=dot(r,r.yzx+33.33);return fract((r.x+r.y)*r.z);}
vec3 shot(sampler2D pic,sampler2D dep,vec4 c){
 vec2 uv=c.xy+((v-.5)*.97+.5)*c.zw,o=uv;
 for(int i=0;i<6;i++)o=uv-move*c.zw*(texture2D(dep,o).r-.5);
 vec2 e=vec2(.012,0.);float d=texture2D(dep,o).r;
 vec2 n=vec2(texture2D(dep,o-e.xy).r-texture2D(dep,o+e.xy).r,texture2D(dep,o-e.yx).r-texture2D(dep,o+e.yx).r);
 vec2 to=lamp-v;float far=length(to*vec2(px.x/px.y,1.)),fall=exp(-far*far*5.),rim=max(0.,dot(n,to/max(far,.05)));
 vec3 col=texture2D(pic,o).rgb;
 return col*(1.+(.10*d+.5*rim)*fall*smoothstep(.75,.4,v.y)*smoothstep(.04,.2,v.y));}
void main(){vec3 c=shot(A,Da,Ca);if(mixAB>.001)c=mix(c,shot(B,Db,Cb),mixAB);
 float g=hash(floor(v*px)+seed)-.5,l=dot(c,vec3(.3,.6,.1));
 gl_FragColor=vec4(c+g*.05*(1.-abs(l*2.-1.)*.6),1.);}`;

const start=async()=>{
 const imgs=[...arts.querySelectorAll('img')],n=imgs.length,cv=document.createElement('canvas');
 cv.className='lit';cv.setAttribute('aria-hidden','true');
 const gl=cv.getContext('webgl',{alpha:false,antialias:false,depth:false,powerPreference:'low-power',failIfMajorPerformanceCaveat:true});if(!gl||!n)return;
 const load=u=>new Promise((ok,no)=>{const i=new Image;i.onload=()=>ok(i);i.onerror=no;i.src=u});
 const deps=await Promise.all(imgs.map(i=>load(i.src.replace(/hero-([\w-]+)\.webp/,'depth-$1.jpg'))));await Promise.all(imgs.map(i=>i.decode()));
 const sh=(t,s)=>{const o=gl.createShader(t);gl.shaderSource(o,s);gl.compileShader(o);return o},pr=gl.createProgram();
 gl.attachShader(pr,sh(gl.VERTEX_SHADER,VS));gl.attachShader(pr,sh(gl.FRAGMENT_SHADER,FS));gl.linkProgram(pr);if(!gl.getProgramParameter(pr,gl.LINK_STATUS))return;gl.useProgram(pr);
 gl.bindBuffer(gl.ARRAY_BUFFER,gl.createBuffer());gl.bufferData(gl.ARRAY_BUFFER,new Float32Array([-1,-1,3,-1,-1,3]),gl.STATIC_DRAW);const at=gl.getAttribLocation(pr,'p');gl.enableVertexAttribArray(at);gl.vertexAttribPointer(at,2,gl.FLOAT,false,0,0);
 const U={};for(const k of ['A','B','Da','Db','Ca','Cb','move','lamp','px','mixAB','seed'])U[k]=gl.getUniformLocation(pr,k);
 const tex=i=>{const t=gl.createTexture();gl.bindTexture(gl.TEXTURE_2D,t);for(const [k,v] of [[gl.TEXTURE_WRAP_S,gl.CLAMP_TO_EDGE],[gl.TEXTURE_WRAP_T,gl.CLAMP_TO_EDGE],[gl.TEXTURE_MIN_FILTER,gl.LINEAR],[gl.TEXTURE_MAG_FILTER,gl.LINEAR]])gl.texParameteri(gl.TEXTURE_2D,k,v);gl.texImage2D(gl.TEXTURE_2D,0,gl.RGB,gl.RGB,gl.UNSIGNED_BYTE,i);return t};
 const T=imgs.map(tex),D=deps.map(tex);['A','B','Da','Db'].forEach((k,i)=>gl.uniform1i(U[k],i));
 let W=0,H=0,q=1,crop=[],x=0,raf=0,seen=true,dead=false,until=0,pace=0,phase=0,last=0,slow=0,count=0,mx=0,my=0,tx=0,ty=0,sy=0;
 const size=()=>{const w=cv.clientWidth,h=cv.clientHeight;if(!w||!h)return;const r=Math.min(devicePixelRatio||1,2,Math.sqrt(2.2e6/(w*h)))*q;W=cv.width=Math.round(w*r);H=cv.height=Math.round(h*r);gl.viewport(0,0,W,H);
  // The same crop as the plain picture, so nothing jumps when this takes over.
  crop=imgs.map(i=>{const iw=i.naturalWidth,ih=i.naturalHeight,s=Math.max(w/iw,h/ih),[px,py]=getComputedStyle(i).objectPosition.split(' ').map(v=>parseFloat(v)/100),a=w/(iw*s),b=h/(ih*s);return[(1-a)*px,(1-b)*py,a,b]})};
 const draw=()=>{const a=clamp(Math.floor(x),0,n-1),b=Math.min(a+1,n-1),f=clamp(x-a,0,1);
  [T[a],T[b],D[a],D[b]].forEach((t,i)=>{gl.activeTexture(gl.TEXTURE0+i);gl.bindTexture(gl.TEXTURE_2D,t)});gl.uniform4fv(U.Ca,crop[a]);gl.uniform4fv(U.Cb,crop[b]);
  const dx=mx+Math.sin(phase*.9)*.55,dy=my+Math.sin(phase*.6)*.3;gl.uniform2f(U.move,dx*.024,dy*.012+sy*.02);gl.uniform2f(U.lamp,.5+dx*.42,.26+dy*.2);gl.uniform2f(U.px,W,H);gl.uniform1f(U.mixAB,b==a?0:f);gl.uniform1f(U.seed,Math.floor(phase*12)%61*17);gl.drawArrays(gl.TRIANGLES,0,3)};
 const stop=()=>{if(dead)return;dead=true;cancelAnimationFrame(raf);arts.classList.remove('under');cv.remove();gl.getExtension('WEBGL_lose_context')?.loseContext()};
 const tick=t=>{raf=0;if(dead||!seen||document.hidden)return;
  if(document.querySelector('dialog[open],#hello')){last=0;until=t+4500;setTimeout(go,300);return}
  if(last&&t-last<14){raf=requestAnimationFrame(tick);return} // 60 a second is enough, also on faster screens.
  const dt=last?t-last:16;last=t;
  // Too slow: draw fewer dots. Still too slow: go back to the plain picture.
  if(dt<400){slow+=dt;if(++count==45){if(slow/45>45){q*=.7;if(q<.45)return stop();size()}slow=count=0}}
  const s=Math.min(dt,50)/1000;pace+=((t<until?1:0)-pace)*Math.min(1,s*2);phase+=s*pace;mx+=(tx-mx)*Math.min(1,s*5);my+=(ty-my)*Math.min(1,s*5);
  draw();
  // At rest nothing is drawn, so a page left open uses no battery for this.
  if(pace>.02||t<until||Math.abs(tx-mx)+Math.abs(ty-my)>.002)raf=requestAnimationFrame(tick);else last=0};
 const go=()=>raf||dead||(raf=requestAnimationFrame(tick)),wake=()=>{until=performance.now()+4500;go()};
 const place=()=>{x=track.scrollLeft/(track.clientWidth||1)};
 arts.after(cv);size();if(!crop.length)return cv.remove();place();draw();if(gl.getError())return cv.remove();
 requestAnimationFrame(()=>cv.classList.add('in'));setTimeout(()=>dead||arts.classList.add('under'),700);
 cv.addEventListener('webglcontextlost',stop);still.addEventListener('change',()=>still.matches&&stop());
 track.addEventListener('scroll',()=>{place();wake()},{passive:true});
 addEventListener('scroll',()=>{sy=clamp(scrollY/hero.offsetHeight,0,1);if(seen)wake()},{passive:true});
 if(matchMedia('(hover:hover)').matches){hero.addEventListener('pointermove',e=>{const r=hero.getBoundingClientRect();tx=(e.clientX-r.left)/r.width*2-1;ty=(e.clientY-r.top)/r.height*2-1;wake()},{passive:true});hero.addEventListener('pointerleave',()=>{tx=ty=0;go()})}
 new ResizeObserver(()=>{if(!dead){size();place();draw()}}).observe(cv);
 new IntersectionObserver(e=>{seen=e[e.length-1].isIntersecting;if(seen)wake()}).observe(hero);
 document.addEventListener('visibilitychange',()=>{last=0;document.hidden||wake()});wake()};

const begin=()=>{document.querySelectorAll('.row').forEach(r=>r.querySelector('.po .pic')&&glow(r));
 const weak=still.matches||navigator.connection?.saveData||navigator.deviceMemory<3||navigator.hardwareConcurrency<4;
 if(!weak&&hero&&track&&arts)start().catch(()=>{})};
const idle=()=>(self.requestIdleCallback||(f=>setTimeout(f,200)))(begin,{timeout:1500});
document.readyState=='complete'?idle():addEventListener('load',idle);
}
