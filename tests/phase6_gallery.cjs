/* Contact sheets for direct review of fresh Phase 6 browser captures. */
const fs=require('node:fs'),path=require('node:path');
const {pathToFileURL}=require('node:url');const output=process.env.HGP_QA_DIR||'tests/phase6';
(async()=>{const b=await require('./cdp.cjs')();try{
 const states=JSON.parse(fs.readFileSync(path.join(b.root,'docs/design21-states.json'))),dir=path.join(b.root,output,'review');fs.mkdirSync(dir,{recursive:true});
 for(const kind of ['current'])for(const device of ['desktop','mobile'])for(let offset=0;offset<states.length;offset+=12){
  const width=device==='desktop'?320:195,height=device==='desktop'?200:422,list=states.slice(offset,offset+12);
  const cards=list.map(s=>{const p=kind==='current'?path.join(b.root,`${output}/states/${device}-${s.key}.jpg`):path.join(b.root,'handover/design-2.1/Hoang-Gia-Phat-Gui-Dev-2026-12-16/Hoang-Gia-Phat-Preview',s[device==='desktop'?'referenceDesktop':'referenceMobile']);return `<figure><figcaption>${s.key}</figcaption><img src="../states/${device}-${s.key}.jpg" width="${width}" height="${height}"></figure>`;}).join('');
  const html=`<!doctype html><meta charset="utf-8"><title>Visual review</title><style>body{margin:0;background:#ddd;font:14px Arial;display:grid;grid-template-columns:repeat(4,${width}px);gap:0}figure{margin:0}figcaption{height:24px;background:white;padding-left:4px;box-sizing:border-box}img{display:block}</style>${cards}`;
  const file=path.join(dir,`${kind}-${device}-${offset/12+1}.html`);fs.writeFileSync(file,html);await b.viewport(width*4,(height+24)*Math.ceil(list.length/4));await b.load(pathToFileURL(file).href);const shot=await b.call('Page.captureScreenshot',{format:'jpeg',quality:88});fs.writeFileSync(file.replace('.html','.jpg'),Buffer.from(shot.data,'base64'));
 }
 console.log('Created 12 state contact sheets for 134 frames.');
}finally{await b.close()}})().catch(e=>{console.error(e);process.exitCode=1});
