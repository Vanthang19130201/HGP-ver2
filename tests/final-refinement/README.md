# Local frontend refinement — 2026-12-18

Baseline: `80694da`, matching `origin/main` when fetched. Checkpoint: `checkpoint/before-final-staging-80694da`. Changes remain local; no commit, push, ZIP, backend or deployment.

Fixed reproduced issues: live/suggested search missing from URLs; duplicate gallery history after closing; lost public consultation context on refresh; saved icons updating across tabs without updating the saved list; failed navigation discarding a private draft. Normal link failures now offer retry while retaining the current document. Native direct loads and failed Back/Forward fetches still depend on browser network recovery.

Visual changes: rounded Menu feedback, balanced mobile Hero title, compact eight-choice catalog, paired mobile category/service controls, intentional footer email wrapping and accessible labels/heading order. Smaller Hero and medium WebP variants retain the original assets for large displays/gallery zoom. Removed verified obsolete collapsed-filter CSS.

Fresh checks:

- `matrix-results.json`: 48 routes × 18 viewport configurations × Chrome/WebKit/Firefox = 2,592 checks; no overflow, clipped tested headings or unexpected JS/HTTP errors. Includes all 14 requested widths, landscape, short desktop and CSS viewport zoom equivalents.
- `regression-results.json`: all six core suites passed. Image failure fixture now blocks medium variants; carousel retry waits for decoded recovery rather than a fixed 200 ms.
- `coverage-results.json`: 67 mapped customer states per desktop/mobile, 134 fresh captures in `states/`.
- `history-results.json`: 51 checks; `journey-results.json`: 81 checks across three engines, including abnormal inputs, actual downloads, slow/failed navigation and cross-tab list changes.
- `results.json`: 80 Phase 6 checks; `interaction-results.json`: 56; `customer-results.json`: 100; `layout-results.json`: 18 header/footer configurations. Viewer failure recovery also passed.
- Builder, `audit_site.py`, JS syntax checks and Git whitespace checks passed. Historical evidence was restored after copying fresh output here.

Lighthouse 13.8 mobile, local static server, simulated throttling, one final run per page (scores vary by run):

| Page | Performance | Accessibility | Best practices | LCP | CLS |
| --- | ---: | ---: | ---: | ---: | ---: |
| Home | 92 | 100 | 100 | 2.859 s | 0.0000 |
| Catalog | 95 | 100 | 100 | 2.562 s | 0.0132 |
| Product | 92 | 100 | 100 | 2.784 s | 0.0000 |
| Consultation | 95 | 100 | 100 | 2.260 s | 0.0002 |

The baseline home run scored 80 with 4.507 s LCP. Raw reports remain beside this file. Some mobile LCP measurements remain above 2.5 s; static-server caching/compression was not changed.

Actual visual review covered `before/`, `round1/` and `after/`, including desktop/mobile homepage, catalog, product, service, article and network-error dialog. Screenshots are implementation renders, not Figma exports or customer approval.

Limits: Windows browser engines and emulation; no physical iOS/Android keyboard, OS share sheet, browser-toolbar zoom or screen-reader operation. Clipboard content tests use a controlled stub; denied permission/manual fallback is tested. External phone/social apps were not operated. Forms prepare content locally and do not send requests.

Preview: http://localhost:8080/ (`python -m http.server 8080 --directory site`).
