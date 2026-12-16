# Phase 5 visual audit — Warm Architectural Luxury

Starting commit: `b18e072467e1966cf66321b39a922e5695fc24f3`, matching fetched `origin/main`. Worktree was clean; checkpoint: `checkpoint/before-phase5`. Frontend only. The supplied Phase 5 brief authorizes composition improvements while retaining the brand palette, local Lora/Inter and truthful content.

## Before review

Chrome opened all 43 routes at 1280×800 and 390×844. The 86 viewport captures and eight contact sheets are in `tests/phase5/before/`; six page families also have full-page captures. These are runtime screenshots, not Figma exports. Before captures reflect the test browser's two existing sample bookmarks; no personal consultation data was used.

| Observed issue | Cause | Design response |
| --- | --- | --- |
| Product name appears below the photograph and media controls on mobile, across all 12 detail pages | Desktop column order was simply stacked | Move the existing title above media on mobile; keep the desktop composition. Make the main photo open the viewer directly. |
| Article detail resembles a product page; little distinction between editorial and commerce | Image/copy share equal columns | Wide opening image, centered readable copy, related article and contextual next steps. |
| Materials and process use the same image/text layout as other information pages | Generic information-page builder | Three material comparisons using existing sample images/copy; numbered process using the supplied four steps. |
| Service details are sparse and repetitive | One short supplied paragraph per service | Vary proportions according to image/content, add real process/material resources and related services without inventing claims. |
| Mobile plan and estimate show a long summary before actionable fields | Uncollapsed six-row summary | Accessible disclosure for prior choices; keep direct edit links and all selected values. |
| Footer hides verified email, address, copyright and license attribution when collapsed | Entire footer body sits inside details | Visible brand/contact masthead, expandable navigation, permanently visible copyright/credit. |
| More panel has softer rounded boxes than the architectural page language | Old 14px/9px radii | Small shared corner token, quiet border, restrained shadow; preserve both pointer guards. Add viewport-height scrolling. |
| Home filters and adjacent starting/consultation panels compete for attention | Filled tabs and repeated cream boxes | Underlined filter state, open ruled starting section and one final tonal consultation area. |
| Catalog has room/material controls but no in-place keyword refinement | Search only lives on another route | Add accent-insensitive keyword search combined with both filters; keep query text out of persistent storage. |
| Contact required fields and return-to-edit focus need clearer guidance | Required fields have no visible marker; edit state does not focus its first field | Visible required labels, useful content placeholder, restored edit focus and clearing of stale inline error attributes. |

## Art direction

Keep photography dominant, paper `#FBF8F3`, brown `#342117`, Lora headings and Inter functional text. Use rules, asymmetry and open spacing instead of repeating boxed cards. Preserve the homepage section order, existing business details, image-inspiration labels, local-only forms and noindex. Functional changes must remain progressive enhancements of independently loadable static routes.

## Round 1 review

All 43 routes were recaptured at desktop/mobile under `tests/phase5/round1/`. Product titles now lead the mobile page; desktop keeps the image/copy split. The footer has visible contacts and credit. The homepage's two final sections are more distinct. Article, material and process pages now have separate reading/exploration patterns.

Follow-up refinement: reduce the excessive open summary below the mobile consultation form; give it a named disclosure while keeping desktop context visible. Keep material imagery descriptive rather than enabling unrelated photo-route state. Place failed-image retry controls outside clickable image containers to avoid nested buttons. Retest catalog combined search, disclosure keyboard use, main-photo focus return and low-height navigation.

Final review, fresh regression and measurement results are recorded in `PHASE5-MASTER-UI-REPORT.md`. Neither technical coverage nor an internal visual assessment constitutes customer design approval.
