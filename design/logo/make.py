"""Draws the ten ABFlicks logo designs as vectors: canvas artboards, separate SVG files and one overview page.
Run with fonttools and uharfbuzz installed: python make.py FONT_FOLDER"""
import json,os,sys,itertools
import uharfbuzz as hb
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.boundsPen import BoundsPen
H=os.path.dirname(os.path.abspath(__file__));FD=sys.argv[1]
K,W,R='#08080a','#f7f4ee','#ff3b52'
n=itertools.count(1);uid=lambda:f'g{next(n)}'
fonts={}
def word(f,t,w=None,h=None,track=0,sx=1,sy=1):
    """Outline of t, its inked box moved to 0,0 and scaled to width w or height h. Gives path, width, height."""
    if f not in fonts:
        b=open(f'{FD}/{f}.ttf','rb').read();fonts[f]=(TTFont(f'{FD}/{f}.ttf'),hb.Font(hb.Face(b)))
    tt,hf=fonts[f];gs=tt.getGlyphSet();u=tt['head'].unitsPerEm
    buf=hb.Buffer();buf.add_str(t);buf.guess_segment_properties();hb.shape(hf,buf,{'kern':True,'liga':track==0})
    def run(pen,s,ox,oy):
        x=0
        for i,p in zip(buf.glyph_infos,buf.glyph_positions):
            gs[tt.getGlyphName(i.codepoint)].draw(TransformPen(pen,(s*sx,0,0,-s*sy,ox+(x+p.x_offset)*s*sx,oy-p.y_offset*s*sy)));x+=p.x_advance+track*u
    bp=BoundsPen(gs);run(bp,1,0,0);x0,y0,x1,y1=bp.bounds
    s=w/(x1-x0) if w else h/(y1-y0)
    sp=SVGPathPen(gs,ntos=lambda v:f'{v:.1f}'.rstrip('0').rstrip('.'));run(sp,s,-x0*s,-y0*s)
    return sp.getCommands(),(x1-x0)*s,(y1-y0)*s
def P(d,fill,x=0,y=0,extra=''):return f'<path d="{d}" fill="{fill}" transform="translate({x:.1f} {y:.1f})"{extra}/>'
def lin(stops,x1=0,y1=0,x2=0,y2=1):
    i=uid();return i,f'<linearGradient id="{i}" x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}">'+''.join(f'<stop offset="{o}" stop-color="{c}" stop-opacity="{a}"/>' for o,c,a in stops)+'</linearGradient>'
def rad(stops,cx=.5,cy=.5,r=.5):
    i=uid();return i,f'<radialGradient id="{i}" cx="{cx}" cy="{cy}" r="{r}">'+''.join(f'<stop offset="{o}" stop-color="{c}" stop-opacity="{a}"/>' for o,c,a in stops)+'</radialGradient>'
FOIL=[(0,'#fff3c9',1),(.28,'#e9bf62',1),(.5,'#a8721f',1),(.56,'#f6dc95',1),(1,'#b57f2b',1)]
DEEP=[(0,'#a3721f',1),(.5,'#6d4608',1),(.56,'#b98429',1),(1,'#7a500f',1)]
def ground(inner,mid,outer,cy=.45):
    i,d=rad([(0,inner,1),(.55,mid,1),(1,outer,1)],.5,cy,.75);return f'<defs>{d}</defs><rect width="1200" height="520" fill="url(#{i})"/>'
def lock(mark,mw,d,ww,wh,fill,W_,H_,gap=44):
    """mark beside wordmark, centred in a W_ by H_ box"""
    x=(W_-mw-gap-ww)/2;return f'<g transform="translate({x:.1f} {(H_-mw)/2:.1f}) scale({mw/200})">{mark}</g>'+P(d,fill,x+mw+gap,(H_-wh)/2)
def svg(vw,vh,inner,w,h,label=''):
    r=f'role="img" aria-label="{label}"' if label else 'aria-hidden="true"'
    return f'<svg {r} xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {vw} {vh}" width="{w}" height="{h}" style="display:block;flex:none">{inner}</svg>'
# ---- 1 The Cut
def cutp(f,t,w,fill,shift,edge,sy=1.35):
    d,ww,h=word(f,t,w=w,sy=sy);a,b=uid(),uid();m=h*.6;s=h*.07
    top=f'M-60 -40 H{ww+90:.0f} V{m-s:.1f} L-60 {m+s:.1f} Z';bot=f'M-60 {m+s+h*.05:.1f} L{ww+90:.0f} {m-s+h*.05:.1f} V{h+40:.0f} H-60 Z'
    return f'<defs><clipPath id="{a}"><path d="{top}"/></clipPath><clipPath id="{b}"><path d="{bot}"/></clipPath></defs><g clip-path="url(#{a})">{P(d,fill)}</g><g transform="translate({shift} 0)"><g clip-path="url(#{b})">{P(d,edge)}</g></g>',ww+shift,h
def d1():
    def mk(w,c,e,X,Y):g,ww,h=cutp('arx','ABFLICKS',w,c,w*.012,e);return f'<g transform="translate({(X-ww)/2:.1f} {(Y-h)/2:.1f})">{g}</g>'
    def ic(c,e):g,ww,h=cutp('arx','A',164,c,9,e);return f'<g transform="translate({(200-ww)/2:.1f} {(200-h)/2:.1f})">{g}</g>'
    return ground('#1b1b20','#0d0d10',K)+mk(900,W,R,1200,520),mk(440,K,'#d8213a',600,280),(K,ic(W,R)),(ic(W,R),ic(K,'#d8213a'))
# ---- 2 Premiere
def lam(c,sw,beam=True,gold='#ffd98a'):
    i,g=lin([(0,gold,.95),(1,gold,.0)]);b=f'<defs>{g}</defs><path d="M100 34 L156 184 H44 Z" fill="url(#{i})"/>' if beam else ''
    return b+f'<path d="M26 180 L100 20 L174 180" fill="none" stroke="{c}" stroke-width="{sw}" stroke-linejoin="miter" stroke-miterlimit="8"/>'
def d2():
    def mk(c,h,X,Y,gold):
        d,ww,wh=word('mont','BFLICKS',h=h,track=.2);s=h/160;aw=160*s;gap=h*.32;x=(X-aw-gap-ww)/2;y=(Y-h)/2
        return f'<g transform="translate({x-20*s:.1f} {y-20*s:.1f}) scale({s:.4f})">{lam(c,13.5,True,gold)}</g>'+P(d,c,x+aw+gap,y)
    return ground('#2a2117','#120f0c','#070605',.4)+mk(W,120,1200,520,'#ffce73'),mk('#15120e',58,600,280,'#d99a2b'),('#0b0907',lam(W,14)),None
# ---- 3 Couture
def d3():
    d,w,h=word('bodoni','ABFlicks',w=850);l,lw,lh=word('bodoni','ABFlicks',w=430);a,aw,ah=word('bodoni','A',h=150);b,bw,bh=word('bodoni','B',h=150)
    x=(200-aw-bw+26)/2
    ic=lambda c:P(a,c,x,25)+P(b,c,x+aw-26,25)
    return ground('#b3122c','#7d0a1d','#42040f')+P(d,'#fff4e6',(1200-w)/2,(520-h)/2),P(l,'#9c0f26',(600-lw)/2,(280-lh)/2),('#8f0c22',f'<g transform="translate(100 100) scale(.74) translate(-100 -100)">{ic("#fff4e6")}</g>'),None
# ---- 4 Title Card
def d4():
    i,g=lin(FOIL);j,g2=lin(DEEP);d,w,h=word('league','ABFLICKS',h=330,sy=1.75,track=.012);l,lw,lh=word('league','ABFLICKS',h=176,sy=1.75,track=.012);a,aw,ah=word('league','AB',h=164,sy=1.35)
    k,g3=lin(FOIL)
    return ground('#241a10','#100c08','#050403')+f'<defs>{g}</defs>'+P(d,f'url(#{i})',(1200-w)/2,95),f'<defs>{g2}</defs>'+P(l,f'url(#{j})',(600-lw)/2,52),('#0c0906',f'<defs>{g3}</defs>'+P(a,f'url(#{k})',(200-aw)/2,18)),None
# ---- 5 Golden Facet
def facet(t):
    p=[('M100 14 L20 184 L48 184 L100 72 Z',t[0]),('M100 72 L48 184 L76 184 L100 130 Z',t[2]),('M100 14 L180 184 L152 184 L100 72 Z',t[1]),('M100 72 L152 184 L124 184 L100 130 Z',t[3])]
    return ''.join(f'<path d="{d}" fill="{c}" stroke="{c}" stroke-width=".6"/>' for d,c in p)
def d5():
    G=('#ffe7a6','#c98f35','#e3b153','#7d5213');L=('#c08a2d','#7d5213','#a06d1c','#54360a')
    d,w,h=word('cin','ABFLICKS',h=92,track=.07);l,lw,lh=word('cin','ABFLICKS',h=46,track=.07);hal,g=rad([(0,'#f0b64f',.28),(1,'#f0b64f',0)])
    x=(1200-w)/2
    return ground('#16233a','#0b1322','#050910')+f'<defs>{g}</defs><circle cx="600" cy="185" r="260" fill="url(#{hal})"/><g transform="translate(485 48) scale(1.15)">{facet(G)}</g>'+P(d,'#f6ead0',x,345),lock(facet(L),104,l,lw,lh,'#0e1727',600,280,26),('#0b1322',facet(G)),None
# ---- 6 Play A
def playa(c,h):return f'<path d="M100 30 L178 168 H127 L100 138 L73 168 H22 Z" fill="{c}" stroke="{c}" stroke-width="24" stroke-linejoin="round"/><path d="M87 76 V120 L124 98 Z" fill="{h}" stroke="{h}" stroke-width="8" stroke-linejoin="round"/>'
def d6():
    i,g=lin([(0,'#ffffff',1),(1,'#ffd9d6',1)]);d,w,h=word('outfit','ABFlicks',h=122,track=-.015);l,lw,lh=word('outfit','ABFlicks',h=58,track=-.015)
    return ground('#ff5a62','#f0283f','#a90d2a')+f'<defs>{g}</defs>'+lock(playa(f'url(#{i})','#d3142f'),230,d,w,h,W,1200,520,42),lock(playa('#e0223a',W),92,l,lw,lh,K,600,280,20),('#ee2a40',playa(W,'#d3142f')),None
# ---- 7 One Line
def mono(c1,c2,c3):
    i,g=lin([(0,c1,1),(1,c2,1)],0,0,1,1);s,g2=lin([(0,c3,.75),(1,c3,0)],1,0,0,0)
    return f'<defs>{g}{g2}</defs><g fill="none" stroke-width="22" stroke-linejoin="round" stroke-linecap="round"><path d="M92 32 H122 A34.5 34.5 0 0 1 122 101" stroke="{c1}"/><path d="M59 101 H132 A34.5 34.5 0 0 1 132 170 H92" stroke="{c2}" stroke-linecap="butt"/></g><path d="M103 90 h24 v22 h-24 z" fill="url(#{s})" transform="translate(230 0) scale(-1 1)"/><path d="M92 170 V32 L20 170" fill="none" stroke="{c1}" stroke-width="22" stroke-linejoin="round" stroke-linecap="round"/>'
def d7():
    d,w,h=word('sora','ABFLICKS',h=88,track=.02);l,lw,lh=word('sora','ABFLICKS',h=42,track=.02)
    return ground('#2a2f8f','#171a5c','#0a0b2e')+lock(mono('#fff6ec','#ff8f5a','#0a0b2e'),240,d,w,h,'#fff6ec',1200,520,30),lock(mono('#171a5c','#e2571c','#000000'),100,l,lw,lh,'#171a5c',600,280,14),('#1b1f6b',mono('#fff6ec','#ff8f5a','#0a0b2e')),None
# ---- 8 Eclipse
def ecl(glow=True,ink=W,bg='#050507',ring=None):
    a,g=rad([(0,'#ffffff',1),(.25,'#ffd9a0',.9),(1,'#ff5a2a',0)]);b,g2=lin([(0,'#7a2b14',.25),(.55,'#ff7a3c',1),(1,'#fff1d6',1)],0,0,1,1);h,g3=rad([(.68,'#ff5a2a',.0),(.70,'#ff6a30',.55),(1,'#ff5a2a',0)])
    rr=f'<circle cx="100" cy="100" r="100" fill="url(#{h})"/>' if glow else ''
    sp=f'<circle cx="150" cy="150" r="34" fill="url(#{a})"/>' if glow else ''
    return f'<defs>{g}{g2}{g3}</defs>{rr}{sp}<circle cx="100" cy="100" r="70" fill="{bg}" stroke="{ring or f"url(#{b})"}" stroke-width="5"/><path d="M66 136 L100 60 L134 136" fill="none" stroke="{ink}" stroke-width="10" stroke-miterlimit="8"/>'
def d8():
    d,w,h=word('jost','ABFLICKS',h=62,track=.34);l,lw,lh=word('jost','ABFLICKS',h=34,track=.28)
    return ground('#190d0c','#0a0607','#030304')+f'<g transform="translate(450 32) scale(1.5)">{ecl()}</g>'+P(d,W,(1200-w)/2,378),lock(ecl(False,'#fff','#17110f','#e2571c'),130,l,lw,lh,'#17110f',600,280,14),('#050507',ecl()),None
# ---- 9 First Letter
def d9():
    i,g=lin(FOIL);j,g2=lin(DEEP);k,g3=lin(FOIL)
    a,aw,ah=word('tel','అ',w=300);t,tw,th=word('tel','ఏబీఫ్లిక్స్',h=62);d,w,h=word('bodr','ABFlicks',w=470);s,sw,sh=word('tel','అ',w=122);l,lw,lh=word('bodr','ABFlicks',w=270);c,cw,ch=word('tel','అ',w=158)
    x=(1200-aw-70-w)/2;q=(600-sw-34-lw)/2
    return ground('#5c0f33','#33071d','#14020b')+f'<defs>{g}</defs>'+P(a,f'url(#{i})',x,(520-ah)/2)+P(d,'#fbeedd',x+aw+70,260-h/2-34)+P(t,'#e5bd6b',x+aw+72,260+h/2+4),f'<defs>{g2}</defs>'+P(s,f'url(#{j})',q,(280-sh)/2)+P(l,'#33071d',q+sw+34,(280-lh)/2),('#3d0922',f'<defs>{g3}</defs>'+P(c,f'url(#{k})',(200-cw)/2,(200-ch)/2)),None
# ---- 10 Scope
def scope(t,w,h,bar,c,sq=False):
    """letters fill a cinema-shaped bar from edge to edge"""
    d,ww,wh=word('big',t,w=w*.955);return f'<rect width="{w}" height="{h}" fill="{bar}"/><g transform="translate({w*.0225:.1f} {h*.06:.1f}) scale(1 {h*.88/wh:.4f})"><path d="{d}" fill="{c}"/></g>'
def d10():
    g=lambda X,Y,w,b,c:f'<g transform="translate({(X-w)/2} {(Y-w/2.39)/2:.1f})">{scope("ABFLICKS",w,w/2.39,b,c)}</g>'
    return ground('#e9e4d9','#dcd5c6','#b9b09d')+g(1200,520,860,'#0a0a0c','#f1ece1'),g(600,280,430,'#d8182f','#fff8ee'),('#f1ece1',f'<g transform="translate(14 14)">{scope("AB",172,172,"#0a0a0c","#f1ece1")}</g>'),None
D=[('PlayA','Play A',d6),('Cut','The Cut',d1),('Facet','Golden Facet',d5),('OneLine','One Line',d7),('Eclipse','Eclipse',d8),('Premiere','Premiere',d2),('Couture','Couture',d3),('TitleCard','Title Card',d4),('FirstLetter','First Letter',d9),('Scope','Scope',d10)]
boards={};order=[];allb=''
for k,(f,name,fn) in enumerate(D):
    hero,light,(bg,ic),_=fn()
    lab=K if fn is d10 else W
    tile=lambda s:f'<div style="width:{s}px;height:{s}px;border-radius:{round(s*.225)}px;background:{bg};display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 1px rgba(255,255,255,.16)">{svg(200,200,ic,round(s*.74),round(s*.74))}</div>'
    b=f'''<div style="width:1200px;height:800px;box-sizing:border-box;background:{K};font-family:Inter,Helvetica,Arial,sans-serif">
<div style="position:relative;height:520px">{svg(1200,520,hero,1200,520,'ABFlicks logo, '+name)}
<h2 style="position:absolute;left:36px;top:30px;margin:0;font-size:24px;line-height:1.3;font-weight:600;color:{lab}">{k+1}. {name}</h2></div>
<div style="display:grid;grid-template-columns:600px 600px;height:280px">
<div style="background:#17171b;display:flex;align-items:center;justify-content:center;gap:44px">{tile(168)}{tile(88)}{tile(48)}{tile(28)}</div>
<div style="background:#fbfaf7">{svg(600,280,light,600,280)}</div>
</div>
</div>'''
    fl=('Main' if k==0 else f)+'.dc.html';order.append(fl);allb+=b
    open(f'{H}/project/{fl}','w').write(f'''<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{name}</title>
<script src="./support.js"></script>
</head>
<body>
<x-dc>
<helmet>
<style>
body{{margin:0}}
</style>
</helmet>
{b}
</x-dc>
<script type="text/x-dc" data-dc-script data-props='{{"$preview":{{"width":1200,"height":800}}}}'>
class Component extends DCLogic {{
renderVals() {{
return {{}};
}}
}}
</script>
</body>
</html>
''')
    nn=f'{H}/svg/{k+1:02d}-{f.lower()}'
    open(nn+'-main.svg','w').write(svg(1200,520,hero,1200,520));open(nn+'-light.svg','w').write(svg(600,280,light,600,280));open(nn+'-icon.svg','w').write(svg(200,200,f'<rect width="200" height="200" fill="{bg}"/><g transform="translate(26 26) scale(.74)">{ic}</g>',512,512))
    boards[fl]={'x':(k%2)*1280,'y':(k//2)*920,'w':1200,'h':800,'title':f'{k+1}. {name}'}
json.dump({'v':3,'createdOnFiles':{'v':1,'at':'2026-12-23T15:40:00Z'},'title':'ABFlicks logo: 10 designs','launch':{'view':'canvas'},'pages':[],'boards':boards,'order':order,'notes':{},'designSystems':[]},open(f'{H}/project/canvas.json','w'),indent=1)
open(f'{H}/overview.html','w').write(f'<!doctype html><meta charset="utf-8"><body style="margin:0;background:#000"><div style="display:grid;grid-template-columns:1200px 1200px;gap:24px;padding:24px;width:2424px">{allb}</div>')
