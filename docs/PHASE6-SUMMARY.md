# Phase 6 — UI/UX and customer interactions

Baseline: `c28cb8e`; checkpoint: `checkpoint/before-phase6`. Frontend only; original palette, local Inter/Lora, photographs, verified contact information, attribution and noindex retained.

- Catalog: compact search, horizontal desktop filters, mobile bottom sheet, counts/chips/reset/result action, accent-insensitive search, q/room/wood URLs and Back/Forward scroll restoration. At 390×844 the first photograph is fully visible with filters closed.
- Header/hero/footer: aligned logo/badge/actions, 360px More panel, shorter descriptions, preserved pointer/keyboard guards, brighter hero overlays and mobile crops, quieter footer spacing.
- Details: one image opener, share/copy/manual fallback, weighted related samples, recent horizontal rail with at most six unique valid IDs and clear history.
- Customer actions: contextual call/consult bar after primary CTA passes; hidden at footer, dialogs, inputs and detected keyboard shrink. Back-to-top, save/remove undo, confirmed bulk clear, cross-tab bookmark counts.
- Forms: inline first-error focus, retained edits, contextual sample/service/project information and estimate details in summaries. Personal details/free text remain in memory. Preparation explicitly sends nothing; no prices invented.

## Verification — 17 December 2026

- Builder regenerated 43 pages; repeat build was identical. `audit_site.py` and both JavaScript syntax checks passed.
- All six Phase 5 core regression suites passed. Additional interaction, WebKit route, repeated history/download and consecutive viewer-failure suites passed.
- 80 Phase 6 assertions passed across Chrome/WebKit, including real touch navigation, URL/scroll restoration, share fallback, valid-ID history, undo/confirmation, contextual CTA visibility, inline errors and long-query overflow.
- Responsive matrix: 1,032 configurations, both engines, 43 routes; widths 320/390/430/768/1024/1280/1440/1920, landscape, short desktop and two CSS zoom equivalents.
- Fresh captures cover 67 customer states per device (134 frames). All 12 contact sheets directly reviewed; representative before/after screenshots retained. Refinements after review include catalog alignment, compact recent rail, centered badge and footer still capture.
- Evidence: [interaction results](../tests/phase6/results.json), [matrix](../tests/phase6/matrix-results.json), [core regressions](../tests/phase6/regression-results.json), [67-state captures](../tests/phase6/coverage-results.json), [before](../tests/phase6/before/), [after](../tests/phase6/after/), [review sheets](../tests/phase6/review/).
- Final quiet Lighthouse mobile runs: home Performance 93 / Accessibility 100 / Best Practices 100, LCP 2.79s; catalog 95 / 100 / 100, LCP 2.42s; CLS 0 on both. The catalog ARIA-label issue found during measurement was corrected and rechecked. [Measurement settings/results](../tests/phase6/performance.json). One final run per page, local simulated throttling, not field measurements; home LCP remains above 2.5s. SEO 63 reflects preserved noindex.

Limits: Windows Chrome/WebKit and mobile emulation; physical Safari/iOS, actual soft keyboards and native OS share sheets remain unverified. Native share/clipboard branches use controlled browser stubs. Automated checks and screenshot review do not imply customer design approval. No production deployment.
