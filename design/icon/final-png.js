// Full-size 1024 px pictures of the final AB icons. Run: node design/icon/final-png.js
const {chromium}=require('playwright'),fs=require('fs');(async()=>{const b=await chromium.launch(),p=await b.newPage({viewport:{width:1024,height:1024}});fs.mkdirSync(__dirname+'/final',{recursive:true});
for(const n of ['gold','red','sunset','blue']){await p.setContent('<style>body{margin:0}svg{display:block}</style>'+fs.readFileSync(`${__dirname}/svg/final-${n}.svg`,'utf8'));await p.screenshot({path:`${__dirname}/final/abflicks-${n}-1024.png`})}await b.close()})()
