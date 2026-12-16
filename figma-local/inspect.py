import json
from pathlib import Path
d=json.loads(Path('figma-local/document.json').read_text(encoding='utf-8'));nodes=d['nodeChanges'];key=lambda g:f"{g['sessionID']}:{g['localID']}";m={key(n['guid']):n for n in nodes}
for n in nodes:
 parent=m.get(key(n.get('parentIndex',{}).get('guid',{'sessionID':-1,'localID':-1})),{})
 if n['type']=='CANVAS' or parent.get('type')=='CANVAS':print(key(n['guid']),n['type'],n.get('name'),n.get('size'))
print('target',json.dumps(m.get('25:26386'),ensure_ascii=False)[:2000])

