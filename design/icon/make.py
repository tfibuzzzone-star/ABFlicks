"""App icons that match logo 17 (AB + Flicks). Full squares: the phone rounds the corners. Run: python make.py FONT_FOLDER"""
import os
D=os.path.dirname(os.path.abspath(__file__));_f=os.path.join(D,'../logo/round3.py')
_s=open(_f).read();_g=__file__;__file__=_f;exec(_s[:_s.index("def put(")]);__file__=_g
d=N[0][2];FA,FF=d[1][0],d[2][0]
RED='<defs><radialGradient id="b" cx=".3" cy=".1" r="1.15"><stop offset="0" stop-color="#f0304f"/><stop offset=".5" stop-color="#b80f34"/><stop offset="1" stop-color="#4a0620"/></radialGradient></defs><rect width="1024" height="1024" fill="url(#b)"/>'
DARK='<defs><linearGradient id="k" x2="0" y2="1"><stop offset="0" stop-color="#1d1a20"/><stop offset="1" stop-color="#0b0b0d"/></linearGradient><radialGradient id="b" cx=".5" cy="1.02" r=".78"><stop offset="0" stop-color="#d5163f"/><stop offset=".55" stop-color="#7a0c2c" stop-opacity=".55"/><stop offset="1" stop-color="#7a0c2c" stop-opacity="0"/></radialGradient></defs><rect width="1024" height="1024" fill="url(#k)"/><rect width="1024" height="1024" fill="url(#b)"/>'
def fit(f,t,w=None,h=None):
    p,W,Hh=word(f,t,h=400);k=(w/W) if w else h/Hh
    p,W,Hh=word(f,t,h=400*k);return p,W,Hh
def sweep(x1,x2,y,t):
    m=x2-x1
    return f'<path d="M{x1} {y+t} C{x1+m*.3:.0f} {y-t*1.1:.0f} {x1+m*.68:.0f} {y-t:.0f} {x2} {y+t*.5:.0f} C{x1+m*.68:.0f} {y+t*.5:.0f} {x1+m*.3:.0f} {y+t*.3:.0f} {x1} {y+t} Z" fill="#fff"/>'
def ab(bg):
    p,w,h=fit(FA,'AB',w=720);x=(1024-w)/2-8;b=640
    return bg+P(p,'#fff',x,b-h)+sweep(170,836,744,34)+star(836,760,72)+star(868,196,66)+star(938,284,27)
def full(bg):
    p,w,h=fit(FA,'AB',w=520);q,v,g=fit(FF,'Flicks',w=700)
    return bg+P(p,'#fff',(1024-w)/2-20,470-h)+P(q,'#fff',(1024-v)/2,838-g)+star(836,176,62)+star(902,258,25)
def script(bg):
    q,v,g=fit(FF,'F',h=560);return bg+P(q,'#fff',(1024-v)/2-36,846-g)+star(838,190,74)+star(908,284,30)
I=[('A','ab-red','AB on red',ab(RED)),('B','ab-dark','AB on black',ab(DARK)),('C','full-red','AB + Flicks',full(RED)),('D','script-red','Script F',script(RED))]
for k,f,n,s in I:open(f'{D}/svg/{f}.svg','w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="1024" height="1024">{s}</svg>')
def im(f,s,r=.225):return f'<img src="svg/{f}.svg" width="{s}" height="{s}" style="border-radius:{s*r:.1f}px;display:block">'
c=''
for k,f,n,s in I:
    c+=f'<section><h2>{k}. {n}</h2>{im(f,300)}<div class="ph"><div>{im(f,60)}<span>ABFlicks</span></div><div class="sm">{im(f,32,.2)}{im(f,16,.2)}</div></div><div class="tab">{im(f,16,.2)}<span>ABFlicks: Telugu cinema</span></div></section>'
open(f'{D}/overview.html','w').write(f'''<!doctype html><meta charset="utf-8"><title>ABFlicks app icons</title><style>body{{margin:0;background:#131316;color:#f6f4f1;font:500 15px Inter,Helvetica,Arial,sans-serif}}main{{display:grid;grid-template-columns:repeat(4,300px);gap:44px;padding:44px}}h2{{font-size:20px;margin:0 0 18px;font-weight:600}}.ph{{margin-top:22px;height:130px;border-radius:18px;background:linear-gradient(135deg,#3b5876,#8a6f86);display:flex;align-items:center;justify-content:space-evenly}}.ph span{{display:block;font-size:12px;margin-top:6px;text-align:center}}.sm{{display:flex;gap:16px;align-items:center}}.tab{{margin-top:14px;background:#f1f1f3;color:#222;border-radius:10px;padding:11px 14px;display:flex;gap:9px;align-items:center;font-size:13px}}</style><main>{c}</main>''')
