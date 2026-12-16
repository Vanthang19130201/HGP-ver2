# Hoàng Gia Phát — refined Figma-based homepage

Preview: http://localhost:8080/ (also compatible with Live Server at http://127.0.0.1:5500/site/index.html).

```powershell
python -m http.server 8080 --directory site
```

The website runs directly from `site/` with HTML5, Bootstrap 5 CSS and vanilla JavaScript. No installation, build step or Node production server is needed.

## Current implementation

The original Figma palette, Inter body/Lora headings, logo, photographs, Vietnamese homepage content and section order are preserved. The latest user-authorized refinement replaces the exact fixed frame geometry with responsive spacing, a fluid photographic hero, icon navigation and mobile drawer, a two-column project showcase, clearer service links, a complete business footer and a consultation CTA.

- `site/index.html`: semantic homepage, native dialogs, accessible drawer and a single `hgp-data` JSON block containing sample, project and article data.
- `site/assets/css/hgp.css`: 17 documented sections, centralized spacing tokens, responsive grids and reduced-motion behavior. No per-button nth-child width overrides.
- `site/assets/js/main.js`: named controllers for header, mobile navigation, carousel, collections, search, storage, categories, dialogs and consultation. Dynamic/user text uses DOM text/value properties rather than interpolated HTML.
- `site/assets/images/`: original photographs and extracted original SVG mark; unchanged by this refinement.
- `audit_site.py`: static local assets/anchors/headings/alt text and central dataset integrity audit.
- `tests/cdp.cjs`: dependency-free local Chrome test helper.
- `tests/refinement_check.cjs`: responsive and interaction checks.
- `tests/keyboard_check.cjs`: focus, keyboard, backdrop and directional swipe checks.
- `tests/refinement/`: before/after screenshots, dialog captures and JSON results.
- `docs/UI-REFINEMENT-BRIEF.md`, `docs/UI-REFINEMENT-REPORT.md`: requirements and delivery notes.

## Interactions and privacy

Save buttons on images and in dialogs synchronize with the header count. The `hgp.savedSamples.v1` localStorage key stores only the known identifiers `living`, `kitchen` and `bedroom`. Refresh restores selections; corrupted/blocked storage is handled without breaking the page. If storage is unavailable, the saved dialog explains the session-only fallback. Multiple tabs receive standard browser storage events.

Search matches actual samples, with or without Vietnamese accents, including normalization of đ/Đ. Results include thumbnails, category/material details and counts. Keyboard arrows and Enter work in search. Projects have separate records and dedicated detail content.

Category selection supports multiple choices, removal, clearing and transfer into consultation. Related dialogs have a Back control and preserve their route state; the external trigger is retained for focus restoration. Escape, backdrop dismissal, focus cycling, scroll locking and desktop/mobile resizing are supported.

The consultation form checks trimmed required values and phone format locally with Vietnamese inline errors. It never sends data or stores personal details. Draft data only lives in the dialog route state and is discarded on closing. `ConsultationForm.prepare()` is the future PHP integration boundary; no backend request is wired.

## Validation

```powershell
python audit_site.py
node --check site/assets/js/main.js
node tests/refinement_check.cjs
node tests/keyboard_check.cjs
```

Browser checks require Node 22+ with built-in WebSocket/fetch, installed Chrome at the Windows path in `tests/cdp.cjs`, and the preview server at port 8080. No npm dependencies are needed. They use isolated `.browser-check/` local browser data and known synthetic test input.

The final responsive run passed at 320, 360, 375, 390, 430, 768, 820, 1024, 1280, 1440 and 1920px. Effective 125% and 200% zoom layouts were tested using equivalent CSS viewport sizes/device scale; browser-toolbar zoom was not operated. Landscape, native keyboard events, focus containment/restoration, Escape/backdrop behavior, hash history, filters, accented/unaccented search, persistent saves, storage failures, category selection, form validation and carousel/swipe behavior passed. See the JSON result files for exact checks. Physical touch devices and screen readers remain untested.

## Rollback and remaining work

Local Git checkpoint: `checkpoint/before-ui-refinement` points to `a3c6ae6` before changes. No production deployment or database operation was performed. Original `reference/` files and local Figma evidence are preserved.

PHP 8.2 MVC/backend submission, CSRF, admin, CMS data and MariaDB `new_` tables remain future work. Contact values are retained pending business verification. No guessed Facebook/Zalo URLs are published. Support/article detail copy needs business editorial approval. Inter and Lora currently load from Google Fonts with system fallbacks.

The older `docs/FIGMA-FIDELITY.md` and layer reference captures document the prior exact-frame implementation; they are historical evidence, not an accuracy claim for this newly authorized refinement. HTML Codex/ThemeWagon attribution remains in the footer.

## Header dropdown update
The desktop Thêm disclosure now has a 320px floating paper panel with inline SVG icons, item descriptions, a separated contact row and a rotating chevron. On mobile it becomes an inline accordion inside the existing drawer. Existing palette, typography, logo, homepage sections and data remain unchanged.

Run `node tests/header_check.cjs` for targeted responsive/keyboard/dialog regression checks. All seven requested widths passed: 320, 375, 390, 768, 1024, 1280 and 1440px. See `tests/header/results.json`; desktop/mobile captures are `tests/header/open-1440.png` and `tests/header/open-320.png`. The test uses the existing local preview server and Chrome helper. Physical-device/screen-reader checks remain unperformed.

## Premium frontend completion (after b4b6dd2)

The latest delivery follows `docs/PREMIUM-FRONTEND-BRIEF.md`. See `docs/PREMIUM-FRONTEND-REPORT.md` for the verified menu root cause, design decisions, test coverage, before/after captures and limitations.

- Thêm now distinguishes pointer interaction inside its panel from keyboard focus leaving it; desktop mouse and native mobile touch are verified. CSS/JS links use content hashes to avoid stale assets.
- The photographic hero, spacing, typographic hierarchy, work categories, original-image cards, sample dialogs and footer have been refined without changing the brand palette or adding business claims.
- Dự toán prepares a local needs summary and transfers it into consultation; it does not fabricate a price or send data.
- Samples/projects/articles are readable in static HTML. Edit the central `hgp-data` JSON block, then run `python scripts/render_content.py` to synchronize generated card blocks. No production build or backend is required.
- After CSS/JS changes, run `python scripts/stamp_assets.py` to refresh content-versioned URLs.
- New browser checks: `node tests/premium_check.cjs` (plus existing regression suites). New evidence: `tests/premium/results.json`, original failure trace `menu-baseline.json`, fixed trace `menu-after.json` and before/after images.
- Fresh tests cover all requested 320–1920px widths and equivalent 125%/150% zoom viewports. Actual toolbar zoom, physical devices and screen-reader testing remain limitations.
- Rollback branch: `checkpoint/before-premium-completion` at `b4b6dd2`. Backend, API, database, CMS, authentication, admin and hosting configuration remain unchanged/out of scope.
