from pathlib import Path
import hashlib,re
p=Path('site/index.html');s=p.read_text(encoding='utf-8')
for asset in ['assets/css/hgp.css','assets/js/main.js']:
 version=hashlib.sha256((Path('site')/asset).read_bytes()).hexdigest()[:12]
 s=re.sub(re.escape(asset)+r'(?:\?v=[^"\s]+)?',asset+'?v='+version,s)
p.write_text(s,encoding='utf-8')
print('CSS/JS content versions updated.')
