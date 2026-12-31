"""One shape, the play triangle, builds the letters. Light backgrounds. Run: python one.py"""
import os,math
D=os.path.dirname(os.path.abspath(__file__));G='#f59a00';K='#111114';R='#ee1f45'
def poly(pts,c,r,extra=''):
    d='M'+' L'.join(f'{x:.1f} {y:.1f}' for x,y in pts)+' Z';return f'<path d="{d}" fill="{c}" stroke="{c}" stroke-width="{2*r}" stroke-linejoin="round" {extra}/>'
def tri(cx,cy,w,h,c,r,right=False): # box size includes the rounding
    if right:return poly([(cx-w/2+r,cy-h/2+r*1.700),(cx+w/2-r*1.900,cy),(cx-w/2+r,cy+h/2-r*1.700)],c,r)
    return poly([(cx,cy-h/2+r*2.100),(cx+w/2-r*1.700,cy+h/2-r),(cx-w/2+r*1.700,cy+h/2-r)],c,r)
def one(a,b): return tri(330,512,440,500,a,30)+tri(712,384,270,244,b,30,True)+tri(730,640,306,244,b,30,True)
def hole(a,b): # big rounded A, a true play button cut out of it
    return f'<mask id="m"><rect width="1024" height="1024" fill="#fff"/>{poly([(444,496),(444,690),(612,593)],"#000",20)}</mask><g mask="url(#m)">{poly([(512,232),(846,778),(178,778)],a,62)}</g>'
def tilt(a,b): # an A lying on its side is a play button
    return f'<g transform="rotate(90 512 512) translate(0 -36)"><mask id="t"><rect x="-200" y="-200" width="1500" height="1500" fill="#fff"/>{poly([(512,470),(572,590),(452,590)],"#000",18)}{poly([(440,742),(584,742),(640,900),(384,900)],"#000",14)}</mask><g mask="url(#t)">{poly([(512,250),(800,790),(224,790)],a,54)}</g></g>'
def lean(a,b): # A's right leg is the edge of a play button that is also the B
    return poly([(170,752),(392,272),(470,272),(248,752)],a,24)+poly([(536,272),(872,512),(536,752)],b,40)
C=[('one','One triangle, turned',one),('hole','A with a play heart',hole),('tilt','A on its side',tilt),('lean','Slash and play',lean)]
B=[('white','#ffffff','#f3f3f5'),('ivory','#fffdf8','#f5ecdd')]
def icon(f,fn,b,a,k):
    n,x,y=b;return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1024 1024" width="1024" height="1024"><defs><linearGradient id="g" x2="0" y2="1"><stop stop-color="{x}"/><stop offset="1" stop-color="{y}"/></linearGradient></defs><rect width="1024" height="1024" fill="url(#g)"/>{fn(a,k)}</svg>'
if __name__=='__main__':
    c=''
    for k,(f,n,fn) in enumerate(C):
        open(f'{D}/svg/one-{f}-gold.svg','w').write(icon(f,fn,B[1],G,K));open(f'{D}/svg/one-{f}-red.svg','w').write(icon(f,fn,B[0],R,K))
        im=lambda t,z,r=.225:f'<img src="svg/one-{f}-{t}.svg" width="{z}" height="{z}" style="border-radius:{z*r:.1f}px;display:block">'
        c+=f'<section><h2>{k+1}. {n}</h2><div class="two">{im("gold",190)}{im("red",190)}</div><div class="ph">{im("gold",60)}{im("red",60)}<i></i>{im("gold",16,.2)}{im("red",16,.2)}</div></section>'
    s=open(f'{D}/bold.html').read();i=s.index('<main>')+6
    open(f'{D}/one.html','w').write(s[:i].replace('bold app icons','one triangle icons').replace('#e9eaee','#c9ccd4')+c+'</main>')
