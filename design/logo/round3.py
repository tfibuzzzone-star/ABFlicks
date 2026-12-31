"""Third round: white letters, no background. Run after round2.py: python round3.py FONT_FOLDER"""
import os
_s=open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'round2.py')).read()
exec(_s[:_s.index("L=[(f,n,d)")])
def mark(d,cap,c='#fff'):
    """Letters, sweeping line and sparkles only. Gives drawing, width, height."""
    _,(f1,t1),(f2,t2),_,_,up,swash=d
    p1,w1,h1=word(f1,t1,h=cap);p2,w2,h2=word(f2,t2,h=cap*up);g=cap*.1;pad=cap*.4;top=max(h1,h2)+cap*.18;x2=w1+g;e=x2+w2;b=top
    o=P(p1,'#fff',0,b-h1)+P(p2,'#fff',x2,b-h2)+star(round(e+cap*.1,1),round(b-h2-cap*.0,1),round(cap*.15,1))+star(round(e+cap*.3,1),round(b-h2+cap*.21,1),round(cap*.07,1))
    H_=b+cap*.05
    if swash:
        s,y=w1*.1,b+cap*.27
        o+=f'<path d="M{s:.1f} {y+cap*.1:.1f} C{s+(e-s)*.3:.1f} {y-cap*.12:.1f} {s+(e-s)*.68:.1f} {y-cap*.1:.1f} {e:.1f} {y+cap*.06:.1f} C{s+(e-s)*.68:.1f} {y+cap*.02:.1f} {s+(e-s)*.3:.1f} {y-cap*.01:.1f} {s:.1f} {y+cap*.1:.1f} Z" fill="#fff"/>'+star(round(e+cap*.04,1),round(y+cap*.06,1),round(cap*.17,1));H_=y+cap*.25
    return o.replace('#fff',c),e+pad,H_
def put(d,cap,X,Y,c='#fff',mw=None):
    o,w,h=mark(d,cap,c)
    if mw and w>mw:return put(d,cap*mw/w,X,Y,c)
    return f'<g transform="translate({(X-w+cap*.3)/2:.1f} {(Y-h)/2:.1f})">{o}</g>'
idx=json.load(open(f'{H}/project/canvas.json'));idx['pages']=[{'id':'three','name':'White, no background'}]+[p for p in idx['pages'] if p['id']!='three'];idx['launch']={'view':'canvas','page':'three'};allb=''
S='#0b0b0d'
for k,(f,name,d) in enumerate(N):
    d2=(d[0],(d[1][0],'AB'),(d[2][0],'Flicks'),*d[3:]);lab=f'{k+17}. {name} White'
    b=f'''<div style="width:1200px;height:800px;box-sizing:border-box;background:{S};font-family:Inter,Helvetica,Arial,sans-serif">
<div style="position:relative;height:520px">{svg(1200,520,put(d,190,1200,520,mw=960),1200,520,'ABFlicks logo in white, '+name)}
<h2 style="position:absolute;left:36px;top:30px;margin:0;font-size:24px;line-height:1.3;font-weight:600;color:#ffffff">{lab}</h2></div>
<div style="display:grid;grid-template-columns:600px 600px;height:280px">
<div style="position:relative;border-top:1px solid #2a2a2f;border-right:1px solid #2a2a2f;box-sizing:border-box">{svg(600,280,put(d2,90,600,280,mw=430),599,279,'Split as AB and Flicks')}<p style="position:absolute;left:36px;top:18px;margin:0;font-size:18px;color:#b9b5b0">AB + Flicks</p></div>
<div style="position:relative;background:#ffffff">{svg(600,280,put(d,90,600,280,'#0b0b0d',430),600,280,'Dark letters for white pages')}<p style="position:absolute;left:36px;top:19px;margin:0;font-size:18px;color:#5a5650">For white pages</p></div>
</div>
</div>'''
    allb+=b;fl=f'{f}White.dc.html'
    open(f'{H}/project/{fl}','w').write(f'''<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{name} White</title>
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
    for tag,dd in(('abf-licks',d),('ab-flicks',d2)):
        o,w,h=mark(dd,400);open(f'{H}/white/{k+17}-{f.lower()}-{tag}.svg','w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="-40 -40 {w+40:.0f} {h+80:.0f}" width="{w+40:.0f}" height="{h+80:.0f}">{o}</svg>')
    idx['boards'][fl]={'x':(k%2)*1280,'y':(k//2)*920,'w':1200,'h':800,'title':lab,'page':'three'}
    if fl not in idx['order']:idx['order'].append(fl)
json.dump(idx,open(f'{H}/project/canvas.json','w'),indent=1)
open(f'{H}/overview.html','w').write(f'<!doctype html><meta charset="utf-8"><body style="margin:0;background:#333"><div style="display:grid;grid-template-columns:1200px 1200px;gap:24px;padding:24px;width:2424px">{allb}</div>')
