"""Second round: ABF and licks on two colours in two styles, white lettering. Run after make.py: python round2.py FONT_FOLDER"""
import math,random,os,sys,json
src=open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'make.py')).read()
exec(src[:src.index('# ---- 1 The Cut')])
def star(x,y,r,o=1):k=r*.17;return f'<path d="M{x} {y-r} Q{x+k} {y-k} {x+r} {y} Q{x+k} {y+k} {x} {y+r} Q{x-k} {y+k} {x-r} {y} Q{x-k} {y-k} {x} {y-r} Z" fill="#fff" fill-opacity="{o}"/>'
def tex(kind,w,h,cx,cy):
    rn=random.Random(kind+str(w));o=''
    if kind=='rays':
        for i in range(0,360,20):
            a,b=math.radians(i),math.radians(i+9);o+=f'M{cx} {cy} L{cx+1400*math.cos(a):.0f} {cy+1400*math.sin(a):.0f} L{cx+1400*math.cos(b):.0f} {cy+1400*math.sin(b):.0f} Z '
        return f'<path d="{o}" fill="#fff" fill-opacity=".09"/>'
    if kind=='stars':
        if w==h:return ''
        for _ in range(60):
            x,y=rn.uniform(.02,.98)*w,rn.choice([rn.uniform(.05,.2),rn.uniform(.82,.95)])*h
            if not(x<.34*w and y<.3*h):o+=star(round(x),round(y),round(rn.uniform(.008,.028)*h,1),round(rn.uniform(.25,.7),2))
        return o
    if kind=='dots':
        s=h/15;return ''.join(f'<circle cx="{(c+.5*(r%2))*s:.1f}" cy="{r*s:.1f}" r="{s*.2:.1f}" fill="#fff" fill-opacity=".13"/>' for r in range(16) for c in range(int(w/s)+1))
    if kind=='rings':return ''.join(f'<circle cx="{cx}" cy="{cy}" r="{h*.16*i:.0f}" fill="none" stroke="#fff" stroke-opacity=".12" stroke-width="{h*.03:.1f}"/>' for i in range(1,16))
    return ''
def edge(kind,x,w,h):
    if kind=='slant':return f'M{x+h*.13:.1f} -2 H{w+2} V{h+2} H{x-h*.13:.1f} Z'
    if kind=='wave':return f'M{x:.1f} -2 C{x+h*.16:.1f} {h*.22:.1f} {x-h*.16:.1f} {h*.42:.1f} {x:.1f} {h*.6:.1f} S{x-h*.06:.1f} {h*.9:.1f} {x+h*.04:.1f} {h+2} H{w+2} V-2 Z'
    if kind=='bow':return f'M{x-h*.1:.1f} -2 Q{x+h*.16:.1f} {h/2:.1f} {x-h*.1:.1f} {h+2} H{w+2} V-2 Z'
    return f'M{x:.1f} -2 H{w+2} V{h+2} H{x:.1f} Z'
def art(d,w,h,cap,rx=0,icon=False):
    c,(f1,t1),(f2,t2),ek,(k1,k2),up,swash=d
    a,g1=lin([(0,c[0],1),(1,c[1],1)],0,0,1,1);b,g2=lin([(0,c[2],1),(1,c[3],1)],0,0,1,1);cl,cr=uid(),uid()
    if icon:p1,w1,h1=word(f1,t1[0],h=cap);p2,w2,h2=word(f2,'f' if t2[0]=='l' else 'F',h=cap*1.12);q=min(1.35,142/(w1+w2+cap*.2));cap*=q;p1,w1,h1=word(f1,t1[0],h=cap);p2,w2,h2=word(f2,'f' if t2[0]=='l' else 'F',h=cap*1.12);gap=cap*.2
    else:p1,w1,h1=word(f1,t1,h=cap);p2,w2,h2=word(f2,t2,h=cap*up);gap=cap*.3
    x=(w-w1-w2-gap)/2;mid=x+w1+gap/2;base=h/2+cap*(.5 if icon else .47)
    e=edge(ek,mid,w,h)
    lx,rxx=mid/2,(mid+w)/2
    o=f'<defs>{g1}{g2}<clipPath id="{cl}"><rect width="{w}" height="{h}" rx="{rx}"/></clipPath><clipPath id="{cr}"><path d="{e}"/></clipPath></defs><g clip-path="url(#{cl})"><rect width="{w}" height="{h}" fill="url(#{a})"/>{tex(k1,w,h,round(lx),round(h*.55))}<g clip-path="url(#{cr})"><rect width="{w}" height="{h}" fill="url(#{b})"/>{tex(k2,w,h,round(rxx),round(h*.55))}</g>'
    sh=cap*.035
    for col,op,dy in(('#000',.22,sh),('#fff',1,0)):
        ex=f' fill-opacity="{op}"';o+=P(p1,col,x,base-h1+dy,ex)+P(p2,col,x+w1+gap,base-h2+dy,ex)
    if swash and not icon:
        s,e1,y=x+w1*.1,x+w1+gap+w2,base+cap*.3
        o+=f'<path d="M{s:.1f} {y+cap*.1:.1f} C{s+(e1-s)*.3:.1f} {y-cap*.12:.1f} {s+(e1-s)*.68:.1f} {y-cap*.1:.1f} {e1:.1f} {y+cap*.06:.1f} C{s+(e1-s)*.68:.1f} {y+cap*.02:.1f} {s+(e1-s)*.3:.1f} {y-cap*.01:.1f} {s:.1f} {y+cap*.1:.1f} Z" fill="#fff"/>'+star(round(e1+cap*.06),round(y+cap*.06),round(cap*.17,1))
    if not icon:o+=star(round(x+w1+gap+w2+cap*.12),round(base-h2-cap*.02),round(cap*.15,1))+star(round(x+w1+gap+w2+cap*.32),round(base-h2+cap*.2),round(cap*.07,1),.9)
    return o+'</g>'
N=[
('Storybook','Storybook',(('#1d3fd1','#0a1e86','#f0337f','#c01468'),('pop','ABF'),('pac','licks'),'wave',('stars','rays'),1.12,True)),
('Moonrise','Moonrise',(('#2a1478','#140845','#8a3ff0','#5a17c4'),('berk','ABF'),('oleo','licks'),'bow',('stars','rings'),1.1,True)),
('Matinee','Matinee',(('#e8203f','#a80a2a','#123a9c','#081f62'),('lil','ABF'),('lob','licks'),'slant',('rays','stars'),1.1,False)),
('Carnival','Carnival',(('#e2470c','#bd2f04','#0a7f86','#04565f'),('titan','ABF'),('leck','licks'),'wave',('rays','dots'),1.08,False)),
('Encore','Encore',(('#0c7a55','#04503a','#c21a5c','#8c0a3e'),('sans','ABF'),('sans','licks'),'bow',('dots','rays'),1.14,True)),
('Director','Director',(('#17171c','#08080a','#e2263f','#ad0c26'),('unb','ABF'),('kau','licks'),'slant',('plain','rings'),1.3,True)),
]
def alt(d):
    c,(f1,_),(f2,_),*r=d;return (c,(f1,'AB'),(f2,'Flicks'),*r)
L=[(f,n,d) for f,n,d in N]+[('StorybookAB','Storybook, split as AB + Flicks',alt(N[0][2]))]
idx=json.load(open(f'{H}/project/canvas.json'));idx['pages']=[{'id':'two','name':'Round 2: two colours'},{'id':'one','name':'Round 1'}]
for b in idx['boards'].values():b['page']='one'
idx['launch']={'view':'canvas','page':'two'};allb=''
for k,(f,name,d) in enumerate(L):
    lab=f'{k+11}. {name}' if k<6 else name
    tile=lambda s:f'<div style="width:{s}px;height:{s}px;border-radius:{round(s*.225)}px;overflow:hidden">{svg(200,200,art(d,200,200,78,0,True),s,s)}</div>'
    hero=art(d,1200,520,150);light=f'<g transform="translate(60 60)">{art(d,480,160,62,34)}</g>'
    b=f'''<div style="width:1200px;height:800px;box-sizing:border-box;background:{K};font-family:Inter,Helvetica,Arial,sans-serif">
<div style="position:relative;height:520px">{svg(1200,520,hero,1200,520,'ABFlicks logo, '+name)}
<h2 style="position:absolute;left:36px;top:30px;margin:0;font-size:24px;line-height:1.3;font-weight:600;color:#ffffff">{lab}</h2></div>
<div style="display:grid;grid-template-columns:600px 600px;height:280px">
<div style="background:#17171b;display:flex;align-items:center;justify-content:center;gap:44px">{tile(168)}{tile(88)}{tile(48)}{tile(28)}</div>
<div style="background:#fbfaf7">{svg(600,280,light,600,280)}</div>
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
<script type="text/x-dc" data-dc-script data-props='{{"$preview":{{"width":1200,"height":800}}}}'>
class Component extends DCLogic {{
renderVals() {{
return {{}};
}}
}}
</script>
</body>
</html>
''')
    nn=f'{H}/svg/{k+11:02d}-{f.lower()}'
    open(nn+'-main.svg','w').write(svg(1200,520,hero,1200,520));open(nn+'-badge.svg','w').write(svg(480,160,art(d,480,160,62,34),960,320));open(nn+'-icon.svg','w').write(svg(200,200,art(d,200,200,78,0,True),512,512))
    idx['boards'][fl]={'x':(k%2)*1280,'y':(k//2)*920,'w':1200,'h':800,'title':lab,'page':'two'};idx['order'].append(fl)
json.dump(idx,open(f'{H}/project/canvas.json','w'),indent=1)
open(f'{H}/overview.html','w').write(f'<!doctype html><meta charset="utf-8"><body style="margin:0;background:#000"><div style="display:grid;grid-template-columns:1200px 1200px;gap:24px;padding:24px;width:2424px">{allb}</div>')
