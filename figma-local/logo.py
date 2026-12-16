import json,struct
from pathlib import Path
D=json.loads(Path('figma-local/document.json').read_text(encoding='utf-8'));b=bytes(D['blobs'][986]['bytes'].values());i=0;out=[]
while i<len(b):
 op=b[i];i+=1
 count={0:0,1:2,2:2,3:4,4:6}.get(op)
 if count is None:print('bad',op,i);break
 vals=struct.unpack_from('<'+'f'*count,b,i);i+=4*count;out.append('Z' if op==0 else {1:'M',2:'L',3:'Q',4:'C'}[op]+' '.join(f'{v:.5f}' for v in vals))
print('parsed',i,len(b))
Path('site/assets/images/hgp-mark.svg').write_text('<svg xmlns="http://www.w3.org/2000/svg" width="58" height="49" viewBox="0 0 58 49"><path fill="white" d="'+' '.join(out)+'"/></svg>')
