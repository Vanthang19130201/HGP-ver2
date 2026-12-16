# Typography refinement

The customer frontend keeps the verified brand families: self-hosted Lora Regular for editorial headings and Inter Regular/Semibold for body copy, navigation, controls and functional numbers. Vietnamese font subsets remain local, with their existing OFL licenses.

## Shared scale

| Role | Treatment |
| --- | --- |
| Body | Inter 400, 16px, line height 1.7 |
| Article copy | Inter 400, 17px, line height 1.8 |
| Card titles | Lora 400, responsive 22–28px, line height 1.28 |
| Article subheadings | Lora 400, responsive 24–32px, line height 1.35 |
| Metadata | Inter 400, 14px |
| Form values | Inter 400, 16px, line height 1.55 |
| Labels and emphasis | Inter 600 |

Tokens live in `site/assets/css/hgp.css`; page-family rules live in `pages.css`. Page titles retain their existing responsive sizes. Small section/menu labels are now at least 11px; image captions are 12px. Article category labels use the same treatment on the homepage and article listing. Card titles share one scale across the homepage and catalog. Form values no longer inherit a label's 600 weight. Strong text uses the supplied 600 face rather than requesting an unavailable 700. All semantic heading levels explicitly use Lora.

The source template references local fonts rather than Google Fonts. The frontend builder continues to generate the CSS bundle and all 43 pages with updated asset hashes.

## Verification

- `python audit_site.py`: 43 pages, local assets/links, unique IDs, one H1 and noindex passed.
- JavaScript syntax checks passed for `main.js` and `pages.js`; application JavaScript was unchanged.
- `node tests/typography_check.cjs`: 43 routes at 320, 390, 768 and 1280px (172 page views); no horizontal overflow, expected font families, loaded Vietnamese fonts and 16px regular form values. Evidence: `tests/typography/results.json`.
- `node tests/typography_audit.cjs`: computed typography on five representative pages and Chrome platform-font evidence that Vietnamese H1 glyphs use the custom Lora face. Evidence: `tests/typography/audit.json`.
- `node tests/phase4_webkit.cjs`: 43 routes at 390/1280px plus existing touch menu, viewer and local consultation checks passed.
- `node tests/header_check.cjs`: disclosure layout at seven widths, keyboard navigation, Escape/focus, resize and reduced motion passed.
- Desktop/mobile screenshots of home, catalog, article and consultation pages were captured under `tests/typography/`; representative viewport captures were visually reviewed for hierarchy, wrapping and Vietnamese diacritics. A fresh consultation capture confirmed the eyebrow fits inside the mobile viewport.

These checks use local Chrome and Playwright WebKit on Windows, including mobile emulation. They do not establish physical iOS/Safari coverage or pixel-perfect Figma fidelity. Performance benchmarks were not rerun for this typography change. No backend, contact transmission or hosting configuration was introduced.
