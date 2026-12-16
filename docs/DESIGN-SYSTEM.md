# HGP — Warm Architectural Luxury

This is the current static customer frontend's shared visual system. It retains the verified brand assets and local fonts; no new business claims, prices or service commitments are implied.

| Element | Source / convention |
| --- | --- |
| Palette | `--paper: #FBF8F3`, `--brown: #342117`, `--ink: #453024`, `--muted: #746358`, `--panel: #F1E9DF`, `--line: #B2957F` |
| Status | `--error: #9A3326`, `--focus: #9C622E`; error text accompanies invalid controls, never color alone |
| Typography | Local Lora 400 headings, Inter 400/600 copy and controls; see `TYPOGRAPHY.md` |
| Spacing | 4/8/12/16/24/32/48/64/80/96px tokens; section spacing scales from 48 to 96px |
| Container | Maximum 1320px, fluid side margins with a 16px mobile minimum; article container 1120px with a narrower reading column |
| Grid | Product gallery 3/2/1 columns; service/project/journal lists 2/1; material comparison 3/1; details split on desktop, stacked on mobile |
| Corners and borders | 2px shared corner token; fine warm rules; circles reserved for icon controls and counters |
| Primary action | Filled brown, Inter 600; one main next step per form state |
| Secondary action | Thin bordered button; contextual resources use text links or ruled rows |
| Focus | Visible outline with offset; paper outline on dark footer/hero; input scroll margin accounts for fixed header |
| Controls | At least 44px for primary icon/touch controls; form values Inter 400 at 16px; visible required labels and associated inline error |
| Choice | Native radio/checkbox with visible selection; tonal surface and darker border; room descriptions come from canonical content |
| Navigation | Fixed 88px desktop header; drawer at 1100px; 76px tablet / 72px small-mobile header. Existing breakpoint retained after layout checks. |
| Disclosure | Native details for context/footer; More uses existing pointer/focus/inert controller. Low-height desktop panel scrolls. |
| Media | Real dimensions and accurate width descriptors read from existing WebP files; responsive sources; independent image viewer preserves full image with `contain` |
| Loading / failure | Hero keeps current image until next decodes; viewer exposes loading and a visible retry; static-route navigation marks document busy and preserves failure fallback |
| Empty | Plain-language explanation with a working recovery action for search, filters and saved collection |
| Layers | Header 50, disclosure 60, save feedback 75 via tokens; native modal top layer for drawer/viewer |
| Motion | 220ms shared duration with small image/opacity feedback; no autoplay hero; reduced-motion removes animation and transitions |

Source responsibilities: `hgp.css` owns brand, common typography, navigation, homepage and footer foundations. `pages.css` owns customer page layouts, journey/forms and viewer. `templates/home.html` supplies shared markup; `build_frontend.py` generates all routes and bundles sources. `main.js` owns navigation/carousel/saves; `pages.js` owns static-page navigation and customer journeys. Generated HTML and `frontend.min.css` must be rebuilt, not edited individually.

Editorial variation follows content: image-first product pages, portfolio albums, wide article opening with readable copy, material comparisons and a numbered process. Short service descriptions remain short; related resources add useful navigation without manufacturing content.
