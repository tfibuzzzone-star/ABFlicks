"""Bold icons: one strong colour, bigger letters, one sparkle. Run: python bold.py FONT_FOLDER"""
import os
D=os.path.dirname(os.path.abspath(__file__));_f=os.path.join(D,'make.py');_s=open(_f).read();_g=__file__;__file__=_f;exec(_s[:_s.index("I=[(")]);__file__=_g
# file, name, top, bottom, AB, Flicks, sparkle
C=[('black','Black','#17171b','#050506','#ffffff','#ffffff','#ff2f4e'),('blackred','Black and red','#17171b','#050506','#ffffff','#ff3350','#ff3350'),('crimson','Crimson','#ec1f45','#b30a30','#ffffff','#ffffff','#ffffff'),
('midnight','Midnight and gold','#1b2350','#080b22','#ffffff','#ffffff','#ffc845'),('plum','Plum','#7a1fa8','#3a0a63','#ffffff','#ffffff','#ffffff'),('marigold','Marigold','#ffc02e','#ff9a0a','#17110a','#17110a','#17110a')]
def stack(a,f,s):
    p,w,h=fit(FA,'AB',w=630);q,v,g=fit(FF,'Flicks',w=836);t=(1024-(h+g+34))/2+4
    return P(p,a,136,t)+P(q,f,(1024-v)/2,t+h+34)+star(886,t+76,84).replace('#fff',s)
def only(a,f,s):
    p,w,h=fit(FA,'AB',w=790);return P(p,a,(1024-w)/2-6,650-h)+sweep(140,800,776,46).replace('#fff',f)+star(812,792,104).replace('#fff',s)
c=''
for k,(f,n,x,y,a,b,s) in enumerate(C):
    bg=f'<defs><linearGradient id="{f}" x2="0" y2="1"><stop stop-color="{x}"/><stop offset="1" stop-color="{y}"/></linearGradient></defs><rect width="1024" height="1024" fill="url(#{f})"/>'
    for t,fn in(('full',stack),('ab',only)):open(f'{D}/svg/bold-{f}-{t}.svg','w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="1024" height="1024">{bg}{fn(a,b,s)}</svg>')
    im=lambda t,z,r=.225:f'<img src="svg/bold-{f}-{t}.svg" width="{z}" height="{z}" style="border-radius:{z*r:.1f}px;display:block">'
    c+=f'<section><h2>{k+1}. {n}</h2><div class="two">{im("full",190)}{im("ab",190)}</div><div class="ph">{im("full",60)}{im("ab",60)}<i></i>{im("full",16,.2)}{im("ab",16,.2)}</div></section>'
open(f'{D}/bold.html','w').write(f'''<!doctype html><meta charset="utf-8"><title>ABFlicks bold app icons</title><style>body{{margin:0;background:#e9eaee;color:#17171b;font:500 15px Inter,Helvetica,Arial,sans-serif}}main{{display:grid;grid-template-columns:repeat(2,400px);gap:44px 48px;padding:40px}}h2{{font-size:20px;margin:0 0 16px;font-weight:600}}.two{{display:flex;gap:20px}}.ph{{margin-top:18px;height:92px;border-radius:18px;background:linear-gradient(135deg,#8fb4dc,#c9a9c4);display:flex;align-items:center;justify-content:center;gap:24px}}.ph i{{width:20px}}</style><main>{c}</main>''')
