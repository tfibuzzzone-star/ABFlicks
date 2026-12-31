"""Writes the chosen logo (Silver Horizon) into the plugin. The curve is cut out of the letters for real, so the small logo needs no masks. Not live: only run it if the owner chooses this logo. It also needs the welcome logo at 84 and 80 instead of 112 and 104 in next.css. Run: python plugin.py FONT_FOLDER"""
import os,sys,re
import pathops
from fontTools.svgLib.path import parse_path
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
D=os.path.dirname(os.path.abspath(__file__));_f=os.path.join(D,'make.py');_s=open(_f).read();__file__=_f;exec(_s[:_s.index("if __name__")])
K1=.2 # 500 units tall becomes 100
s=horizon('#ffffff','x');d=re.findall(r'<path (?:fill-rule="evenodd" )?d="([^"]+)"',s);A,B,ARC=[x for x in d if x!=''][-3:] if len(d)==3 else (d[1],d[2],d[3])
def path(t):
    p=pathops.Path();parse_path(t,p.getPen(glyphSet=None));return p
def cut(t,fill,gap=26,arc=None):
    a=arc or ARC;p=path(t);p.fillType=fill;g=path(a);g.stroke(gap,pathops.LineCap.ROUND_CAP,pathops.LineJoin.ROUND_JOIN,4);g.convertConicsToQuads();return pathops.op(p,pathops.op(g,path(a),pathops.PathOp.UNION),pathops.PathOp.DIFFERENCE)
def svg(p):
    q=SVGPathPen(None,lambda v:f'{v:.1f}'.rstrip('0').rstrip('.'));p.draw(TransformPen(q,(K1,0,0,K1,0,0)));return q.getCommands()
E=pathops.FillType.EVEN_ODD;ab=svg(cut(A,E))+svg(cut(B,E));arc=svg(path(ARC))
f=TTFont(I);g=f.getGlyphSet();m=f.getBestCmap();b=BoundsPen(g);g['F'].draw(b);k=500/b.bounds[3];x=1075;w=SVGPathPen(None,lambda v:f'{v:.1f}'.rstrip('0').rstrip('.'))
for ch in 'Flicks':n=m[ord(ch)];g[n].draw(TransformPen(w,(k*K1,0,0,-k*K1,x*K1,500*K1)));x+=g[n].width*k-4
W=x*K1+18.4
THIN='M-86 316 Q445 172 976 316 Q445 192 -86 316 Z' # small logo: only a clean curved cut, a grey line there looks crossed out
ab2=svg(cut(A,E,20,THIN))+svg(cut(B,E,20,THIN))
def out(fill,defs=''):return f'<svg viewBox="-18 -21 {W:.0f} 142" aria-hidden="true">{defs}<path d="{ab}{w.getCommands()}"/><path fill="{fill}" d="{arc}"/></svg>'
small=f'<svg viewBox="-1 -21 {W-17:.0f} 142" aria-hidden="true"><path d="{ab2}{w.getCommands()}"/></svg>';big=out('url(#abfs) #c9c4bc','<defs><linearGradient id="abfs"><stop stop-color="#7d7871"/><stop offset=".5" stop-color="#fffdf8"/><stop offset="1" stop-color="#8d8780"/></linearGradient></defs>')
open(f'{D}/../../website/plugins/abflicks-home/inc/logo.php','w').write(f"""<?php
// The ABFlicks logo, drawn by design/brand/plugin.py. The big one has the silver curve; the small one only the cut it makes, which stays clean at that size.
defined( 'ABSPATH' ) || exit;

function abflicks_logo( $big = false ) {{
	return $big
		? '{big}'
		: '{small}';
}}
""");print(len(small),len(big))
