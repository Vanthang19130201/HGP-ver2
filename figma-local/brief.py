exec(open('figma-local/tree.py',encoding='utf-8-sig').read().split("walk('25:26386')")[0])
def brief(id,level=0):
 n=m[id];t=n.get('transform',{});sz=n.get('size',{});extra=''
 if n['type']=='TEXT':extra=f" font={n.get('fontName')} {n.get('fontSize')} line={n.get('lineHeight')} text={n.get('textData',{}).get('characters')}"
 if n['type']=='INSTANCE':extra=' SYMBOL='+key(n['symbolData']['symbolID'])
 if any(x.get('type')=='IMAGE' for x in n.get('fillPaints',[])):extra+=' IMAGE='+''.join(f'{v:02x}' for v in next(x for x in n['fillPaints'] if x['type']=='IMAGE')['image']['hash'].values())
 print(' '*level,id,n['type'],n.get('name'),f"({t.get('m02',0)},{t.get('m12',0)}) {sz}",extra)
 for c in sorted(ch.get(id,[]),key=lambda x:x['parentIndex']['position']):brief(key(c['guid']),level+1)
brief('25:26386')
print('HEADER');brief('25:26296')
print('MOBILE TARGETS')
for n in nodes:
 if n.get('type')=='FRAME' and n.get('size',{}).get('x')==390 and 'home' in n.get('name','') and n['guid']['sessionID']==25:print(key(n['guid']),n['name'])
