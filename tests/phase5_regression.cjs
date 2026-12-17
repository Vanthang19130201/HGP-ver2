const {spawnSync}=require('node:child_process'),fs=require('node:fs'),path=require('node:path');
const dir=process.env.HGP_QA_DIR||'tests/phase5';fs.mkdirSync(dir,{recursive:true});const results=[];
for(const suite of process.argv.includes('--collect')?[]:['refinement_check.cjs','header_check.cjs','keyboard_check.cjs','premium_check.cjs','phase3_extra.cjs','phase4_stability.cjs']){
 const start=Date.now(),r=spawnSync(process.execPath,['tests/'+suite],{encoding:'utf8'});process.stdout.write(r.stdout||'');process.stderr.write(r.stderr||'');
 fs.writeFileSync(path.join(dir,suite.replace('.cjs','.log')),(r.stdout||'')+(r.stderr||''));results.push({suite,passed:r.status===0,elapsedMs:Date.now()-start});fs.writeFileSync(path.join(dir,'regression-results.json'),JSON.stringify({results},null,2));if(r.status!==0)process.exit(r.status||1);
}
for(const name of ['functional-results.json','header-results.json','keyboard-results.json','coverage-results.json','edge-results.json'])fs.copyFileSync('tests/phase3/'+name,path.join(dir,name));
fs.copyFileSync('tests/phase4/stability-results.json',path.join(dir,'stability-results.json'));
fs.mkdirSync(path.join(dir,'states'),{recursive:true});for(const name of fs.readdirSync('tests/phase3'))if(/^(desktop|mobile)-.*\.jpg$/.test(name))fs.copyFileSync('tests/phase3/'+name,path.join(dir,'states',name));
const coverage=JSON.parse(fs.readFileSync(path.join(dir,'coverage-results.json')));coverage.results.forEach(r=>r.screenshot=dir+'/states/'+path.basename(r.screenshot));fs.writeFileSync(path.join(dir,'coverage-results.json'),JSON.stringify(coverage,null,2));
console.log('Fresh Phase 5 regression evidence saved.');
