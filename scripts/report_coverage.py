"""Compile per-frame coverage only from recorded browser results and screenshots."""
from pathlib import Path
import json,sys
root=Path(__file__).resolve().parents[1]
states=json.loads((root/'docs/design21-states.json').read_text(encoding='utf-8'))
phase='phase5' if '--phase5' in sys.argv else 'phase3'
evidence='tests/'+phase
qa=json.loads((root/evidence/'coverage-results.json').read_text(encoding='utf-8'))
functional=json.loads((root/evidence/'functional-results.json').read_text(encoding='utf-8'))
assert not qa['errors'] and not functional['errors']
assert all(c['passed'] for c in functional['checks'])
results={(r['state'],r['device']):r for r in qa['results']}
assert len(results)==134
def implemented(k):
 if k in ['home','slide2','slide3']:return 'Premium home; optimized photographic hero; manual carousel with keyboard/touch'
 if k=='menu':return 'Shared desktop disclosure / mobile accordion; internal pointer focus fix retained'
 if k=='404':return 'Branded static 404 page with real recovery links; direct server fallback deferred'
 if k in ['services'] or k.startswith('s') and k[1:].isdigit():return 'Shared static service listing/detail, source copy/image, contextual needs and consultation'
 if k=='catalog':return '12 samples, combined keyword/room/material filters, counts, clear/empty, save and detail links'
 if k=='saved':return 'All 12 save IDs, legacy bookmarks retained, empty/remove/clear and storage fallback'
 if k.startswith('item'):return 'Shared static detail; material/category/body/tip; save, contextual consultation and related samples'
 if k.startswith('photo'):return 'Native modal viewer; real zoom/pan, close/Escape/focus return'
 if k in ['search','result']:return 'Independent live search; accented/unaccented tokens; suggestions, clear, count and empty states'
 if k in ['about','materials','process','faq','terms','privacy','warranty','blog','post0','post1']:return 'Independent static information/editorial page; source copy; policy drafts clearly labelled'
 if k in ['projects','project0','project1']:return 'Illustrative project list/detail; each 3-photo album, source copy, related samples and contextual consultation'
 if k.startswith('proj'):return 'Project album state; counter, previous/next, keyboard, horizontal touch swipe, related photo link'
 if k=='scope':return 'Separate building / scope / service allowlists; Office retained across journey'
 if k=='plan':return '7 multi-select areas + 5 individual items, in-memory note, return/edit retention'
 if k=='review':return 'Summary of selected building, scope, service, areas, pieces and saves; group edit links'
 if k=='download':return 'Readable preview and real UTF-8 text download; no server request'
 if k in ['estimate','cost']:return 'Per-item units/quantities, optional project area, material/finish, validation/edit/summary; no unapproved price'
 if k=='contact':return 'Local form beside needs summary; contextual sample/project/service; required-field and phone validation'
 if k=='confirm':return 'In-memory review, edit, required local-preparation consent; no PII in storage or URL'
 if k=='sent':return 'Adapted truthful ending: prepared on device, explicitly not sent; phone/email/copy actions'
 raise ValueError(k)
lines=['# Frontend coverage — Design 2.1','',
 'Baseline: `4858d1c89030972d0453d8274de7978736be3416`. Scope: 67 customer states, paired desktop/mobile (134 frames); 27 admin states excluded.',
 '', 'Verified means the implemented browser state passed its recorded checks and has a fresh screenshot at 1280 × 800 / 390 × 844. It does **not** mean pixel-perfect reproduction, production readiness or backend completion. Visual review and deliberate deviations are recorded in [the quality report](FRONTEND-QUALITY-REPORT.md).',
 '', 'Baseline Partial = a homepage/modal approximation existed; Missing = no independent page/state. All rows previously required dedicated static content or a complete customer journey.',
 '', '| State | Desktop ID | Mobile ID | Screen / source references | Runtime URL | Component | Baseline / gap | Implemented behavior | Status | Browser evidence / captures |',
 '|---|---|---|---|---|---|---|---|---|---|']
for s in states:
 d,m=results[s['key'],'desktop'],results[s['key'],'mobile']
 assert d['status']==m['status']=='Verified'
 assert all((root/r['screenshot']).is_file() for r in [d,m])
 refs=f"{s['title']}<br>{s['referenceDesktop']} / {s['referenceMobile']}"
 shots=f"[D](../{d['screenshot']}) / [M](../{m['screenshot']})"
 gap='No independent customer page/state' if s['baseline']=='Missing' else 'Homepage/modal approximation; dedicated route or complete journey pending'
 if s['key'] in ['home','slide2','slide3','menu']:gap='Existing premium homepage/disclosure; full customer-route integration and regression pending'
 lines.append(f"| {s['key']} | {s['desktop']} | {s['mobile']} | {refs} | `{d['url']}` | {s['component']} | {s['baseline']}; {gap} | {implemented(s['key'])} | Verified | {shots}; [recorded checks](../{evidence}/coverage-results.json) |")
lines+=['','## Explicit limits outside the 134 rendered states','',
 '- **Deferred:** routing a first direct HTTP request for an arbitrary missing URL to `404.html`. It requires a host/server error-document setting; hosting changes are not authorized. The branded page itself is verified.',
 '- **Deferred:** backend submission, business-approved prices/policies/social URLs, production publishing and administration. They are intentionally excluded.',
 '- **Partial:** zoom uses 125%/150% equivalent CSS viewports and device scale; actual browser-toolbar zoom and physical-device/screen-reader testing are not claimed.',
 f'- Full functional and responsive results: [functional-results.json](../{evidence}/functional-results.json). Captures are viewport frames matching the handover, not full-page pixel-diff certification.']
if phase=='phase5':lines[2:2]=['Latest evidence: fresh Phase 5 regression on the current frontend, starting from `b18e072`. See [Phase 5 master report](PHASE5-MASTER-UI-REPORT.md) for visual changes, browser matrix and measurement limits.','']
(root/'docs/FRONTEND-COVERAGE.md').write_text('\n'.join(lines)+'\n',encoding='utf-8')
print('Coverage: 67 paired states / 134 browser captures, each backed by recorded checks.')
