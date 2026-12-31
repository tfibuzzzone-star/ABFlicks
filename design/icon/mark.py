"""One simple shape per icon: no script, no sparkle, one colour. Run: python mark.py FONT_FOLDER"""
import os
D=os.path.dirname(os.path.abspath(__file__));_f=os.path.join(D,'make.py');_s=open(_f).read();_g=__file__;__file__=_f;exec(_s[:_s.index("I=[(")]);__file__=_g
BG={'black':('#1c1c21','#08080a'),'red':('#f02449','#c20d34')}
def joined(): # A and B share one upright stroke
    return '<g fill="none" stroke="#fff" stroke-width="98" stroke-linejoin="round" stroke-linecap="round"><path d="M150 762 L486 262 V762"/><path d="M246 642 H486"/><path d="M486 262 H662 A119 119 0 0 1 662 500 H486"/><path d="M640 500 H700 A131 131 0 0 1 700 762 H486"/></g>'
def shapes(): # A is a triangle, B is two half rounds
    return '<g transform="translate(-42 -42) scale(1.080) translate(35 0)" fill="#fff" stroke="#fff" stroke-width="36" stroke-linejoin="round"><path d="M148 742 L326 300 L504 742 Z"/><path d="M572 300 H678 A98 98 0 0 1 678 496 H572 Z"/><path d="M572 550 H706 A96 96 0 0 1 706 742 H572 Z"/></g>'
def play(): # one A with a play button inside
    return '<mask id="h"><rect width="1024" height="1024" fill="#fff"/><path d="M448 410 V586 L604 498 Z" stroke="#000" stroke-width="24" stroke-linejoin="round"/></mask><path mask="url(#h)" fill="#fff" stroke="#fff" stroke-width="36" stroke-linejoin="round" fill-rule="evenodd" d="M424 212 H600 L862 812 H702 L650 690 H374 L322 812 H162 Z"/>'
def clean(): # the logo's own AB, nothing else
    p,w,h=fit(FA,'AB',w=800);return P(p,'#fff',(1024-w)/2,(1024-h)/2)
M=[('joined','Joined AB'),('shapes','Shapes'),('play','A with play'),('clean','Plain AB')]
c=''
for k,(f,n) in enumerate(M):
    for b,(x,y) in BG.items():
        body={'joined':joined,'shapes':shapes,'clean':clean,'play':play}[f]()
        open(f'{D}/svg/mark-{f}-{b}.svg','w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="1024" height="1024"><defs><linearGradient id="{f}{b}" x2="0" y2="1"><stop stop-color="{x}"/><stop offset="1" stop-color="{y}"/></linearGradient></defs><rect width="1024" height="1024" fill="url(#{f}{b})"/>{body}</svg>')
    im=lambda b,z,r=.225:f'<img src="svg/mark-{f}-{b}.svg" width="{z}" height="{z}" style="border-radius:{z*r:.1f}px;display:block">'
    c+=f'<section><h2>{k+1}. {n}</h2><div class="two">{im("black",190)}{im("red",190)}</div><div class="ph">{im("black",60)}{im("red",60)}<i></i>{im("black",16,.2)}{im("red",16,.2)}</div></section>'
s=open(f'{D}/bold.html').read();i=s.index('<main>')+6
open(f'{D}/mark.html','w').write(s[:i].replace('bold app icons','simple app icons')+c+'</main>')
