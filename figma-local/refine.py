from pathlib import Path
p=Path('tests/browser_check.cjs');s=p.read_text(encoding='utf-8-sig').replace("new Event('input')","new Event('input',{bubbles:true})");p.write_text(s,encoding='utf-8')
p=Path('site/index.html');s=p.read_text(encoding='utf-8').replace('<div class="footer-contact">','<div class="footer-contact"><button class="mobile-zalo" data-info="social">Zalo ↗</button>');p.write_text(s,encoding='utf-8')
p=Path('figma-local/reference.py');s=p.read_text(encoding='utf-8-sig').replace("if solid:styles.append", "if solid and typ!='VECTOR':styles.append");p.write_text(s,encoding='utf-8')
