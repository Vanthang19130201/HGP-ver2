exec(open('figma-local/tree.py',encoding='utf-8-sig').read().split("walk('25:26386')")[0])
for id in ['25:26616','25:26634','58:11487','25:26310']:
 n=m[id];print(id,{k:v for k,v in n.items() if k in ['textAlignHorizontal','textAlignVertical','letterSpacing','cornerRadius','fillPaints','strokePaints','fontSize']})
for n in nodes:
 if n['guid']['sessionID']==25 and n.get('type')=='FRAME' and ('slide2' in n.get('name','') or 'slide3' in n.get('name','')):print(key(n['guid']),n['name'])
