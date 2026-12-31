from PIL import Image
import numpy as np
import sys
D=sys.argv[1].rstrip('/')+'/'  # folder of full-size recording frames, not kept in this repository
S=1126/375
def L(f):return np.asarray(Image.open(D+f).convert('RGB')).astype(int)
def runs(m,mn=6):
    o=[];s=None
    for i,v in enumerate(list(m)+[False]):
        if v and s is None:s=i
        if not v and s is not None:
            if i-s>=mn:o.append((s,i))
            s=None
    return o
def nonwhite(a):return (a.min(axis=-1)<244)
pt=lambda v:round(v/S,1)
for f in('h5.0.png','h7.2.png','h9.2.png'):
    a=L(f);n=nonwhite(a)
    # rows: bands of content in the left 20-110pt zone
    zone=n[:,int(36*S):int(98*S)].mean(axis=1)>.97
    print('\n',f,a.shape,'full bands pt',[(pt(s),pt(e),'h',pt(e-s)) for s,e in runs(zone,60)])
    for s,e in runs(zone,60):
        if s<60*S or e>720*S:continue
        mid=(s+e)//2;cols=n[mid-60:mid+60].mean(axis=0)>.6
        r=runs(cols,40)
        if not r:continue
        print('  band',pt(s),'cards x,w',[(pt(x),pt(y-x)) for x,y in r],'gaps',[pt(r[i+1][0]-r[i][1]) for i in range(len(r)-1)])
        x0=r[0][0]
        # corner radius: diagonal inset d of a circle = r*(1-1/sqrt2)
        for k in range(0,140):
            if n[s+k,x0+k]:print('   corner radius ~',pt(k/(1-2**-.5)));break
    # text rows between bands
    z=(a[:,int(20*S):int(200*S)].max(axis=-1)<70).any(axis=1);print('  dark text rows',[(pt(s),pt(e-s)) for s,e in runs(z,12)][:20])
a=L('h0.3.png');print('\nhero: white starts',pt(next(y for y in range(1200,2436) if a[y,10].min()>250)))
for f in('h0.3.png','f3.0.png'):
    a=L(f);w=(a.min(axis=-1)>238);
    for y in range(int(200*S),int(800*S)):
        r=[q for q in runs(w[y],200)]
        if r and r[0][1]-r[0][0]>100*S and r[0][1]-r[0][0]<300*S:
            y2=y
            while w[y2,r[0][0]+90:r[0][0]+110].all():y2+=1
            if y2-y>30*S:print(f,'play button y',pt(y),'h',pt(y2-y),'x/w at middle',[(pt(p),pt(q-p)) for p,q in runs(w[(y+y2)//2],8)][:6]);break
# measured colours down the hero
a=L('h0.3.png');print('hero left-edge luminance',[(p,int(a[int(p*S),30].mean())) for p in range(300,660,40)])
b=L('f3.0.png');print('film hero colour',[(p,tuple(b[int(p*S),30])) for p in range(300,560,40)])
