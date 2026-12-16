"""Assemble the Phase 5 evidence index from actual recorded QA, never from old reports."""
from pathlib import Path
import hashlib,json,subprocess,datetime

root=Path(__file__).resolve().parents[1]
out=root/'tests/phase5'
def read(name):return json.loads((out/name).read_text(encoding='utf-8'))
reg=read('regression-results.json');matrix=read('matrix-results.json');coverage=read('coverage-results.json')
assert len(reg['results'])==6 and all(r['passed'] for r in reg['results'])
assert len(matrix['results'])==1548 and not matrix['errors']
assert len(coverage['results'])==134 and not coverage['errors']
for r in coverage['results']:assert (root/r['screenshot']).is_file()
counts={}
for name in ['functional-results.json','header-results.json','keyboard-results.json','stability-results.json','interaction-results.json','webkit-results.json','history-results.json','viewer-failure-results.json']:
    result=read(name);assert not result['errors'] and all(c['passed'] for c in result['checks']);counts[name]=len(result['checks'])
for stage in ['before','round1','after']:
    r=read(stage+'/results.json');assert len(r['results'])==86 and not r['errors']
build=read('build-results.json');assert build['idempotent'] and all(hashlib.sha256((root/p).read_bytes()).hexdigest()==sha for p,sha in build['hashes'].items())
service=read('service-results.json');assert len(service['results'])==30 and not service['errors'] and all(not r['overflow'] and r['equalRow'] for r in service['results'])
review=read('review-results.json');assert not review['errors'] and len(review['checks'])==3
audit=json.loads(subprocess.check_output(['python','audit_site.py'],cwd=root,text=True))
for name in ['main','pages']:subprocess.run(['node','--check',str(root/f'site/assets/js/{name}.js')],check=True)
scores=read('lighthouse/results.json');assert len(scores)==16
summary={
    'startingCommit':'b18e072467e1966cf66321b39a922e5695fc24f3',
    'generatedAt':datetime.datetime.now(datetime.timezone.utc).isoformat(),
    'scope':'Static customer frontend only; no design approval or production deployment implied.',
    'audit':audit,'regressionSuites':reg['results'],'checksBySuite':counts,'finalServiceLayoutChecks':30,'interactiveReviewChecks':review['checks'],
    'matrix':{'engines':['Chrome','WebKit on Windows'],'routeConfigurationChecks':len(matrix['results']),'unexpectedErrors':matrix['errors'],'limits':matrix['limits']},
    'visual':{'routes':43,'pairedCustomerStates':67,'stateCaptures':134,'beforeRouteCaptures':86,'round1RouteCaptures':86,'afterRouteCaptures':86,'fullPageFinalCaptures':len(list((out/'after').glob('full-*.jpg'))),'review':'review/index.html','customerApproval':'pending'},
    'buildIdempotent':True,
    'assetHashes':{name:hashlib.sha256((root/'site'/name).read_bytes()).hexdigest() for name in ['assets/css/frontend.min.css','assets/js/main.js','assets/js/pages.js']},
    'lighthouse':{'runs':scores,'allPerformanceAtLeast90':all(r['performance']>=90 for r in scores),'allAccessibilityAtLeast95':all(r['accessibility']>=95 for r in scores),'allBestPracticesAtLeast95':all(r['bestPractices']>=95 for r in scores),'allCLSAtMostPoint1':all(r['cls']<=.1 for r in scores),'allLCPAtMost2500ms':all(r['lcp']<=2500 for r in scores),'lcpOverTarget':[r for r in scores if r['lcp']>2500]},
    'expectedFailureTests':'Image requests deliberately aborted and retried; one deliberately missing client route returns HTTP 404 and renders branded recovery. See edge-results.json.',
    'limits':['Windows emulation, not physical Safari/iOS or virtual keyboard testing','CSS viewport zoom equivalents, not browser-toolbar zoom','Firefox not locally installed','Homepage LCP exceeds 2.5 seconds in both lab runs','First direct unknown-route fallback still requires host configuration; unchanged'],
}
(out/'results.json').write_text(json.dumps(summary,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
print('Phase 5 evidence index complete: 43 routes, 67 states, 1548 matrix checks and 16 Lighthouse runs.')
