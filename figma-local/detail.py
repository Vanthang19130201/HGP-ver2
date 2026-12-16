exec(open('figma-local/tree.py',encoding='utf-8-sig').read().split("walk('25:26386')")[0])
for id in ['25:26299','25:26636','25:26638','25:26727','25:26308','25:40492','88:10505','88:10506']:
 n=m[id];print(id,json.dumps(n,ensure_ascii=False)[:2600])
print('blob',type(json.loads(Path('figma-local/document.json').read_text(encoding='utf-8'))['blobs'][0]))
