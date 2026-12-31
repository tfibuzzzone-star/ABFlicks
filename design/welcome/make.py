"""ABFlicks welcome screen, three logo choices. Posters load from the live site. Run: python3 make.py"""
import os,re
H=os.path.dirname(os.path.abspath(__file__));W=H+'/../logo/white/'
U='https://i0.wp.com/abflicks.com/wp-content/uploads/'
p=lambda f,w=400:f'{U}{f}?w={w}&quality=80&ssl=1'
FRONT=['2026/11/thandel-2025-poster.jpg','2026/11/mahanati-2018-poster.jpg','2026/11/rrr-2022-poster.jpg','2026/11/pushpa-the-rise-2021-poster.jpg','2026/11/sita-ramam-2022-poster.jpg']
BACK=['2026/11/rangasthalam-2018-poster.jpg','2026/11/jersey-2019-poster.jpg','2026/11/dasara-2023-poster.jpg','2026/11/hi-nanna-2023-poster.jpg','2026/12/mysaa-2026-poster.jpg','2026/12/reality-2026-poster.jpg','2026/12/dark-chocolate-2026-poster.jpg','2026/12/dnk-2026-poster.jpg','2026/12/happy-journey-2026-poster.jpg','2026/11/varanasi-mahesh-babu-rudhra.jpg','2026/12/baa-baa-black-sheep-2026-poster.jpg','2026/11/1_nenokkadine-556038564-large.jpg']
def logo(f):return re.sub(r' width="\d+" height="\d+"','',open(W+f).read(),count=1).replace('<svg','<svg class="logo" role="img" aria-label="ABFlicks"',1)
def phone(f):
    wall=''.join(f'<div style="margin-top:{(-34,-90,-10,-72)[c]}px">'+''.join(f'<img src="{p(BACK[(c*3+r)%12],300)}" alt="">' for r in range(3))+'</div>' for c in range(4))
    fr=''.join(f'<img class="f{i}" src="{p(x)}" alt="">' for i,x in enumerate(FRONT))
    return f'''<main><div class="top"><div class="wall">{wall}</div><div class="fade"></div><div class="front">{fr}</div></div>
<div class="mid"><h1>{logo(f)}</h1><p class="line">Telugu cinema lives here</p><p class="sub">In cinemas, on OTT, box office, reviews and news. All in one place.</p></div>
<div class="act"><a class="go" href="https://abflicks.com/">Start exploring</a><a class="see" href="https://abflicks.com/streaming-now/">See what’s streaming now</a></div></main>'''
CSS='''*{box-sizing:border-box}body{margin:0;background:#26262b;font-family:Outfit,system-ui,sans-serif;color:#fff}.row{display:flex;gap:44px;padding:44px;width:max-content}
main{position:relative;width:430px;height:932px;background:#0b0b0d;overflow:hidden;border-radius:46px;display:flex;flex-direction:column}
.top{position:relative;height:440px;flex:none;overflow:hidden}.wall{position:absolute;left:-46px;top:-40px;width:522px;display:grid;grid-template-columns:repeat(4,1fr);gap:10px;transform:rotate(-7deg);opacity:.62}.wall img{display:block;width:100%;aspect-ratio:2/3;object-fit:cover;border-radius:8px;margin-bottom:10px}
.fade{position:absolute;inset:0;background:linear-gradient(180deg,rgba(170,14,44,.5) 0,rgba(96,8,40,.42) 38%,rgba(11,11,13,.86) 82%,#0b0b0d 100%)}
.front img{position:absolute;aspect-ratio:2/3;object-fit:cover;border-radius:12px;box-shadow:0 18px 40px rgba(0,0,0,.6),0 0 0 1px rgba(255,255,255,.22)}
.f2{width:164px;left:133px;top:92px;z-index:3}.front .f1,.front .f3{width:128px;top:134px;z-index:2}.front .f1{left:52px;transform:rotate(-7deg)}.front .f3{right:52px;transform:rotate(7deg)}.front .f0,.front .f4{width:104px;top:186px;z-index:1}.front .f0{left:-22px;transform:rotate(-14deg)}.front .f4{right:-22px;transform:rotate(14deg)}
.mid{padding:0 28px;text-align:center;flex:1}h1{margin:0}.logo{display:block;margin:0 auto;height:178px;max-width:330px;overflow:visible}.line{margin:22px 0 0;font-size:29px;font-weight:600;letter-spacing:-.01em;line-height:1.15}.sub{margin:12px auto 0;font-size:17px;line-height:1.45;color:#c2beb9;max-width:310px}
.act{padding:0 28px 44px;display:grid;gap:8px}.act a{display:flex;align-items:center;justify-content:center;min-height:56px;border-radius:28px;font-size:18px;font-weight:600;text-decoration:none}.go{background:#fff;color:#0b0b0d}.see{color:#fff}'''
open(H+'/welcome.html','w').write(f'<!doctype html><html lang="en"><meta charset="utf-8"><title>ABFlicks welcome screen</title><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600&display=swap"><style>{CSS}</style><div class="row">'+''.join(phone(f) for f in('23-fable.svg','25-wonder.svg','17-storybook-ab-flicks.svg'))+'</div></html>')
