const {spawnSync}=require('node:child_process'),fs=require('node:fs');const offset=Number(process.argv[2]||0),results=offset?JSON.parse(fs.readFileSync('tests/phase4/regression-results.json')).results.slice(0,offset):[];
if(results.some(r=>!r.passed))throw Error('Cannot resume past a failed suite');
for(const suite of ['refinement_check.cjs','header_check.cjs','keyboard_check.cjs','premium_check.cjs','phase3_extra.cjs'].slice(offset)){
 const start=Date.now(),r=spawnSync(process.execPath,['tests/'+suite],{stdio:'inherit'});results.push({suite,passed:r.status===0,elapsedMs:Date.now()-start});fs.writeFileSync('tests/phase4/regression-results.json',JSON.stringify({results},null,2));if(r.status!==0)process.exit(r.status||1);
}
