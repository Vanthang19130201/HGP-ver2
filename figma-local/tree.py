import json
from pathlib import Path
nodes=json.loads(Path('figma-local/document.json').read_text(encoding='utf-8'))['nodeChanges'];key=lambda g:f"{g['sessionID']}:{g['localID']}";m={key(n['guid']):n for n in nodes};ch={}
for n in nodes:
 if 'parentIndex' in n:ch.setdefault(key(n['parentIndex']['guid']),[]).append(n)
def walk(id,level=0):
 n=m[id];o={k:n[k] for k in ['name','type','size','transform','fillPaints','fontSize','fontName','textData','symbolData','derivedSymbolData'] if k in n};print(' '*level,id,json.dumps(o,ensure_ascii=False)[:1500]);
 if level<3:
  for c in sorted(ch.get(id,[]),key=lambda x:x['parentIndex']['position']):walk(key(c['guid']),level+1)
walk('25:26386')
Path('figma-local/target-tree.json').write_text(json.dumps([m['25:26386']]+ch.get('25:26386',[]),ensure_ascii=False,indent=2),encoding='utf-8')
