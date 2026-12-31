"""Three brand directions from the owner's reference, redrawn as clean vectors: icon + logo. Run: python make.py FONT_FOLDER"""
import os,sys,math
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.boundsPen import BoundsPen
D=os.path.dirname(os.path.abspath(__file__));I='/usr/share/fonts/opentype/inter/InterDisplay-Bold.otf'
def text(font,t,cap,x,y,c,track=0,dot=None): # cap height in units, baseline y
    f=TTFont(font);g=f.getGlyphSet();m=f.getBestCmap();b=BoundsPen(g);g[m[ord('F')]].draw(b);k=cap/b.bounds[3];o='';w=0
    for ch in t:
        n=m[ord(ch)];n=m.get(0x131,n) if dot and ch=='i' else n;p=SVGPathPen(g);g[n].draw(p);o+=f'<path fill="{c}" transform="translate({x+w:.1f} {y}) scale({k:.4f} {-k:.4f})" d="{p.getCommands()}"/>'
        if dot and ch=='i':
            q=BoundsPen(g);g[n].draw(q);r=(q.bounds[2]-q.bounds[0])*k*.64;o+=f'<circle cx="{x+w+(q.bounds[0]+q.bounds[2])*k/2:.1f}" cy="{y-cap+r*.72:.1f}" r="{r:.1f}" fill="{dot}"/>'
        w+=g[n].width*k+track
    return o,w
def cross(x0,y0,r0,x1,y1,r1):
    d=math.hypot(x1-x0,y1-y0);a=(r0*r0-r1*r1+d*d)/(2*d);h=math.sqrt(r0*r0-a*a);return x0+a*(x1-x0)/d+h*(y1-y0)/d,y0+a*(y1-y0)/d-h*(x1-x0)/d
def horizon(c,u,small=False):
    X,Y=cross(752,128,128,770,364,136);t=30 if small else 0
    arc=f'M-86 330 Q445 {136-t} 976 330 Q445 {206+t} -86 330 Z'
    s=('#8f8a83','#fffdf8','#a59f97') if c=='#ffffff' else ('#8d8579','#4b463f','#8d8579')
    return f'''<defs><linearGradient id="s{u}"><stop stop-color="{s[0]}" stop-opacity=".5"/><stop offset=".5" stop-color="{s[1]}"/><stop offset="1" stop-color="{s[2]}" stop-opacity=".5"/></linearGradient><mask id="c{u}" maskUnits="userSpaceOnUse" x="-200" y="-200" width="1500" height="1000"><rect x="-200" y="-200" width="1500" height="1000" fill="#fff"/><path d="{arc}" fill="#000" stroke="#000" stroke-width="{34 if small else 26}"/></mask></defs><g mask="url(#c{u})" fill="{c}"><path d="M0 500 L175 0 H305 L480 500 H366 L240 128 L114 500 Z"/><path fill-rule="evenodd" d="M526 0 H752 A128 128 0 0 1 {X:.1f} {Y:.1f} A136 136 0 0 1 770 500 H526 Z M636 94 H748 A38 38 0 0 1 748 170 H636 Z M636 274 H764 A66 66 0 0 1 764 406 H636 Z"/></g><path d="{arc}" fill="url(#s{u})"/>'''
def spot(c,u,small=False):
    B='#2f6bff';return f'<g fill="none" stroke="{c}" stroke-width="92"><circle cx="180" cy="320" r="134"/><path d="M314 140 V500"/><circle cx="600" cy="320" r="134"/><path d="M466 -70 V500"/></g><circle cx="600" cy="320" r="{50 if small else 44}" fill="{B}"/>'
def ribbon(c,u,small=False,red=True):
    lite=c=='#ffffff';g='#8c8c94' if lite else '#6b6b75';R=('#ff4766','#d3123b') if red else (c,c);W=100
    G=lambda i,x1,y1,x2,y2,a,b,m='':f'<linearGradient id="{i}{u}" gradientUnits="userSpaceOnUse" x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}"><stop stop-color="{a}"/>{m}<stop offset="1" stop-color="{b}"/></linearGradient>'
    S=lambda d,col,w=W,e='':f'<path d="{d}" fill="none" stroke="{col}" stroke-width="{w}" stroke-linejoin="round" stroke-linecap="round" {e}/>'
    rb='M58 500 C214 474 262 202 486 202 H704 C652 214 628 302 532 302 H492 C344 302 288 500 58 500 Z';mid=f'<stop offset=".42" stop-color="{g}"/><stop offset=".60" stop-color="{c}"/>'
    return f'''<defs>{G('l',215,50,130,270,g,c)}{G('r',215,50,392,450,c,c,mid)}{G('b',380,450,560,450,g,c)}{G('w',800,270,828,380,g,c)}{G('d',62,450,728,250,R[1],R[0])}<mask id="k{u}" maskUnits="userSpaceOnUse" x="-200" y="-200" width="1500" height="1000"><rect x="-200" y="-200" width="1500" height="1000" fill="#fff"/><path d="{rb}" fill="#000" stroke="#000" stroke-width="26" stroke-linejoin="round"/></mask></defs><g mask="url(#k{u})">{S('M392 450 H728',f'url(#b{u})')}{S('M728 450 A99 99 0 0 0 728 252',f'url(#w{u})')}{S('M62 450 L215 50',f'url(#l{u})')}{S('M215 50 L392 450',f'url(#r{u})')}{S('M520 190 V50 H716 A101 101 0 0 1 716 252 H560',c)}</g><path d="{rb}" fill="url(#d{u})"/>'''
K={'horizon':('Silver Horizon',horizon,(-86,0,976,500),I),'spot':('Blue Spotlight',spot,(0,-70,780,500),None),'ribbon':('Red Ribbon',ribbon,(12,0,828,500),I)}
def icon(k,light=False,small=False):
    n,f,(x0,y0,x1,y1),_=K[k];c='#111114' if light else '#ffffff';bg=('#ffffff','#eeeef2') if light else ('#1b1b20','#050506')
    w={'horizon':880,'spot':690,'ribbon':740}[k]*(1.06 if small else 1);s=w/(x1-x0);u=k[0]+('l' if light else 'd')+('s' if small else '')
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="1024" height="1024"><defs><linearGradient id="g{u}" x2="0" y2="1"><stop stop-color="{bg[0]}"/><stop offset="1" stop-color="{bg[1]}"/></linearGradient></defs><rect width="1024" height="1024" fill="url(#g{u})"/><g transform="translate({512-s*(x0+x1)/2:.1f} {512-s*(y0+y1)/2:.1f}) scale({s:.4f})">{f(c,u,small)}</g></svg>'
def logo(k,light=False):
    n,f,(x0,y0,x1,y1),font=K[k];c='#111114' if light else '#ffffff';u='L'+k[0]+('l' if light else 'd')
    if k=='spot':t,w=text(sys.argv[1]+'/outfit.ttf','flicks',535,930,500,c,4,'#2f6bff')
    else:t,w=text(I,'Flicks',500,{'horizon':1075,'ribbon':985}[k],500,c,-4)
    e={'horizon':1075,'ribbon':985,'spot':930}[k]+w
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{x0-20} -110 {e-x0+40:.0f} 640">{f(c,u)}{t}</svg>'
if __name__=='__main__':
    c=''
    for i,k in enumerate(K):
        for l in (0,1):
            t='light' if l else 'dark'
            open(f'{D}/{k}-icon-{t}.svg','w').write(icon(k,l));open(f'{D}/{k}-tab-{t}.svg','w').write(icon(k,l,True));open(f'{D}/{k}-logo-{t}.svg','w').write(logo(k,l))
        im=lambda t,z,v='icon':f'<img src="{k}-{v}-{t}.svg" width="{z}" height="{z}" style="border-radius:{z*.225:.1f}px">'
        c+=f'<section><h2>{i+1}. {K[k][0]}</h2><div class="r">{im("dark",270)}<img class="lg" src="{k}-logo-dark.svg"></div><div class="r s">{im("light",120)}{im("dark",60)}{im("light",60)}{im("dark",20,"tab")}{im("light",20,"tab")}<div class="w"><img src="{k}-logo-light.svg"></div></div></section>'
    open(f'{D}/board.html','w').write(f'<!doctype html><meta charset="utf-8"><title>ABFlicks brand directions</title><style>body{{margin:0;background:#0b0b0d;color:#f5f5f7;font:600 16px Inter,Arial,sans-serif;padding:44px 48px}}section{{padding-bottom:40px;margin-bottom:36px;border-bottom:1px solid #2a2a30}}section:last-child{{border:0;margin:0;padding:0}}h2{{font-size:22px;margin:0 0 22px}}.r{{display:flex;align-items:center;gap:56px}}.r>img:not(.lg){{box-shadow:0 0 0 1px #34343b}}.lg{{width:560px}}.s{{gap:24px;margin-top:26px}}.w{{margin-left:auto;background:#f4f4f6;border-radius:18px;padding:22px 30px}}.w img{{width:330px;display:block}}</style>{c}')
