# Phase 5 — Master visual refinement & customer frontend

Starting commit: **`b18e072467e1966cf66321b39a922e5695fc24f3`**, confirmed against fetched `origin/main` with a clean worktree. Checkpoint: `checkpoint/before-phase5`. This delivery remains a static, frontend-only customer experience: 43 routes and 67 mapped states. It does not imply customer design approval or production deployment.

## Visual direction and implementation

**HGP — Warm Architectural Luxury:** retain the original cream/brown palette, self-hosted Lora/Inter, supplied imagery and homepage section order. Photographs, warm rules and editorial spacing carry the hierarchy. Primary actions remain clear; decorative containers and repeated filled pills are reduced.

| Area | Result and rationale |
| --- | --- |
| Header / More / drawer | Existing breakpoint retained after responsive checks. Active More destinations now mark their parent; mobile active links are clearer. Panel corners follow the 2px system, shadow is quieter and short-height panels scroll. Both pointer guards are unchanged. |
| Hero, all three slides | Calmer responsive headline scale and shorter small-screen hero reveal the next section sooner. Original images/crops, priority loading, decoded swaps, keyboard/touch controls and manual operation remain. All slides were captured and checked in both engines. |
| Homepage | Underlined collection filters and an open ruled starting section distinguish browsing from the final tonal consultation CTA. Existing photographic service/project composition is retained rather than replaced merely for novelty. |
| Catalog / saved / search | In-place accent-insensitive keyword refinement combines with room and material filters. Clear restores all 12 samples. Existing saves, Vietnamese global search, suggestions, empty and storage-fallback states remain. |
| All 12 product details | Mobile titles lead the photographs. Desktop keeps the image/copy split. Main images open the native viewer directly; secondary photo/save actions remain. Related samples, source copy and illustration labels are preserved. |
| Viewer | Full-image `contain`, real zoom/pan, swipe, keyboard and focus return remain. Loading feedback is visible; failed-image retry controls sit outside clickable image containers and remain visible inside the viewer. Single-image navigation stays hidden. |
| Services | Five detail pages vary image/copy proportions and link to existing material/process resources and related services. Short verified copy is not padded with invented promises. |
| Projects | Large illustrative imagery and album controls remain, with direct opening from the principal photograph. No customer, location or completed-project claim was added. |
| Journal | Wide opening photograph, narrower centered reading column and a real related article replace the product-style two-column reading layout. Listing copy explains its actual purpose. |
| Materials / process | Three material comparisons use existing matched sample images and supplied descriptions; links open the correctly filtered catalog. The process is a numbered sequence of the four supplied steps. |
| Needs / estimate | Completed steps are marked. Native choice controls gain quieter selected surfaces and source-backed room descriptions. Prior selections are available in a named disclosure, so fields are reached sooner. Office/multiple-item retention and local text preview/download remain. No price is calculated. |
| Consultation | Required fields are labelled; content placeholder gives useful guidance. Stale error associations clear on editing, and return-to-edit focuses the first field. Context remains visible on desktop and expandable below the form on mobile. Review/consent/local-only ending are unchanged in meaning. |
| Footer | Visible brand mark, phone, email, verified address and Maps link. Navigation expands separately; copyright, policy links and required attribution stay visible while collapsed. Duplicate brand/contact blocks were removed from the expanded area. |
| Assets / system | Real WebP dimensions replace assumed 1200×800 attributes/descriptors. Product-card `sizes` follows its actual column density. Shared focus, error and layer tokens centralize common treatments. No framework or production dependency was added. |

See [the audit](PHASE5-VISUAL-AUDIT.md) for observations and causes, and [the component conventions](DESIGN-SYSTEM.md) for maintenance rules. Canonical business/sample content is unchanged in `design21.json`; the builder composes the new layouts from that source.

## Visual review evidence

- [Interactive before/round1/after review](../tests/phase5/review/index.html): filters by page family and device, before/after comparison and links to full-page final captures.
- `tests/phase5/before/`: all 43 routes at 1280×800 and 390×844, plus full-page captures of six main families.
- `tests/phase5/round1/`: all 43 routes recaptured and reviewed after initial implementation.
- `tests/phase5/after/`: all 43 routes with viewport and full-page desktop/mobile captures.
- `tests/phase5/states/` and `review/current-*.jpg`: 134 fresh mapped-state captures and 12 state contact sheets. These are local runtime screenshots, not Figma exports or pixel-diff certification.

Round 1 review found excessive image height in the new material/process layouts: HTML image height attributes required explicit `height:auto` in those components. Round 2 corrected this, compacted mobile consultation context, removed duplicated footer branding, and ensured failed-image actions do not nest inside clickable media. The final route and state sheets were reviewed for composition, title wrapping, image presentation and Vietnamese diacritics. The opening image, body, related content and footer were also inspected in full-page captures for the changed page families.

Sample comparisons:

| View | Before | After |
| --- | --- | --- |
| Mobile product hierarchy | [Before](../tests/phase5/before/mobile-mau-noi-that_tu-trang-tri-lien-vach_.jpg) | [After](../tests/phase5/after/full-mobile-mau-noi-that_tu-trang-tri-lien-vach_.jpg) |
| Article layout | [Before](../tests/phase5/before/desktop-kien-thuc_do-bep-truoc-khi-dat-tu_.jpg) | [After](../tests/phase5/after/full-desktop-kien-thuc_do-bep-truoc-khi-dat-tu_.jpg) |
| Materials | [Before](../tests/phase5/before/mobile-vat-lieu_.jpg) | [After](../tests/phase5/after/full-mobile-vat-lieu_.jpg) |
| Process | [Before](../tests/phase5/before/mobile-quy-trinh_.jpg) | [After](../tests/phase5/after/full-mobile-quy-trinh_.jpg) |
| Consultation / footer | [Before](../tests/phase5/before/full-mobile-tu-van_.jpg) | [After](../tests/phase5/after/full-mobile-tu-van_.jpg) |

## Browser and functional verification

Fresh evidence is collected in `tests/phase5/`; the [coverage table](FRONTEND-COVERAGE.md) links to the new 67-state results. Historical Phase 3/4 reports are not used as substitutes.

| Check | Evidence |
| --- | --- |
| 43 routes, links/assets, unique IDs, one H1, noindex | `python audit_site.py` |
| Generated output is stable on rebuild | [build-results.json](../tests/phase5/build-results.json), 45 generated files including 43 HTML pages |
| Existing functional, header, keyboard, 134-state capture, edge-case and stability suites | [regression-results.json](../tests/phase5/regression-results.json) and fresh individual result files |
| All 43 routes in Chrome and WebKit at every requested width | [matrix-results.json](../tests/phase5/matrix-results.json), 1,548 route/configuration checks |
| New interactions, all-route More, short-height links, three slides, footer and image retry | [interaction-results.json](../tests/phase5/interaction-results.json) |
| Failed album image followed by another image, then a second failure/retry | [viewer-failure-results.json](../tests/phase5/viewer-failure-results.json), Chrome and WebKit |
| Final related-service grid refinement | [service-results.json](../tests/phase5/service-results.json), overview + five details at 320/390/768/1280/1920px, with refreshed captures |
| WebKit touch journey, viewer, Office and local-only contact | [webkit-results.json](../tests/phase5/webkit-results.json) |
| Repeated touch → product → consultation → Back → Forward and fresh browser downloads | [history-results.json](../tests/phase5/history-results.json), five repetitions at each of 390/1280px in each engine, plus actual download events and UTF-8 contents |

Widths: **320, 360, 375, 390, 414, 430, 768, 820, 1024, 1280, 1366, 1440, 1536, 1920px**. Additional 844×390 landscape, 1280×480 short desktop, 1024×640 and 853×533 CSS viewport zoom equivalents. The matrix checks horizontal overflow, semantic headings, clipping in constrained text containers and visible footer essentials/credit. It complements visual review; it cannot prove the absence of every possible glyph/overlay defect.

QA notes: the initial result collector referenced a nonexistent legacy filename; it was corrected and fresh evidence was collected. A forced failed-image case initially reused WebKit's cached image; using a distinct test URL exercised a real aborted request and successful retry. One WebKit catalog tap timed out in the longer added suite; isolated reproduction and the complete rerun passed. The focused history suite waits for image/font stability and repeats the journey across both widths/engines. No unverified runtime workaround was introduced for that intermittent test observation.

## Lighthouse mobile — actual new measurements

Lighthouse **13.8.0**, Windows HeadlessChrome **132.0.0.0**, local HTTP; default mobile simulated throttling: RTT 150ms, throughput 1638.4Kbps, CPU slowdown 4×, 412×823 at device scale 1.75. Two sequential runs per family after browser workloads completed; every raw JSON report is retained under `tests/phase5/lighthouse/`. Both scores are shown, without selecting a best run.

| Page | Performance, run 1 / 2 | Accessibility | Best Practices | LCP seconds, run 1 / 2 | CLS |
| --- | ---: | ---: | ---: | ---: | ---: |
| Home | 92 / 94 | 100 / 100 | 100 / 100 | 2.634 / 2.641 | 0 / 0 |
| Catalog | 97 / 97 | 100 / 100 | 100 / 100 | 1.962 / 2.114 | 0 / 0 |
| Product | 96 / 97 | 100 / 100 | 100 / 100 | 2.266 / 2.113 | 0 / 0 |
| Service | 97 / 98 | 100 / 100 | 100 / 100 | 2.114 / 2.051 | 0 / 0 |
| Project | 91 / 97 | 100 / 100 | 100 / 100 | 2.128 / 2.111 | 0 / 0 |
| Consultation | 98 / 99 | 100 / 100 | 100 / 100 | 1.662 / 1.665 | 0 / 0 |
| Article | 90 / 97 | 100 / 100 | 100 / 100 | 1.978 / 1.962 | 0 / 0 |
| Materials | 97 / 97 | 100 / 100 | 100 / 100 | 2.345 / 2.413 | 0 / 0 |

[All measurements](../tests/phase5/lighthouse/results.json). Performance ≥90, Accessibility/Best Practices ≥95 and CLS ≤0.1 were met in these runs. **Home LCP exceeds the 2.5s goal in both runs**. Its LCP is the prioritized mobile hero; discovery checks pass, but render/network timing remains above the target in this local simulated environment. No additional compression was applied to sacrifice image quality for a score. SEO stays 63 with noindex preserved. These are lab results, not production/field measurements or evidence that every route meets the same timings.

Measurement boundary: these runs follow the main layout/asset refinement. Later isolated fixes clear a previous image's error message when changing viewer photos, and restrict the five-card service-list composition to the overview so two related services align normally. Both fixes have targeted browser evidence; Lighthouse was not rerun for those final changes.

## Source changes and limits

Customer source: `templates/home.html`, `scripts/build_frontend.py`, `site/assets/css/hgp.css`, `pages.css`, `site/assets/js/pages.js`; generated HTML and CSS hashes are rebuilt. `main.js` and the navigation guards are unchanged. Added QA/report scripts are development-only. No temporary profile, dependencies, ZIP, fullstack source or database data is part of delivery.

Windows Chrome and WebKit mobile emulation were tested. Physical Safari/iOS, a real virtual keyboard/notch, browser-toolbar zoom and screen-reader operation were not tested. Firefox was not available in the local browser installations. A first direct request to an arbitrary missing URL still depends on host error-document configuration; the branded 404 route and client fallback are tested, with hosting unchanged.

Some supplied images, especially the 1006×575 kitchen-island source, have limited detail when enlarged; no artificial higher-resolution scene was invented. Business approval is still needed for the existing contact details, image rights, service wording, draft policies and final visual direction as listed in `FRONTEND-DATA-REVIEW.md`. Unapproved prices and social URLs remain unpublished. Contact/free text stays in memory, never URLs/logs/browser storage; only allowlisted sample/interior choices persist. No backend, transmission, authentication, admin, hosting or DNS change was introduced.
