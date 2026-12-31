"""Writes the chosen logo (17, AB + Flicks) into the plugin. Run: python plugin.py FONT_FOLDER"""
import os,re
_s=open(os.path.join(os.path.dirname(os.path.abspath(__file__)),'round3.py')).read()
exec(_s[:_s.index("idx=json.load")])
d=N[0][2];d=(d[0],(d[1][0],'AB'),(d[2][0],'Flicks'),*d[3:])
def out(d,big):
    o,w,h=mark(d,100,'#fff')
    if not big:o=re.sub(r'<path d="[^"]*" fill="#fff" fill-opacity="[^"]*"/>(?!.*fill-opacity)','',o) if False else o
    o=re.sub(r' fill="#fff"( fill-opacity="[\d.]+")?','',o);ox=40-w*0
    return f'<svg viewBox="-2 -14 {w+4:.0f} {h+16:.0f}" aria-hidden="true">{o}</svg>'
small=out((*d[:-1],False),False);big=out(d,True)
open(H+'/../../website/plugins/abflicks-home/inc/logo.php','w').write(f"""<?php
// The ABFlicks logo, drawn by design/logo/plugin.py. The small one leaves out the sweeping line, which is too thin to see at that size.
defined( 'ABSPATH' ) || exit;

function abflicks_logo( $big = false ) {{
	return $big
		? '{big}'
		: '{small}';
}}
""")
