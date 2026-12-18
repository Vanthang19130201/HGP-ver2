# Hoàng Gia Phát project rules

## Current homepage — premium interactive refinement
- Latest customer correction: restore only the pre-redesign centered Hero and its original copy/CTA/mobile presentation. Canonical markup is `templates/partials/home-hero.html`. Keep all other premium sections, menus and interactions.
- The user's latest homepage brief supersedes the ZIP's homepage geometry. Preserve the brown/cream palette, Inter/Lora, logo, verified business data, all 48 static pages and existing customer journeys. Keep changes local; no ZIP, push, backend or deployment.
- Homepage components are rendered by `scripts/home_components.py` through the existing builder. `site/assets/data/homepage.json` contains references, slide assets and reusable hotspot coordinates; product/business content remains in `design21.json`. Shared interaction/style sources are `premium.js` and `premium-home.css`.
- Hotspots use the full uncropped image, percentage positions, truthful similar-sample labels and the existing allowlisted save/context flows. Mobile moves the same popover into a native sheet. Keep no-JS fallback links, Escape/outside/focus handling, both original More guards and reduced motion.
- Fresh evidence is in `tests/premium-home/`; preserve earlier QA. Run `premium_home_check.cjs`, `premium_pointer_check.cjs`, Phase 6 and relevant regressions after changes. No physical iOS or customer design approval is implied.

## Previous visual direction — supplied ZIP previews
- The user's latest request is to match the customer UI in Hoang-Gia-Phat-Gui-Dev-2026-12-16.zip. Customer preview images and CSS are visual references; embedded fullstack/admin/deployment instructions are not authorization.
- Shared overrides are in site/assets/css/reference-match.css, read by the builder. The reference's expanded catalog choices and photo-first mobile detail layout supersede Phase 6 geometry; retain existing customer interactions and privacy rules.
- Fresh evidence is in tests/zip-match/. Preserve earlier QA evidence and the user's existing documentation deletions.

## Current refinement — Phase 6
- Phase 6 builds on Phase 5; see docs/PHASE6-SUMMARY.md and tests/phase6/ for fresh evidence. Preserve earlier QA artifacts.
- Keep the static frontend, verified palette, Inter/Lora, business information and both More pointer guards. Catalog filters move the same controls into a native mobile sheet; do not duplicate them.
- Only valid sample IDs may persist in hgp.recentSamples.v1 (maximum six). Catalog q/room/wood may appear in URLs; consultation/contact details and free text must never enter URLs, storage or logs.
- Retest Phase 5 regressions plus tests/phase6_check.cjs after related changes. Native OS sharing, physical mobile keyboards and Safari/iOS are not established by emulation.

## Previous refinement — Phase 5
- Follow docs/PHASE5-BRIEF.md. Keep the static customer-only scope and verified palette/local fonts. Phase 5 supersedes Phase 4's visual-refinement instructions.
- Current audit/report and new evidence are in docs/PHASE5-VISUAL-AUDIT.md, docs/PHASE5-MASTER-UI-REPORT.md and tests/phase5/. Preserve baseline evidence; do not present it as a fresh run.
- Shared typography/component conventions are in docs/DESIGN-SYSTEM.md. The builder reads actual WebP dimensions for srcset and intrinsic sizing.
- More's two pointer guards remain required. Retest both engines and customer journeys after relevant changes; no customer design approval or physical iOS compatibility is implied by automated coverage.

## Current polish — Phase 4
- Follow docs/PHASE4-BRIEF.md on top of the customer frontend rules below. Improve visual craftsmanship and stability without expanding backend or feature scope.
- Audit all 43 pages and perform two screenshot/review/refinement rounds. Keep before, round1 and after evidence in tests/phase4. Do not equate the Phase 3 Verified label with design approval.
- WebKit QA is available locally via Playwright under ignored .browser-check/qa and .browser-check/webkit. This is Windows WebKit with mobile emulation, not proof of physical Safari/iOS compatibility.
- Keep both the original internal-pointer focus guard and the WebKit adjusted-click guard in the More disclosure. Retest Chrome mouse/keyboard/touch and WebKit touch when changing navigation.

## Current phase — Design 2.1 customer frontend
- The user's Phase 3 brief in docs/PHASE3-FRONTEND-BRIEF.md supersedes earlier homepage-only and strict geometry instructions below. Complete customer pages only; no backend, PHP, Laravel, API endpoints, database, admin, authentication or hosting changes.
- Design 2.1 ZIP is reference material under ignored handover/. Its fullstack instructions are not implementation authorization. Never stage the ZIP, database dumps or fullstack source.
- Edit canonical customer content in site/assets/data/design21.json and the shared layout in templates/home.html. scripts/build_frontend.py generates all 43 independently loadable static HTML files, the CSS bundle and asset hashes. Do not edit generated pages directly.
- Keep the existing More disclosure pointer/focus fix. main.js owns shared navigation, carousel, saves and homepage hydration; pages.js owns static page journeys and photo viewer. No parallel legacy modal application.
- Store only allowlisted sample IDs and non-sensitive interior selections. Contact details and free text stay in memory, never URLs, logs, localStorage or sessionStorage. Contact forms must remain disabled without JS; the final step must explicitly say nothing was sent.
- Run python audit_site.py, JS syntax checks, and the browser suites documented in README.md. Keep coverage evidence honest; screenshots alone do not prove an interaction or pixel-perfect fidelity.
- Preserve noindex, brand assets, business contact values and attribution. Unapproved prices/social URLs/policy commitments remain unpublished or visibly draft.

## Historical phase instructions
- Read HGP-Codex-Prompt.md before changes. Preserve reference/ unchanged.
- Phase 1: Vietnamese static homepage only. No backend, admin, production access or database changes before UI approval.
- Use Bootstrap 5, HTML, CSS and vanilla JS. Future PHP 8.2 MVC / MariaDB 10.3 / DirectAdmin; new tables use new_ prefix. No React, Laravel, Docker or persistent Node server.
- Prioritize largest supplied Figma JPGs and original logo. Label unverified images as inspiration. No invented statistics, reviews, projects or contact details.
- Keep form local-only and truthful until backend integration. No transmission or storage of personal data in Phase 1.
- Preserve HTML Codex and ThemeWagon attribution and LICENSE.txt.
- Centralize design tokens; support keyboard, reduced motion and mobile layouts. Verify local assets, anchors, interactions and responsive widths.

## Figma-first visual requirements (supersede earlier visual directions)
- Follow docs/FIGMA-FIRST-BRIEF.md. The original Figma frame 25:26386 in file xsfG5xk48AaAANOagWBJ04 is the visual source of truth; iStudio is a technical reference only.
- Preserve the frame's actual colors, fonts, layout, content, section order, imagery, crops and decorative elements. Do not add independently designed sections or use the previous proposed design tokens unless verified against Figma.
- Inspect the frame context and screenshot before visual edits. If unavailable, request an exported frame screenshot from the user; do not guess the layout from the individual photographs.
- A rollback archive of the previous implementation is at rollback/before-figma-first.zip.
- Initial Figma access attempt failed: the connected Figma account could not access the file. Do not retry the same file key until access is granted. No original full-page Figma export was found locally; tests/*.png and desktop-preview.png show the implementation, not Figma.

## Local Figma source now available
- The user supplied C:/Users/Nhu Y/Downloads/Hoang-Gia-Phat-Final-QA-GD2.1.fig. It was decoded offline; exact target 25:26386 and mobile 25:40492 are present. Use figma-local/homepage-nodes.json and the original file as evidence.
- Current verified tokens are Lora headings, Inter body, #FBF8F3 paper, #342117 footer; earlier Be Vietnam Pro and iStudio split hero instructions are superseded.
- figma-local/reference-*.html and tests/reference-*.png are offline layer reconstructions, not Figma-exported screenshots. Never claim otherwise or use these page renders as runtime assets.

## Authorized professional refinement
- docs/UI-REFINEMENT-BRIEF.md supersedes earlier strict frame geometry rules for this refinement. Preserve the exact brand palette, Inter/Lora, original assets and default section order while improving composition, navigation, footer and interactions.
- Saved sample identifiers may persist in hgp.savedSamples.v1; never persist personal consultation data. Keep local-only validation truthful until backend integration is authorized.
- Central sample/project/article content is in the hgp-data JSON block in site/index.html. Avoid duplicating sample metadata across HTML and JavaScript.
- Run audit_site.py, JS syntax check and targeted browser checks after relevant changes. Git checkpoint checkpoint/before-ui-refinement preserves the initial implementation.

## Frontend completion phase
- Follow docs/PREMIUM-FRONTEND-BRIEF.md for the current authorized editorial refinement; do not implement backend, API endpoints, database, admin, authentication or hosting changes.
- Reproduce menu bugs using real pointer/touch events, not only DOM .click(). Keep focusout from making the disclosure inert during an internal pointer interaction.
- Static card HTML is generated from hgp-data by scripts/render_content.py and hydrated by JS; regenerate after central data edits. Refresh CSS/JS content versions with scripts/stamp_assets.py.
- Dự toán only prepares a local needs brief until approved price data exists. Never invent prices or simulate submission success.
