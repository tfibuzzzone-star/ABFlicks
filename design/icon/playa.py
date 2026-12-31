"""The Play A: an A on its side is a play button. Light backgrounds. Run: python playa.py"""
import os
D=os.path.dirname(os.path.abspath(__file__));r=34
def P(p,c,w,e=''):return '<path d="M'+' L'.join(f'{x} {y}' for x,y in p)+f' Z" fill="{c}" stroke="{c}" stroke-width="{w}" stroke-linejoin="round" {e}/>'
def shape(kind):
    if kind=='solid':return P([(806,512),(236,206),(236,408),(366,446),(366,578),(236,616),(236,818)],'#fff',2*r)+P([(512,446),(512,578),(622,512)],'#000',28)
    return P([(806,512),(236,206),(236,336),(372,408),(372,616),(236,688),(236,818)],'#fff',2*r)+P([(506,452),(506,572),(606,512)],'#000',28)
def icon(kind,top,low,x,y,s=1.0):
    return f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="1024" height="1024"><defs><linearGradient id="g" x2="0" y2="1"><stop stop-color="{x}"/><stop offset="1" stop-color="{y}"/></linearGradient><mask id="m" maskUnits="userSpaceOnUse" x="0" y="0" width="1024" height="1024">{shape(kind)}</mask></defs><rect width="1024" height="1024" fill="url(#g)"/><g transform="translate({512-512*s+20:.0f} {512-512*s:.0f}) scale({s:.3f})"><g mask="url(#m)"><rect width="1024" height="1024" fill="{top}"/><path d="M0 1024 V512 H1024 V1024 Z" fill="{low}"/></g></g></svg>'''
W=('#ffffff','#f1f1f4');I=('#fffdf8','#f5ecdd')
V=[('red','Red','solid','#f3264b','#f3264b',W),('redfold','Red with a fold','solid','#ff3d5e','#c8102f',W),('goldfold','Gold with a fold','solid','#ffb01f','#e88700',I),('open','Open A, red fold','open','#ff3d5e','#c8102f',W)]
if __name__=='__main__':
    c=''
    for k,(f,n,kind,a,b,(x,y)) in enumerate(V):
        open(f'{D}/svg/playa-{f}.svg','w').write(icon(kind,a,b,x,y))
        im=lambda z,q=.225:f'<img src="svg/playa-{f}.svg" width="{z}" height="{z}" style="border-radius:{z*q:.1f}px;display:block">'
        c+=f'<section><h2>{k+1}. {n}</h2>{im(400)}<div class="ph">{im(60)}<div style="background:#101116;padding:14px;border-radius:14px">{im(60)}</div>{im(32,.2)}{im(16,.2)}</div></section>'
    s=open(f'{D}/bold.html').read();i=s.index('<main>')+6
    open(f'{D}/playa.html','w').write(s[:i].replace('bold app icons','Play A icons').replace('#e9eaee','#c9ccd4')+c+'</main>')
