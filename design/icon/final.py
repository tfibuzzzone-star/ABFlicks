"""Final AB: the hole in the A is the play button, and B leans on the A. Light backgrounds. Run: python final.py"""
import os
D=os.path.dirname(os.path.abspath(__file__))
A='M285 242 H405 L600 782 H475 L424 640 H266 L215 782 H90 Z'
B='M437 242 H735 A129 129 0 0 1 801.87 481.31 A151 151 0 0 1 782 782 H632 Z'
H='M560 328 H735 A43 43 0 0 1 735 414 H591 Z M648 572 H782 A59 59 0 0 1 782 690 H691 Z'
PLAY='M299 440 V574 L409 507 Z'
def icon(bg,a,b,tab=False):
    x,y=bg;s=1.06 if tab else 1.0
    return f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="1024" height="1024"><defs>
<linearGradient id="g" x2="0" y2="1"><stop stop-color="{x}"/><stop offset="1" stop-color="{y}"/></linearGradient>
<linearGradient id="a" x1="0" y1="0" x2="1" y2="1"><stop stop-color="{a[0]}"/><stop offset=".55" stop-color="{a[1]}"/><stop offset="1" stop-color="{a[2]}"/></linearGradient>
<linearGradient id="b" x1="0" y1="0" x2="1" y2="1"><stop stop-color="{b[0]}"/><stop offset="1" stop-color="{b[1]}"/></linearGradient>
<mask id="m" maskUnits="userSpaceOnUse" x="0" y="0" width="1024" height="1024"><rect width="1024" height="1024" fill="#fff"/><path d="{PLAY}" fill="#000" stroke="#000" stroke-width="20" stroke-linejoin="round"/></mask></defs>
<rect width="1024" height="1024" fill="url(#g)"/><g transform="translate(512 512) scale({s}) translate(-512 -512)"><path mask="url(#m)" fill="url(#a)" d="{A}"/><path fill="url(#b)" fill-rule="evenodd" d="{B} {H}"/></g></svg>'''
V=[('gold','Gold on ivory',('#fffefa','#f3e7d2'),('#ffc02e','#f79a00','#e06f00'),('#2b2b33','#0c0c10')),
('red','Red on white',('#ffffff','#ececf1'),('#ff5a6e','#ee1f45','#b80a30'),('#2b2b33','#0c0c10')),
('sunset','Sunset on blush',('#fffdfc','#fbe3dc'),('#ffae3d','#ff4f5e','#d81b6a'),('#3a1c3f','#170b1f')),
('blue','Blue on sky',('#fcfeff','#d9e8f8'),('#38b6ff','#1b6cf2','#2a3fd0'),('#1d2f5c','#0a1433'))]
if __name__=='__main__':
    c=''
    for k,(f,n,bg,a,b) in enumerate(V):
        open(f'{D}/svg/final-{f}.svg','w').write(icon(bg,a,b))
        im=lambda z,q=.225:f'<img src="svg/final-{f}.svg" width="{z}" height="{z}" style="border-radius:{z*q:.1f}px;display:block">'
        c+=f'<section><h2>{k+1}. {n}</h2>{im(400)}<div class="ph">{im(60)}<div style="background:#101116;padding:14px;border-radius:14px">{im(60)}</div>{im(32,.2)}{im(16,.2)}</div></section>'
    s=open(f'{D}/bold.html').read();i=s.index('<main>')+6
    open(f'{D}/final.html','w').write(s[:i].replace('bold app icons','final AB icons').replace('#e9eaee','#c9ccd4')+c+'</main>')
