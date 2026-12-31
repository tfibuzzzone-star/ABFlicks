"""AB with a play button, from the owner's own reference. Both letters lean on the same slant. Strong letters, very light backgrounds. Run: python ab_light.py"""
import os
D=os.path.dirname(os.path.abspath(__file__))
def mark(a,b,p):
    A='M110 754 L298 270 H420 L608 754 H490 L359 416 L228 754 Z'
    hole='M583 356 H706 A42 42 0 0 1 706 440 H616 Z M653 536 H744 A65 65 0 0 1 744 666 H703 Z'
    return f'''<mask id="b"><rect width="1024" height="1024" fill="#fff"/><path d="{hole}" fill="#000"/></mask><path fill="{a}" d="{A}"/><path fill="{p}" stroke="{p}" stroke-width="12" stroke-linejoin="round" d="M322 588 V694 L412 641 Z"/><g mask="url(#b)" fill="{b}"><path d="M454 270 H716 A118 118 0 0 1 716 506 H545.67 Z"/><path d="M539.45 490 H760 A132 132 0 0 1 760 754 H642 Z"/></g>'''
C=[('l-white','White','#ffffff','#f4f4f6','#f7a600','#111114','#111114'),('l-ivory','Ivory','#fffdf8','#f6efe4','#f7a600','#111114','#111114'),('l-sky','Pale sky','#f7fbff','#e1edf9','#f7a600','#111114','#111114'),('l-red','White with red','#ffffff','#f4f4f6','#ee1f45','#111114','#111114')]
c=''
for k,(f,n,x,y,a,b,p) in enumerate(C):
    open(f'{D}/svg/ab-{f}.svg','w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="1024" height="1024"><defs><linearGradient id="g" x2="0" y2="1"><stop stop-color="{x}"/><stop offset="1" stop-color="{y}"/></linearGradient></defs><rect width="1024" height="1024" fill="url(#g)"/><g transform="translate(10 0)">{mark(a,b,p)}</g></svg>')
    im=lambda z,r=.225:f'<img src="svg/ab-{f}.svg" width="{z}" height="{z}" style="border-radius:{z*r:.1f}px;display:block">'
    c+=f'<section><h2>{k+1}. {n}</h2>{im(400)}<div class="ph">{im(60)}<div style="background:#101116;padding:14px;border-radius:14px">{im(60)}</div>{im(32,.2)}{im(16,.2)}</div></section>'
s=open(f'{D}/bold.html').read();i=s.index('<main>')+6
open(f'{D}/ab-light.html','w').write(s[:i].replace('bold app icons','light background AB icons')+c+'</main>')
