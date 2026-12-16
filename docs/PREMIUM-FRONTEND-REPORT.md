# Premium frontend completion — delivery report

## Starting revision and scope

Local `main` and freshly fetched `origin/main` both pointed to `b4b6dd28a7638400ac5d3f3925996e6e2b1d09e5`. The worktree was clean, and there were no remote commits after b4b6dd2 to merge. The local rollback branch `checkpoint/before-premium-completion` preserves that revision. This phase changes frontend only: no PHP, API endpoint, database, CMS, authentication, admin or hosting configuration was implemented.

## Confirmed cause of the Thêm failure

The issue was reproduced with Chrome's actual pointer/mouse event dispatch, not DOM `.click()`:

1. Clicking the trigger opened the panel correctly.
2. Pressing on the panel's non-focusable heading/padding caused focus to leave the trigger. On desktop it moved to `body`; in the touch-enabled mobile drawer it moved to the containing native `dialog`.
3. The previous microtask-based `focusout` handler interpreted both cases as leaving the menu, immediately closed it and set the panel inert.
4. The pending click could then be retargeted to the background instead of the intended panel content.

`tests/premium/menu-baseline.json` records the original desktop trace: expanded=true on pointerdown, focusout, then click retargeted to BODY with expanded=false. `menu-after.json` shows the same label receiving the click while expanded remains true.

The fix tracks pointer interaction inside the disclosure separately from keyboard focus traversal. Outside pointerdown, Tab leaving the disclosure, explicit row selection, Escape, resize and opening other UI still close it. Clicking or touching labels/padding inside no longer makes it inert prematurely. The existing disclosure ARIA state, keyboard navigation and mobile accordion are preserved.

A second issue was observed during verification: a new Chrome session initially loaded the prior cached script even though the local HTTP response contained the fix. CSS/JS links now include SHA-256-derived content versions. Browser tests explicitly disable cache to ensure each run exercises current source. This is a frontend URL change, not a hosting configuration change.

## Design and interaction completion

- Original seven palette tokens, Lora/Inter, logo, company values and original photographs are preserved.
- Editorial, left-aligned photographic hero with fluid sizing, directional overlay, readable hierarchy, two real CTA actions and manual carousel.
- 1320px desktop container; consistent section labels and spacing; larger original photographs; numbered captions; less repeated card chrome.
- Work categories use restrained typographic rows and meaningful selection states. All seven categories and multi-selection remain available.
- The workshop image retains its full composition. Service links stay directly accessible. Projects retain a balanced two-column showcase with explicit illustrative labels and their own detail data.
- Sample details have an image/content composition; saved samples show a count and visible non-sensitive bookmark feedback. Search remains accent-insensitive and uses actual sample data.
- FAQ supports expandable answers; process information is presented as ordered steps. Modal close/back toolbar remains visible during long scrolling.
- Dự toán now prepares a real local brief: property type, optional valid area, preferred material/style and multiple categories. It validates selections, displays a summary and transfers it into consultation. It supplies no invented monetary amount or quotation.
- The consultation form remains local-only, with no successful-submission claim and no personal-data persistence.
- Footer hierarchy, contact typography and end-of-page CTA are refined; all real contact links remain available on mobile.

## Static content and maintainability

Sample, project and article cards now exist in committed semantic HTML, including headings, descriptions and original images. JavaScript hydrates those cards instead of clearing/recreating them at startup; filtering uses hidden cards, retaining grid column sizing and avoiding empty gaps. Runtime search/details still read the central `hgp-data` JSON block.

`scripts/render_content.py` deterministically regenerates marked HTML blocks from that JSON. It is idempotent and is a development helper, not a production build dependency. `scripts/stamp_assets.py` updates CSS/JS content-version query strings. Direct static/Live Server operation remains supported.

## Fresh verification

Required sequence was completed: audit → design/code → browser run → screenshot → visual review → refine → retest. Visual review found and corrected a typography-selector conflict before acceptance, and touch testing found the mobile focus-transfer variant before completion.

`tests/premium/results.json` contains the fresh run. Tests passed at 320, 375, 390, 430, 768, 820, 1024, 1280, 1440 and 1920 CSS pixels:

- No horizontal overflow, failed image decoding, HTTP resource errors or JavaScript exceptions during the run.
- Correct heading font family and hero/footer text colors.
- Observed layout-shift score below 0.1 during initial loading at each width.
- Actual mouse opening/closing repeated four times; interaction with panel heading; actual support/warranty row activation; correct focus restoration.
- Native touch emulation in the drawer: label interaction, warranty activation, modal transfer, focus restoration and Escape behavior.
- Bookmark feedback, category filtering of static cards, Vietnamese search and corresponding detail/project/article content.
- Dự toán validation, summary without fabricated prices and selected information transfer to consultation.
- With JavaScript disabled, all three samples, two reference projects and two article previews remain in the HTML.

Existing `refinement_check.cjs`, `keyboard_check.cjs` and `header_check.cjs` were freshly executed and passed as regression coverage, including storage persistence/failure cases, required form fields, hash history, native keyboard focus cycling, backdrop behavior, directional swipe and reduced motion. Their older committed screenshot folders remain historical; new screenshots for this phase are isolated in `tests/premium/`.

125% and 150% zoom layouts passed using equivalent CSS viewport/device-scale emulation. Actual browser-toolbar zoom and physical touch hardware were not operated. No screen-reader user testing or comprehensive accessibility certification is claimed.

## Screenshots and visual review

Before: `tests/premium/before-desktop.png`, `before-mobile.png`.
After: `after-1440.jpg`, `after-390.jpg`, plus 320, 820 and 1920px captures.
Interaction views: `more-desktop.jpg`, `more-mobile.jpg`, `search-desktop.jpg`, `sample-desktop.jpg`, `estimate-desktop.jpg`.

Desktop/mobile full-page images and interaction captures were inspected. Hero contrast, Lora hierarchy, image crop, caption alignment, workshop composition, project layout and complete mobile footer information were reviewed. The new page intentionally refines the Figma identity rather than claiming pixel-perfect original-frame accuracy.

## Remaining limits

- Real pricing needs approved unit-price data; no price total is invented.
- Backend submission and all server-side functionality remain explicitly out of scope pending UI approval.
- Business/editorial confirmation of contact/policy/article copy remains appropriate before public production use. No new social profile URLs, project clients, achievements or certifications were fabricated.
- Fonts still load from Google Fonts with fallback fonts. Original reference images are untouched; runtime loading uses intrinsic dimensions, hero priority and below-fold lazy loading.
- No standalone service/project/article routes are published; current detail views are dialogs. Central IDs and structured data provide a clean boundary for future server-rendered URLs without creating empty placeholder pages now.

Preview: http://localhost:8080/ or the user's Live Server URL http://127.0.0.1:5500/site/index.html.
