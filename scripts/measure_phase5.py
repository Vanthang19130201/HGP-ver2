"""Measure eight representative page families twice; preserve every raw report."""
from pathlib import Path
import subprocess,json,sys
root=Path(__file__).resolve().parents[1]
reg=json.loads((root/'tests/phase5/regression-results.json').read_text(encoding='utf-8'))
assert len(reg['results'])==6 and all(r['passed'] for r in reg['results']),'Finish browser regressions before benchmarking.'
out=root/'tests/phase5/lighthouse';out.mkdir(parents=True,exist_ok=True)
pages={'home':'','catalog':'mau-noi-that/','product':'mau-noi-that/tu-trang-tri-lien-vach/','service':'dich-vu/thiet-ke-noi-that/','project':'du-an/nha-o-phong-khach-va-bep/','consult':'tu-van/','article':'kien-thuc/do-bep-truoc-khi-dat-tu/','materials':'vat-lieu/'}
results=json.loads((out/'results.json').read_text(encoding='utf-8')) if '--resume' in sys.argv else []
for name,url in pages.items():
 for run in [1,2]:
  if any(r['page']==name and r['run']==run for r in results):continue
  file=out/f'{name}-{run}.json'
  for attempt in range(3):
   try:
    subprocess.run(['npx.cmd','--yes','lighthouse','http://localhost:8080/'+url,'--chrome-flags=--headless','--output=json','--output-path='+str(file.relative_to(root)),'--only-categories=performance,accessibility,best-practices,seo','--quiet'],cwd=root,check=True,timeout=180)
    break
   except (subprocess.CalledProcessError,subprocess.TimeoutExpired):
    with (out/'infrastructure-errors.txt').open('a',encoding='utf-8') as log:log.write(f'{name} run {run}: Lighthouse browser/CLI failed, attempt {attempt+1}; no score accepted.\n')
    if attempt==2:raise
  r=json.loads(file.read_text(encoding='utf-8'));a=r['audits'];results.append(dict(page=name,run=run,performance=round(r['categories']['performance']['score']*100),accessibility=round(r['categories']['accessibility']['score']*100),bestPractices=round(r['categories']['best-practices']['score']*100),seo=round(r['categories']['seo']['score']*100),lcp=a['largest-contentful-paint']['numericValue'],cls=a['cumulative-layout-shift']['numericValue'],report=str(file.relative_to(root)).replace('\\','/')))
  (out/'results.json').write_text(json.dumps(results,indent=2),encoding='utf-8');print(name,run,results[-1]['performance'],round(results[-1]['lcp']),flush=True)
