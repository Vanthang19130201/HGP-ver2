from pathlib import Path
import json,html
D=json.loads(Path('figma-local/document.json').read_text(encoding='utf-8'));nodes=D['nodeChanges'];key=lambda g:f"{g['sessionID']}:{g['localID']}";m={key(n['guid']):n for n in nodes};ch={}
for n in nodes:
 if 'parentIndex' in n:ch.setdefault(key(n['parentIndex']['guid']),[]).append(n)
# A separate, non-production layer reference. Reconstructs extracted geometry;
# it is not an original screenshot exported by Figma.
def color(p):
 c=p.get('color',{});return f"rgba({round(c.get('r',0)*255)},{round(c.get('g',0)*255)},{round(c.get('b',0)*255)},{p.get('opacity',1)*c.get('a',1)})"
def render(n,root=False):
 if not n.get('visible',True):return ''
 t=n.get('transform',{});sz=n.get('size',{});typ=n['type'];styles=[f"left:{0 if root else t.get('m02',0)}px",f"top:{0 if root else t.get('m12',0)}px",f"width:{sz.get('x',0)}px",f"height:{sz.get('y',0)}px",f"opacity:{n.get('opacity',1)}"]
 fills=n.get('fillPaints',[]);solid=next((p for p in fills if p['type']=='SOLID' and p.get('visible',True)),None);im=next((p for p in fills if p['type']=='IMAGE'),None)
 if solid and typ!='VECTOR':styles.append(('color:' if typ=='TEXT' else 'background:')+color(solid))
 if n.get('cornerRadius'):styles.append(f"border-radius:{n['cornerRadius']}px")
 stroke=next((p for p in n.get('strokePaints',[]) if p['type']=='SOLID'),None)
 if stroke:styles.append('border:1px solid '+color(stroke))
 body=''
 if im:
  hs=''.join(f'{v:02x}' for v in im['image']['hash'].values());body=f'<img src="images/{hs}" style="width:100%;height:100%;object-fit:cover;border-radius:inherit">'
 if typ=='TEXT':
  styles.extend([f"font-family:{n.get('fontName',{}).get('family','Inter')}",f"font-size:{n.get('fontSize',16)}px",f"font-weight:{600 if 'Bold' in n.get('fontName',{}).get('style','') else 400}",f"line-height:{n.get('lineHeight',{}).get('value',24)}px",'text-align:'+n.get('textAlignHorizontal','LEFT').lower()]);body=html.escape(n.get('textData',{}).get('characters',''))
 if typ=='VECTOR':body='<img src="../site/assets/images/hgp-mark.svg" style="width:100%;height:100%">'
 for c in sorted(ch.get(key(n['guid']),[]),key=lambda x:x['parentIndex']['position']):body+=render(c)
 if typ=='INSTANCE':
  sym=m.get(key(n.get('symbolData',{}).get('symbolID',{'sessionID':-1,'localID':-1})))
  if sym:
   for c in sorted(ch.get(key(sym['guid']),[]),key=lambda x:x['parentIndex']['position']):body+=render(c)
 return '<div data-node="'+key(n['guid'])+'" style="'+';'.join(styles)+'">'+body+'</div>'
for id,name,height in [('25:26386','desktop',3818),('25:40492','mobile',5310)]:
 markup=render(m[id],True);Path(f'figma-local/reference-{name}.html').write_text('<!doctype html><meta charset="utf-8"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Lora&display=swap" rel="stylesheet"><style>*{box-sizing:border-box}body{margin:0;background:#fbf8f3}div{position:absolute}body>div{height:'+str(height)+'px!important}</style>'+markup,encoding='utf-8')
# Preserve the precise extracted layer evidence for future comparison.
relevant=[]
def collect(n):
 relevant.append(n)
 for c in ch.get(key(n['guid']),[]):collect(c)
collect(m['25:26386']);collect(m['25:40492'])
Path('figma-local/homepage-nodes.json').write_text(json.dumps(relevant,ensure_ascii=False,indent=2),encoding='utf-8')
