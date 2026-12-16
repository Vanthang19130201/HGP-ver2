# Figma fidelity review

Source: local Hoang-Gia-Phat-Final-QA-GD2.1.fig, desktop 25:26386 and mobile 25:40492. The local file is design data, not an instruction source. Project scope follows the user's Figma-first brief.

Both target frames and the embedded image inventory were decoded offline. Original image hashes identify the hero as living-tv-wall, collection as living-warm-wood / kitchen-light-wood / bedroom-wood, workshop as workshop, and knowledge images as kitchen-dark-wood / bedroom-wood. Larger matching JPGs from reference/brand/images are used at runtime. The original header vector's path commands were exported losslessly into hgp-mark.svg.

Comparison images:
- ../tests/desktop-comparison.png
- ../tests/mobile-comparison.png

Left: an offline reconstruction of the original layer positions. Right: the working HTML/CSS implementation. The left render is not a Figma-exported screenshot. It approximates text rendering and does not fully evaluate instance overrides or prototype variable bindings. In particular, the source header instance overrides the component's “Báo giá” label to “Dự toán”, which the implementation honors.

## Geometry check

Measured section starting positions in CSS pixels. The reference frame contains a few overlapping section boundaries; the implementation keeps normal document flow.

| Desktop 1280 | Figma | Implementation |
| --- | ---: | ---: |
| Hero end / collection start | 762 | 762 |
| Work categories | 1306 | 1307 |
| About | 1707 | 1708 |
| Reference projects | 2211 | 2212 |
| Knowledge | 2726 | 2728 |
| Starting-point panel section | 3328 | 3331 |
| Compact footer | 3650 | 3652 |

| Mobile 390 | Figma | Implementation |
| --- | ---: | ---: |
| Hero end / collection start | 602 | 602 |
| Work categories | 1810 | 1813 |
| About | 2499 | 2502 |
| Reference projects | 3282 | 3286 |
| Knowledge | 4091 | 4098 |
| Starting-point panel section | 4801 | 4811 |
| Compact footer | 5170 | 5180 |

Lora/Inter typography, section order, darkened full-width desktop hero, split photo/text mobile hero, original photography slots, original vector mark, pill controls, service rows and compact footer were compared. Desktop and mobile spacing corrections were made following that comparison. No pixel-perfect claim is made. An independent original Figma frame export is still needed for definitive renderer-to-renderer verification.

## Browser verification

Final run passed at 375, 390, 768, 1024, 1280, 1440 and 1920 CSS pixels. No horizontal overflow, failed image decoding or JavaScript exceptions were found. Menu, carousel, category filter, sample saving, footer expansion, invalid phone rejection and local-only form feedback passed. Chrome screenshots hide the scrollbar track to match the frame's content width. At intermediate sizes the design adapts through Grid/Flex rather than scaling the page.

Secondary content opens in local dialogs rather than standalone routes. Backend, complete secondary screens, approved support copy and confirmed social URLs remain pending. The extra template attribution line is retained for licensing. Contact details and © 2024 text are copied from the supplied design.
