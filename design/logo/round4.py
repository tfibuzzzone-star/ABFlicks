"""Fourth round: whole name in one storybook hand, white, with an opening-screen scene. Run after round3.py: python round4.py FONT_FOLDER"""
import os
_s=open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'round3.py')).read()
exec(_s[:_s.index("idx=json.load")])
def tale(f,width,c='#fff',sy=1):
    d,w,h=word(f,'ABFlicks',w=width,sy=sy);u=w/100;y=h+u*5
    o=P(d,'#fff')
    # a comet leaves under the A, sweeps below the name, curls up past the s and ends in a star
    o+=f'<path d="M{u*4:.1f} {y+u*3:.1f} C{u*34:.1f} {y-u*1.5:.1f} {u*70:.1f} {y+u*9:.1f} {u*101:.1f} {y-u*2:.1f} C{u*112:.1f} {y-u*5.9:.1f} {u*113:.1f} {y-u*19:.1f} {u*107:.1f} {y-u*27:.1f} C{u*110.5:.1f} {y-u*18:.1f} {u*109:.1f} {y-u*7.65:.1f} {u*100:.1f} {y-u*4.4:.1f} C{u*70:.1f} {y+u*6.4:.1f} {u*34:.1f} {y-u*2.6:.1f} {u*4:.1f} {y+u*3:.1f} Z" fill="#fff"/>'
    o+=star(round(u*106.4,1),round(y-u*30,1),round(u*4.6,1))+star(round(u*112.5,1),round(y-u*35,1),round(u*1.8,1))+star(round(u*100,1),round(y-u*36.5,1),round(u*1.4,1))
    return o.replace('#fff',c),w*1.15,y+u*6
def palm(x,y,s,m=1):
    fr=''.join(f'<path d="M0 0 Q{34*math.cos(a):.0f} {34*math.sin(a)-16:.0f} {62*math.cos(a):.0f} {62*math.sin(a)+14:.0f} Q{30*math.cos(a):.0f} {30*math.sin(a)-4:.0f} 0 5 Z"/>' for a in(math.radians(v) for v in(-172,-140,-105,-70,-38,-8,18,162)))
    return f'<g transform="translate({x} {y}) scale({s*m} {s})"><path d="M-6 0 Q-16 -80 6 -150 L12 -148 Q-4 -80 8 0 Z"/><g transform="translate(8 -150)">{fr}</g></g>'
def scene(top,mid,low,hill,near,logo):
    a,g1=lin([(0,top,1),(.55,mid,1),(1,low,1)]);m,g2=rad([(0,'#fff6d8',.55),(1,'#fff6d8',0)]);b,g3=lin([(0,'#fff1c4',0),(1,'#fff1c4',.42)]);w,g4=lin([(0,'#ffe7a0',1),(1,'#ffb347',1)])
    rn=random.Random(top);pts=[(rn.randint(10,1190),rn.randint(12,430)) for _ in range(130)]
    st=''.join(star(x,y,round(rn.uniform(1.6,6),1),round(rn.uniform(.35,.9),2)) for x,y in pts if not(250<x<965 and 45<y<315) and not(x<230 and y<75) and not(1025<x<1145 and 155<y<275))
    bulbs=''.join(f'<circle cx="{x}" cy="{y}" r="2.6" fill="#fff3c0"/>' for y in(588,622) for x in range(532,672,12))
    win=''.join(f'<rect x="{x}" y="640" width="20" height="44" rx="10" fill="url(#{w})"/>' for x in(484,518,664,698))
    hall=f'<g fill="{near}"><rect x="460" y="606" width="280" height="110"/><rect x="516" y="560" width="168" height="156"/><path d="M548 560 V530 Q600 488 652 530 V560 Z"/><rect x="594" y="470" width="12" height="40"/><rect x="452" y="598" width="296" height="12" rx="4"/></g><rect x="526" y="582" width="148" height="46" rx="5" fill="#d8223c"/>{bulbs}<path d="M592 594 V616 L612 605 Z" fill="#fff"/>{win}<rect x="566" y="642" width="68" height="60" rx="6" fill="url(#{w})"/><path d="M600 642 V702" stroke="{near}" stroke-width="4"/>'
    return f'<defs>{g1}{g2}{g3}{g4}</defs><rect width="1200" height="700" fill="url(#{a})"/><circle cx="1085" cy="215" r="150" fill="url(#{m})"/><circle cx="1085" cy="215" r="44" fill="#fff6d8"/>{st}<path d="M598 474 L150 -10 H330 Z M602 474 L870 -10 H1050 Z" fill="url(#{b})"/><path d="M0 620 Q200 540 420 610 T820 600 T1200 570 V700 H0 Z" fill="{hill}"/><path d="M0 690 Q300 640 600 676 T1200 662 V700 H0 Z" fill="{near}"/>{hall}<g fill="{near}">{palm(180,690,1.25)}{palm(300,694,.92,-1)}{palm(925,690,1.05)}{palm(1050,686,1.35,-1)}</g>{logo}'
T=[('Fable','Fable','grand',1,('#0b1147','#2b2f96','#e07a9a','#1c1a5c','#0a0c2c')),
   ('Lantern','Lantern','nic',1,('#1a0b45','#5b2391','#f28a5c','#3a1767','#150833')),
   ('Wonder','Wonder','pac',1,('#04243f','#0c5f7d','#f4b56a','#0a4257','#041d2c'))]
idx=json.load(open(f'{H}/project/canvas.json'));idx['pages']=[{'id':'four','name':'Storybook magic'}]+[p for p in idx['pages'] if p['id']!='four'];idx['launch']={'view':'canvas','page':'four'};allb=''
os.makedirs(f'{H}/white',exist_ok=True)
for k,(f,name,font,sy,cs) in enumerate(T):
    lab=f'{k+23}. {name}';o,w,h=tale(font,600);logo=f'<g transform="translate({(1200-w)/2+20:.1f} {95 if h<250 else 70})">{o}</g>'
    o2,w2,h2=tale(font,330);o3,w3,h3=tale(font,330,'#0b0b0d');pl=lambda o,w,h:f'<g transform="translate({(600-w)/2+10:.1f} {(240-h)/2+8:.1f})">{o}</g>'
    b=f'''<div style="width:1200px;height:940px;box-sizing:border-box;background:#0b0b0d;font-family:Inter,Helvetica,Arial,sans-serif">
<div style="position:relative;height:700px">{svg(1200,700,scene(*cs,logo),1200,700,'ABFlicks opening screen, '+name)}
<h2 style="position:absolute;left:36px;top:30px;margin:0;font-size:24px;line-height:1.3;font-weight:600;color:#ffffff">{lab}</h2></div>
<div style="display:grid;grid-template-columns:600px 600px;height:240px">
<div>{svg(600,240,pl(o2,w2,h2),600,240,'White logo, no background')}</div>
<div style="background:#ffffff">{svg(600,240,pl(o3,w3,h3),600,240,'Dark letters for white pages')}</div>
</div>
</div>'''
    allb+=b;fl=f'{f}.dc.html'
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
<script type="text/x-dc" data-dc-script data-props='{{"$preview":{{"width":1200,"height":940}}}}'>
class Component extends DCLogic {{
renderVals() {{
return {{}};
}}
}}
</script>
</body>
</html>
''')
    o,w,h=tale(font,2000);open(f'{H}/white/{k+23}-{f.lower()}.svg','w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="-40 -420 {w+80:.0f} {h+460:.0f}" width="{w+80:.0f}" height="{h+460:.0f}">{o}</svg>')
    open(f'{H}/svg/{k+23}-{f.lower()}-scene.svg','w').write(svg(1200,700,scene(*cs,logo),1200,700))
    idx['boards'][fl]={'x':k*1280,'y':0,'w':1200,'h':940,'title':lab,'page':'four'}
    if fl not in idx['order']:idx['order'].append(fl)
json.dump(idx,open(f'{H}/project/canvas.json','w'),indent=1)
open(f'{H}/overview.html','w').write(f'<!doctype html><meta charset="utf-8"><body style="margin:0;background:#333"><div style="display:grid;grid-template-columns:1200px;gap:24px;padding:24px;width:1200px">{allb}</div>')
