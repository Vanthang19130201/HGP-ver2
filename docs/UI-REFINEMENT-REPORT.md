# Homepage refinement delivery

The changes preserve the exact seven brand tokens, Inter/Lora typography, original logo and photographs, company contact values and existing homepage section order. The user-approved refinement brief supersedes the earlier fixed-frame reproduction requirement.

## Visual changes
- Balanced icon header with active anchors, translucent/solid scroll states, keyboard-aware dropdown and full-featured modal mobile drawer.
- Fluid hero height and centered content, lighter graduated overlay, manual decoded/preloaded image navigation.
- Wider 1240px content container, consistent responsive spacing scale, larger photographs, direct bookmark controls and restrained selected filters.
- Flexible service rows replace repeated pill widths. Project references now use two balanced columns with separate project content.
- Article previews have data-backed content. The footer includes consultation CTA, full business details and essential navigation on every screen size; unavailable social URLs are omitted.

## Functional changes
- One JSON source supplies samples, projects and articles. Cards, search, saved lists and detail dialogs read it.
- Versioned localStorage stores only known sample IDs, synchronizes UI and browser storage events, and handles corrupt/blocked storage gracefully.
- Search normalizes Vietnamese accents and đ/Đ. Matching results have thumbnails/material/category metadata, counts, suggestions and keyboard navigation. No user input is interpreted as HTML.
- Category multi-select supports chips, individual removal, clear and confirmation into the consultation form.
- Shared native dialogs have related-view Back navigation, explicit focus cycling, external trigger restoration, backdrop/Escape dismissal and scroll locking. A queued close/reopen race found during QA was fixed.
- Trimmed Vietnamese inline validation focuses the first invalid field. Valid input is explicitly labeled as local-only; no submission request or personal-data persistence is implemented.

## Validation evidence
- `python audit_site.py`: local links/assets, one h1, unique IDs, alt text and centralized dataset pass.
- `node --check site/assets/js/main.js`: pass.
- `tests/refinement/results.json`: responsive and interaction acceptance run passed.
- `tests/refinement/keyboard-results.json`: supplemental keyboard/backdrop/focus run passed.
- Widths: 320, 360, 375, 390, 430, 768, 820, 1024, 1280, 1440, 1920px. No page overflow, failed image decoding or JavaScript exceptions were found.
- Effective zoom layouts at 125% and 200% were checked using CSS viewport/device-scale equivalents; actual browser-toolbar zoom was not operated.
- Portrait/landscape, desktop/mobile resizing, direct hash offsets, history back/forward, accented/unaccented search, refresh persistence, storage failure cases, multi-selection, inline validation, carousel buttons/keyboard/directional synthetic touch and reduced motion passed.
- Real keyboard Tab/Shift+Tab, ArrowDown/Enter and Escape events verified drawer and dialog focus behavior. Physical mobile hardware and screen readers were not tested.

## Screenshots and review

Before: `tests/refinement/before-desktop.png`, `before-mobile.png`.
After: `tests/refinement/1440.png`, `390.png`, plus each tested width.
Interaction captures: `search.png`, `drawer.png`.

Desktop, narrow 320px and dialog captures were visually inspected. The comparison confirms larger and balanced project photographs, reduced header text density, original visual identity and complete mobile contact information. This is a deliberate refinement of the Figma-based page; it is not a pixel-perfect Figma comparison. Prior layer reconstruction evidence remains unchanged.

## Rollback, preview and remaining limits

Checkpoint branch: `checkpoint/before-ui-refinement` at `a3c6ae6`.
Preview: http://localhost:8080/ or the user's Live Server URL http://127.0.0.1:5500/site/index.html.

No push, production deployment, hosting access or database change was performed. PHP integration/CSRF/server-side validation, CMS/admin, approved policies and official social URLs remain pending. Contact details are retained pending verification. Google Fonts remains an external font dependency. Browser storage is scoped to the origin: saved IDs on Live Server are separate from saved IDs on port 8080.
