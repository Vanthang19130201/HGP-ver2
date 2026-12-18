# Premium interactive homepage — local review

Latest customer correction: only the Hero was restored to its previous centered layout, original wording, rounded CTA and brown mobile text panel. `hero-restored/` contains fresh Chrome/WebKit/Firefox checks at 390/1440px. Non-Hero homepage markup was verified unchanged. The screenshots and Lighthouse runs below predate this correction.

The latest homepage direction supersedes the earlier ZIP homepage geometry. Brown/cream, Lora/Inter, logo, business data and all 48 static customer pages are retained. No backend, hosting change, ZIP, commit or push.

Implemented: room/service mega menus and mobile accordions; compact scrolling header; manual crossfade Hero with indicators/swipe/keyboard; room explorer; three data-linked hotspots with a native mobile sheet and no-JS links; material selection; sourced project thumbnails/fullscreen album; workshop story; six sourced workflow steps; three-article journal; consolidated consultation choices and footer room links.

Data: `site/assets/data/homepage.json` references existing records. Hotspot coordinates use the full uncropped image; similar samples are explicitly labeled. No material simulation, invented figures, prices, testimonials or company commitments. Before/after construction imagery is omitted because a verified matching pair is unavailable.

Fresh verification:

- `matrix-results.json`: 48 pages × 13 viewport configurations × three engines = **1,872** checks. Nine requested widths plus landscape, short desktop and CSS viewport zoom equivalents. No unexpected JS/HTTP errors in this matrix.
- `interaction-results.json`: **156** new homepage checks; `pointer-results.json`: **27** hover/focus/resize/motion checks, including actual Chrome DevTools touch swipe.
- `regression/`: six core regression suites passed; **67 states per desktop/mobile**, 134 captures. More's original guards also passed across all 48 pages in Chrome/WebKit.
- Phase 6: 80 checks; search/gallery history: 51; customer journeys/privacy/retry: 81; customer review: 100; header/footer: 18 viewport configurations plus two context checks.
- Builder, `audit_site.py`, JS syntax and Git whitespace checks passed. Previous QA directories were preserved after fresh results were copied here.

| Lighthouse local run | Performance | Accessibility | Best practices | LCP | CLS |
| --- | ---: | ---: | ---: | ---: | ---: |
| Mobile | 88 | 100 | 100 | 3.163 s | 0 |
| Desktop | 98 | 100 | 100 | 1.007 s | 0 |

Raw reports: `lighthouse-mobile.json`, `lighthouse-desktop.json`. These are individual simulated local runs, not field performance. Mobile loading remains a limitation; hosting caching/compression was not changed. Some source photographs have limited resolution.

Visual evidence: `before/`, `round1/`, `round2/`, final `after/`; actual screenshot review included all three Hero images, mega menu, hotspots, projects, materials, desktop and mobile layouts. Screenshots are implementation renders, not design approval.

Limits: Windows Chrome/WebKit/Firefox and emulation; physical iOS, OS sharing/clipboard and virtual keyboards are not established. Forms still prepare content locally and send nothing to the business.

Preview: http://localhost:8080/
