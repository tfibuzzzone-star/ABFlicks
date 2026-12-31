"""Designs B and C in light colours. Run: python light.py FONT_FOLDER"""
import os
D=os.path.dirname(os.path.abspath(__file__));_f=os.path.join(D,'make.py');_s=open(_f).read();_g=__file__;__file__=_f;exec(_s[:_s.index("I=[(")]);__file__=_g
# name, light corner, middle, far corner, letters, sparkles
C=[('pearl','Pearl','#ffffff','#f7f3ee','#e6ded6','#1b1a22','#c8143c'),('sky','Powder blue','#f4faff','#cfe3f7','#a3c5ea','#12264d','#12264d'),('blush','Blush','#fff6f5','#fbd9d9','#f0b1b8','#6a0c2a','#6a0c2a'),('lilac','Lilac','#fbf8ff','#e2d8f8','#bfaeea','#2c1b5c','#2c1b5c'),
('dusk','Dusk blue, white letters','#7fa6dc','#4a72b8','#2b4a8c','#ffffff','#ffffff'),('rose','Rose, white letters','#ee8a9a','#cf5570','#9c2f50','#ffffff','#ffffff')]
def lum(h):
    v=[int(h[i:i+2],16)/255 for i in(1,3,5)];v=[x/12.92 if x<=.03928 else((x+.055)/1.055)**2.4 for x in v];return .2126*v[0]+.7152*v[1]+.0722*v[2]
def con(a,b):
    a,b=sorted((lum(a),lum(b)));return (b+.05)/(a+.05)
c=''
for k,(f,n,a,m,z,ink,sp) in enumerate(C):
    bg=f'<defs><radialGradient id="g{f}" cx=".28" cy=".08" r="1.2"><stop offset="0" stop-color="{a}"/><stop offset=".5" stop-color="{m}"/><stop offset="1" stop-color="{z}"/></radialGradient></defs><rect width="1024" height="1024" fill="url(#g{f})"/>'
    print(n,'contrast',*(round(con(ink,x),1) for x in(a,m,z)))
    for t,fn in(('full',full),('ab',ab)):
        body=fn('');stars=[star(836,176,62),star(902,258,25)] if t=='full' else [star(836,760,72),star(868,196,66),star(938,284,27)]
        for s in stars:assert s in body;body=body.replace(s,s.replace('#fff',sp))
        open(f'{D}/svg/light-{f}-{t}.svg','w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="1024" height="1024">{bg}{body.replace("#fff"+chr(34),ink+chr(34)) if ink!="#ffffff" else body}</svg>')
    im=lambda t,s,r=.225:f'<img src="svg/light-{f}-{t}.svg" width="{s}" height="{s}" style="border-radius:{s*r:.1f}px;display:block">'
    c+=f'<section><h2>{k+1}. {n}</h2><div class="two">{im("full",190)}{im("ab",190)}</div><div class="ph">{im("full",60)}{im("ab",60)}<i></i>{im("full",16,.2)}{im("ab",16,.2)}</div></section>'
open(f'{D}/light.html','w').write(f'''<!doctype html><meta charset="utf-8"><title>ABFlicks light app icons</title><style>body{{margin:0;background:#131316;color:#f6f4f1;font:500 15px Inter,Helvetica,Arial,sans-serif}}main{{display:grid;grid-template-columns:repeat(2,400px);gap:44px 48px;padding:40px}}h2{{font-size:20px;margin:0 0 16px;font-weight:600}}.two{{display:flex;gap:20px}}.ph{{margin-top:18px;height:92px;border-radius:18px;background:linear-gradient(135deg,#3b5876,#8a6f86);display:flex;align-items:center;justify-content:center;gap:24px}}.ph i{{width:20px}}</style><main>{c}</main>''')
