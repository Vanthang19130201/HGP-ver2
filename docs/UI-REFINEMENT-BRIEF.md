# HOANG GIA PHAT V2 — PROFESSIONAL UI/UX REFINEMENT & INTERACTION UPGRADE

Act as a Senior UI/UX Designer, Creative Director, Frontend Engineer and Software Architect with extensive experience in professional interior design and furniture websites.

## 1. PROJECT CONTEXT

GitHub repository:

https://github.com/Vanthang19130201/HGP-ver2

Current local website:

http://127.0.0.1:5500/site/index.html

Original Figma reference:

https://www.figma.com/design/xsfG5xk48AaAANOagWBJ04/Ho%C3%A0ng-Gia-Ph%C3%A1t?node-id=25-26386

The current website has already been implemented based on the original Figma design.

The overall design direction is acceptable, but the current layout, header, footer, spacing, responsive behavior and interactive experience are not sufficiently polished.

Your task is to significantly improve the existing implementation without destroying the original design identity.

This is a professional refinement of the existing website, not a complete rebranding or replacement with another template.

## 2. INSPECT THE EXISTING SOURCE CODE

Inspect the entire current workspace, especially:

- site/index.html
- site/assets/css/hgp.css
- site/assets/js/main.js
- site/assets/css/bootstrap.min.css
- site/assets/images/
- AGENTS.md
- Existing project documentation
- Original Figma references

Inspect the rendered website in a browser before making major changes.

Create a local Git checkpoint before implementation.

Do not overwrite or delete the original reference materials.

This instruction supersedes conflicting previous visual refinement instructions.

## 3. STRICT BRAND PRESERVATION

Preserve the current CSS design tokens:

- --paper: #FBF8F3
- --ink: #453024
- --muted: #746358
- --line: #B2957F
- --brown: #342117
- --panel: #F1E9DF
- --white: #FFFFFF

Preserve typography:

- Body: Inter
- Headings: Lora

Preserve:

- Original Hoang Gia Phat logo.
- Original Figma photographs.
- Vietnamese content.
- Existing section order as the default.
- Existing brand identity.
- Existing company contact information.
- Existing technical architecture.

Do not introduce new colors or font families.

Do not use stock photography or AI-generated images.

Improve the design through composition, typography hierarchy, spacing, image sizing and interaction quality.

## 4. GLOBAL LAYOUT IMPROVEMENT

Improve the entire homepage visually.

Create a consistent spacing system using CSS variables.

Recommended spacing scale:

4px, 8px, 12px, 16px, 24px, 32px, 48px, 64px, 80px, 96px.

Replace excessive fixed dimensions with responsive sizing.

Use:

- CSS Grid.
- Flexbox.
- clamp().
- minmax().
- Responsive container widths.
- Consistent section spacing.

Review the existing 1140px maximum content width.

Allow selected photographic sections to extend wider if visually appropriate while maintaining consistent alignment.

Avoid:

- Unnecessary empty space.
- Repetitive card layouts.
- Excessive pill-shaped buttons.
- Excessive rounded corners.
- Heavy shadows.
- Excessive borders.
- Overlapping text.
- Arbitrary fixed heights.
- Generic Bootstrap visual appearance.

Use Bootstrap for infrastructure and utilities, not as the dominant visual style.

## 5. COMPLETE HEADER REDESIGN

The current header contains:

- Company logo.
- Trang chủ.
- Mẫu nội thất.
- Dịch vụ.
- Dự án.
- Dự toán.
- Thêm.
- Tìm kiếm.
- Đã lưu.
- Tư vấn.

The current header relies heavily on text buttons and fixed spacing.

Redesign it into a balanced, premium navigation system.

### Desktop header

Left:

- Original company logo.
- Improve visual brand presence without distorting the logo.

Center:

- Trang chủ
- Mẫu nội thất
- Dịch vụ
- Dự án
- Dự toán
- Thêm

Right:

- Search icon.
- Bookmark or heart icon for saved interior samples.
- Saved-item count when greater than zero.
- Primary consultation button.

Use consistent inline SVG icons with appropriate accessible labels.

Do not introduce a large icon library unnecessarily.

### Header behavior

- Transparent or translucent dark header over the hero.
- Refined solid dark brown header after scrolling.
- Smooth transition between states.
- No layout jumping.
- Appropriate z-index.
- Active navigation indicator.
- Anchor links must scroll to the correct section without being hidden behind the header.
- Support direct URL hashes.
- Support browser back and forward navigation.

### Dropdown navigation

Improve the existing Thêm menu.

Include:

- Về chúng tôi
- Kiến thức nội thất
- Hỗ trợ
- Liên hệ

Requirements:

- Smooth opening and closing.
- Accessible keyboard interaction.
- Close when clicking outside.
- Close on Escape.
- Close when selecting an item.
- Prevent clipping at viewport edges.
- Clear hover and focus states.

### Mobile header

Create an intentionally designed mobile navigation experience.

Include:

- Original logo.
- Search access.
- Saved-items access.
- Hamburger menu.
- Consultation access.

Do not permanently hide important functionality on smaller screens.

Use an accessible drawer or well-designed mobile navigation panel.

Include:

- Backdrop.
- Scroll locking while open.
- Escape support.
- Focus management.
- Automatic close after navigation.
- Correct behavior when resizing from mobile to desktop.

Test all mobile header interactions.

## 6. HERO SECTION REFINEMENT

Preserve the existing Figma-inspired photographic hero.

Do not replace it with an unrelated layout.

The current hero uses a fixed desktop height of 762px and a strong dark overlay.

Improve:

- Responsive hero height.
- Image visibility.
- Image cropping.
- Image positioning.
- Text alignment.
- Heading readability.
- CTA composition.
- Carousel controls.

Use fluid sizing rather than relying entirely on fixed heights.

Remove arbitrary vertical offsets such as large fixed padding where possible.

Use the original images:

- living-tv-wall.jpg
- living-warm-wood.jpg
- kitchen-island.jpg

Keep the original interior photographs as the dominant visual element.

Use a more intentional overlay that preserves image detail while ensuring readable text.

Improve carousel interaction:

- Previous and next buttons.
- Current slide indicator.
- Keyboard navigation.
- Horizontal swipe detection.
- Image preloading where appropriate.
- Graceful loading transitions.
- No flickering or layout shifts.
- No excessive autoplay.

Preserve manual navigation as the default unless autoplay is explicitly enabled.

Respect prefers-reduced-motion.

## 7. MẪU NỘI THẤT SECTION

Improve the current interior sample collection.

Preserve the original categories and photographs.

Create a visually refined section heading and category filter bar.

Improve cards:

- Larger and clearer photographs.
- Consistent image proportions.
- Balanced title and supporting text.
- Subtle hover transitions.
- Refined detail-view interaction.
- Save or bookmark button directly on each image.
- Clear saved state.

Improve category filtering:

- All.
- Phòng khách.
- Phòng bếp.
- Phòng ngủ.

Only add additional categories when supported by available sample data and assets.

Requirements:

- Clearly visible selected category.
- Correct result counts.
- Smooth but restrained transitions.
- No layout gaps after filtering.
- No inappropriate stretching of a single result.
- Useful empty state.
- Accessible buttons and keyboard behavior.

Use one centralized sample data structure instead of duplicating inconsistent information throughout the HTML and JavaScript.

## 8. SAVED INTERIOR SAMPLES

Replace the current temporary Set-only implementation with persistent local storage.

Use a versioned storage key such as:

hgp.savedSamples.v1

Requirements:

- Save a sample.
- Remove a saved sample.
- Restore saved samples after refresh.
- Update header saved-item count.
- Synchronize saved state across cards and dialogs.
- Display saved-item thumbnails and names.
- Provide direct access to sample details.
- Provide a meaningful empty state.
- Handle unavailable or corrupted localStorage gracefully.

Only store non-sensitive sample identifiers.

Do not store names, phone numbers or consultation messages in localStorage.

Update the privacy notice to accurately describe this behavior.

## 9. SEARCH EXPERIENCE

Upgrade the existing search dialog.

Create a professional search interface with:

- Search field.
- Search icon.
- Clear input button.
- Suggested categories.
- Matching sample thumbnails.
- Result titles.
- Material and category information.
- Result count.
- Empty-result message.

Support Vietnamese searches with and without accents.

For example:

- phong khach
- phòng khách
- go oc cho
- gỗ óc chó

Implement safe string normalization, including Vietnamese đ and Đ.

Allow keyboard navigation and Enter where appropriate.

Search actual available sample data.

Do not invent search results.

Use safe DOM rendering for user-entered text.

## 10. HẠNG MỤC NHẬN LÀM

Preserve the existing section and service categories.

Improve its visual hierarchy and spacing.

Use consistent but refined category components.

Existing categories:

- Phòng ngủ
- Phòng bếp
- Phòng khách
- Phòng tắm
- Vách ngăn
- Văn phòng
- Phòng trà
- Chọn nhiều mục

The current Chọn nhiều mục button simply opens the consultation form with a text value.

Replace this with a real multiple-selection interaction.

Create an accessible selection interface where users can:

- Select multiple interior categories.
- See selected items.
- Remove individual selections.
- Clear selections.
- Confirm their requirements.
- Continue to the consultation form.

Pass selected categories into the consultation form.

Do not create fake prices or quotations.

## 11. ABOUT AND SERVICES

Preserve the existing:

- Workshop photograph.
- Company introduction.
- Service categories.
- Process information.
- Material information.

Improve the relationship between imagery and content.

Make the section more visually sophisticated using:

- Balanced two-column layout.
- Appropriate image dimensions.
- Better heading hierarchy.
- Refined service links.
- Consistent spacing.
- Clear primary actions.

Reduce unnecessary pill-shaped elements where alternative layouts are better.

Keep all existing services accessible.

## 12. PROJECT SHOWCASE

The existing project section contains two project-reference items inside a three-column grid.

Correct this layout.

Use a balanced two-column presentation or another visually justified layout.

Improve:

- Image proportions.
- Project titles.
- Supporting descriptions.
- Hover interactions.
- Detail information.

Each project must open the correct corresponding content.

Do not reuse unrelated sample details for project interactions.

Preserve the explicit distinction between illustrative concepts and verified completed projects.

Do not invent completed company projects, client names, costs or locations.

## 13. KNOWLEDGE SECTION

Refine the existing Kiến thức nội thất section.

Preserve the current article topics.

Improve:

- Article image composition.
- Heading alignment.
- Reading links.
- Article preview presentation.
- Detail content readability.

Provide consistent article cards and meaningful interaction.

Keep the data structure ready for future CMS integration.

## 14. CONSULTATION EXPERIENCE

Improve the existing consultation form design.

Create a refined, accessible form interface with:

- Họ và tên.
- Số điện thoại.
- Nhu cầu tư vấn.
- Lời nhắn.

Preserve selected interior categories when navigating to the form.

Improve:

- Field labels.
- Required indicators.
- Vietnamese validation messages.
- Phone-number validation.
- Whitespace-only input validation.
- Error placement.
- Focus management.
- Mobile input behavior.

The frontend currently has no real submission backend.

Do not falsely display successful submission.

Do not collect or persist personal information unnecessarily.

Provide clear confirmation when information has only been validated locally.

Prepare a clean integration point for a future PHP backend.

## 15. MODAL AND DIALOG SYSTEM

The current implementation uses a shared HTML dialog for many different interactions.

Refactor it into a robust reusable dialog system.

Support:

- Interior sample details.
- Project details.
- Search.
- Saved samples.
- Multiple-category selection.
- Consultation.
- FAQ.
- Process information.
- Material information.
- Support information.

Requirements:

- Consistent dialog appearance.
- Appropriate width for different content types.
- Accessible headings and labels.
- Reliable focus management.
- Restore focus to the original external trigger.
- Close on Escape.
- Close on backdrop click where appropriate.
- Scroll locking.
- Scrollable content.
- Mobile-friendly layout.
- Back navigation between related dialogs.
- Preserve relevant interaction state.
- Prevent duplicate event listeners.

Avoid restoring focus to an element that has already been removed from the DOM.

Use safe DOM construction for dynamic or user-provided content.

## 16. COMPLETE FOOTER REDESIGN

The current footer hides several important company details on mobile and places most support links inside a collapsed area.

Redesign it into a complete professional business footer.

Use the existing dark brown brand color.

### Upper CTA

Create an elegant consultation call-to-action before the main footer.

Suggested content:

Bạn đang có ý tưởng cho không gian của mình?

Cùng Hoàng Gia Phát lựa chọn giải pháp nội thất phù hợp.

Primary action:

Nhận tư vấn

Secondary action:

Gọi hotline

### Main footer

Use a balanced responsive multi-column structure.

Column 1 — Brand:

- Original logo.
- Company name.
- Short company introduction.

Column 2 — Khám phá:

- Trang chủ.
- Mẫu nội thất.
- Dự án.
- Về chúng tôi.
- Kiến thức nội thất.

Column 3 — Dịch vụ và hỗ trợ:

- Thiết kế nội thất.
- Sản xuất nội thất.
- Thi công và lắp đặt.
- Nội thất trọn gói.
- Quy trình làm việc.
- Câu hỏi thường gặp.

Column 4 — Liên hệ:

Use contact information already present in the current source:

Hotline: 0977 931 899

Email: congtytnhhnoithathoanggiaphat@gmail.com

Address: 7/30 Quốc Lộ 13, Khu phố Bình Đức, Phường Bình Hòa, TP.HCM.

Preserve these existing values pending business verification.

Provide functional:

- tel: link.
- mailto: link.
- Existing Google Maps link.

Do not fabricate Facebook or Zalo profile URLs.

If official social URLs are unavailable, clearly communicate that limitation or omit the inactive link.

### Bottom footer

Include:

- Copyright.
- Bảo mật.
- Điều khoản sử dụng.
- Về đầu trang.
- Required HTML Codex and ThemeWagon attribution.

Keep attribution visually unobtrusive while complying with the applicable license.

### Mobile footer

Do not permanently hide:

- Company address.
- Email address.
- Important contact information.
- Essential business links.

Use responsive stacked sections or accessible accordions for secondary navigation.

Ensure long email addresses wrap correctly.

## 17. MOTION AND MICRO-INTERACTIONS

Add professional but restrained interactions:

- Header state transitions.
- Navigation underline animations.
- Subtle image hover zoom.
- Button hover and pressed states.
- Bookmark state transitions.
- Filter transitions.
- Dialog opening transitions.
- Back-to-top interaction.

Avoid:

- Excessive animations.
- Scroll hijacking.
- Unnecessary loading screens.
- Layout-shifting animations.
- Delayed interactions.

Respect prefers-reduced-motion.

## 18. CSS ARCHITECTURE AND STABILITY

Refactor hgp.css.

The existing stylesheet contains dense CSS, repeated mobile overrides and multiple fixed-width nth-child rules.

Consolidate conflicting rules.

Organize the stylesheet into clearly documented sections:

1. Design tokens.
2. Reset and base.
3. Typography.
4. Layout utilities.
5. Buttons and icons.
6. Header.
7. Hero.
8. Interior collection.
9. Work categories.
10. About and services.
11. Projects.
12. Knowledge.
13. Consultation.
14. Dialogs.
15. Footer.
16. Responsive.
17. Accessibility and reduced motion.

Remove obsolete overrides after validating their replacements.

Avoid unnecessary !important declarations.

Avoid rigid per-button width rules.

Use flexible wrapping and appropriate grid sizing.

Use consistent spacing tokens.

Ensure stable layout across viewport widths.

## 19. JAVASCRIPT ARCHITECTURE

Refactor main.js into readable, maintainable modules or functions.

Recommended responsibilities:

- HeaderController.
- MobileNavigation.
- HeroCarousel.
- SampleCollection.
- SearchController.
- SavedSamples.
- CategorySelection.
- DialogController.
- ConsultationForm.
- FooterController.

Use defensive DOM checks.

Prevent duplicate event handlers.

Handle storage failures gracefully.

Avoid unnecessary global variables.

Keep event delegation where appropriate.

Do not introduce a heavy frontend framework.

Prepare reusable data structures for future PHP-rendered data.

## 20. RESPONSIVE REQUIREMENTS

Test the website at:

- 320px
- 360px
- 375px
- 390px
- 430px
- 768px
- 820px
- 1024px
- 1280px
- 1440px
- 1920px

Also test:

- Browser zoom at 125% and 200%.
- Direct hash navigation.
- Mobile portrait and landscape.
- Desktop-to-mobile resizing.
- Touch interactions.
- Keyboard-only navigation.

Ensure:

- No horizontal page overflow.
- No clipped navigation.
- No overlapping text.
- No unintended hidden features.
- No fixed-width components breaking the layout.
- Appropriate touch target sizes.
- Correct image proportions.
- Readable contrast.

## 21. PERFORMANCE AND ACCESSIBILITY

Improve:

- Hero image loading priority.
- Lazy loading below the fold.
- Image width and height attributes.
- Font loading.
- Reduced layout shifts.
- JavaScript execution efficiency.
- Semantic HTML.
- Heading hierarchy.
- Accessible names.
- ARIA state synchronization.
- Keyboard focus indicators.
- Color contrast.

Do not add unnecessary large dependencies.

Do not modify original reference photographs destructively.

## 22. TECHNICAL CONSTRAINTS

Preserve:

- HTML5.
- Bootstrap 5.
- CSS3.
- Vanilla JavaScript.
- Local Live Server compatibility.
- Future PHP MVC integration.
- MariaDB compatibility.
- DirectAdmin shared hosting compatibility.

Do not introduce:

- React.
- Next.js.
- Tailwind CSS.
- Laravel.
- Docker.
- Persistent Node.js production servers.

Do not connect to the production database or modify production hosting.

Do not expose secrets or hosting credentials.

## 23. IMPLEMENTATION PHASES

Phase 1:
Audit and create a local rollback checkpoint.

Phase 2:
Improve global layout, spacing, typography and CSS architecture.

Phase 3:
Redesign header and mobile navigation.

Phase 4:
Refine hero and homepage sections.

Phase 5:
Redesign footer and consultation CTA.

Phase 6:
Upgrade search, saved samples, filters, category selection and dialogs.

Phase 7:
Improve form validation and accessibility.

Phase 8:
Perform responsive and interaction testing.

Phase 9:
Compare before and after screenshots and fix visual weaknesses.

Complete all phases with actual code changes.

Do not stop after generating a plan.

## 24. ACCEPTANCE TESTS

Verify:

- Header navigation works.
- Dropdown opens and closes correctly.
- Mobile menu works.
- Search works with Vietnamese accents and without accents.
- Saved samples remain after page refresh.
- Saved-item count is correct.
- Category filters work.
- Interior detail dialogs show correct information.
- Project details show correct information.
- Multiple-category selection works.
- Selected categories reach the consultation form.
- Consultation validation works.
- Dialog focus restoration works.
- Carousel buttons and swipe work.
- Footer links work.
- Contact information remains accessible on mobile.
- No broken images.
- No JavaScript console errors.
- No horizontal overflow.
- Existing Figma images and brand colors remain intact.

If browser testing tools are available, capture desktop and mobile screenshots.

If browser testing is unavailable, report which visual checks could not be performed.

## 25. FINAL DELIVERY

Implement the improvements directly in the current site directory.

Update:

- site/index.html
- site/assets/css/hgp.css
- site/assets/js/main.js

Create additional reusable files only when beneficial.

Update project documentation.

Create a Git commit after verifying the changes.

Suggested commit message:

Refine homepage UI, navigation, footer and interactive experience

Do not force push.

Do not publish to production hosting.

Provide:

- Local preview URL.
- Modified files.
- Implemented visual improvements.
- Functional improvements.
- Responsive test results.
- Screenshots when available.
- Remaining limitations.
- Git commit ID.

The final result must remain recognizably my original Hoang Gia Phat Figma-based website, but significantly more polished, stable and professional.

START IMPLEMENTATION NOW.