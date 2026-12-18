# Hoàng Gia Phát — Design 2.1 customer frontend

Current homepage: architectural layouts, cinematic manual Hero, room/service mega menus, interactive interior hotspots, material explorer, sourced project album, six-step workflow, editorial journal and one consultation area. This supersedes the previous ZIP homepage geometry; catalog/detail layouts and all existing customer journeys remain. Sources: `scripts/home_components.py`, `site/assets/data/homepage.json`, `premium.js` and `premium-home.css`. No new production dependency.

Fresh evidence: `tests/premium-home/`. Run `node tests/premium_home_check.cjs` and `node tests/premium_pointer_check.cjs`; use `$env:HGP_QA_DIR='tests/premium-home'` for the Phase 6/history/header/footer suites. Core regression output is in its `regression/` subdirectory. Changes remain local for review at http://localhost:8080/; no ZIP, push or deployment.

Previous local refinement: 48 static pages, compact visible catalog controls on mobile, URL-preserved search, gallery Back/Forward without duplicate entries, cross-tab saved-list updates and retained public consultation context. Shared polish is in `site/assets/css/final-refinement.css`; the builder also selects medium WebP variants and a smaller mobile Hero. These fixes are retained.

Fresh evidence is in `tests/final-refinement/` (before, round1 and after). Additional browser checks: `node tests/final_history_check.cjs`, `node tests/final_journey_check.cjs`, `node tests/final_visual_check.cjs`. Set `$env:HGP_QA_DIR='tests/final-refinement'` for existing suites; the full matrix additionally accepts `$env:HGP_QA_ENGINES='["Chrome","WebKit","Firefox"]'`. Preserve historical evidence directories. Start the static server below and open http://localhost:8080/.

Shared header/footer refinement: `site/assets/css/header-footer.css` styles the brand wordmark, balanced navigation and three-part contact footer; canonical footer HTML now lives directly in `templates/home.html`. Run `node tests/header_footer_check.cjs` for breakpoint visibility, header collisions, contact/Maps links and footer expansion in Chrome/WebKit. Fresh evidence is in `tests/header-footer/`; business contact values remain the latest supplied by the user.

Current visual direction: match the customer-facing previews in `Hoang-Gia-Phat-Gui-Dev-2026-12-16.zip`. Shared styling is in `site/assets/css/reference-match.css`, bundled by the existing builder. This restores the centered desktop hero, separate mobile hero photograph, text navigation, rounded buttons/images, visible catalog choices and photo-first detail layout. Search, saves, sharing, recent history and local consultation remain available; no fullstack application was imported. The supplied expanded catalog layout supersedes Phase 6's closed mobile filter sheet geometry. User-deleted documentation is not restored.

Fresh checks/screenshots are under `tests/zip-match/`: `node tests/zip_match_check.cjs`; set `$env:HGP_QA_DIR='tests/zip-match'` for the Phase 5 matrix/interaction/regression suites and `tests/phase6_check.cjs`. The latter detects the selected filter layout. These are Windows browser checks, not physical iOS testing or customer design approval.

Phase 6 improves mobile discovery with a compact catalog/filter sheet, URL filters and Back restoration; adds sample sharing/recent history, bookmark undo/confirmation and contextual mobile consultation actions; refines header, hero, footer and inline form errors. See [Phase 6 changes and verification](docs/PHASE6-SUMMARY.md). No backend or hosting changes.

Fresh evidence is in `tests/phase6/`. With the local server running, use `node tests/phase6_regression.cjs`, `node tests/phase6_check.cjs`, and `$env:HGP_QA_DIR='tests/phase6'; node tests/phase5_matrix.cjs`. For the eight requested widths, also set `$env:HGP_QA_WIDTHS='[320,390,430,768,1024,1280,1440,1920]'`. The Phase 5 interaction/WebKit/history/viewer-failure suites accept the same output directory. Run CDP suites sequentially. To recapture 67 states per device, set `$env:HGP_CAPTURE_DIR='tests/phase6'` before `node tests/premium_check.cjs`; review sheets use `node tests/phase6_gallery.cjs`. Historical output directories remain the default for old commands.

Phase 5 refines the shared visual system, mobile product hierarchy, editorial reading layouts, materials/process pages, catalog discovery, journey context, viewer feedback and the complete footer. See [the visual audit](docs/PHASE5-VISUAL-AUDIT.md), [master UI report](docs/PHASE5-MASTER-UI-REPORT.md) and [design system](docs/DESIGN-SYSTEM.md). Customer design approval remains pending; the website is frontend only.

Fresh Phase 5 QA and screenshots live in `tests/phase5/`. With the local server running, use `node tests/phase5_regression.cjs`, `node tests/phase5_matrix.cjs`, `node tests/phase5_interactions.cjs`, `node tests/phase5_webkit.cjs`, `node tests/phase5_visual.cjs after`, `node tests/phase5_gallery.cjs`, and `python scripts/report_coverage.py --phase5`. Browser suites sharing CDP must run sequentially. Matrix/interaction suites use the same ignored Playwright installation described below. `python scripts/measure_phase5.py` measures eight page families twice after regressions; run it without concurrent browser workloads. Screenshots and test labels are evidence, not design sign-off.

Additional targeted checks: `node tests/phase5_history.cjs` verifies repeated Back/Forward and fresh downloads; `node tests/phase5_viewer_failure.cjs` exercises consecutive image failures; `node tests/phase5_service_check.cjs` checks the final related-service layout. Generate the review page/group sheets with `node tests/phase5_review.cjs` (add `--full` for full-page sheets), verify its controls with `node tests/phase5_review_check.cjs`, then assemble `tests/phase5/results.json` with `python scripts/report_phase5.py`.

Phase 4 adds editorial page-family layouts, quieter CTA/notes, mobile safe-area adjustments and cross-engine interaction fixes. See [Phase 4 visual polish](docs/PHASE4-VISUAL-POLISH.md) for before/after screenshots, regression evidence and measured performance.

Additional local QA: `node tests/phase4_stability.cjs`, `node tests/phase4_regression.cjs`, and `node tests/phase4_visual.cjs after`. WebKit checks use `node tests/phase4_webkit.cjs` after installing Playwright with `npm install playwright --prefix .browser-check/qa --no-save --package-lock=false` and running its `cli.js install webkit` with `PLAYWRIGHT_BROWSERS_PATH` set to `.browser-check/webkit`. These are development-only tools; nothing is added to the production runtime.

Bản frontend tĩnh gồm 48 trang HTML dùng chung template và dữ liệu, giữ bộ 67 trạng thái khách hàng trên desktop/mobile cùng các kiểm tra bổ sung. Không có backend hoặc cấu hình hosting mới.

## Chạy website

```powershell
python -m http.server 8080 --directory site
```

Mở http://localhost:8080/. Có thể phục vụ thư mục `site/` bằng bất kỳ static server nào; URL trang con có thư mục `index.html` riêng, mở trực tiếp và refresh được. Không cần Node trong production. Các tương tác dùng JavaScript; khi tắt JS, nội dung tĩnh vẫn đọc được, form tư vấn bị vô hiệu hóa để tránh gửi dữ liệu qua URL.

## Nội dung và build

- `site/assets/data/design21.json`: nguồn nội dung cho 12 mẫu, 5 dịch vụ, 2 album minh họa, 1 bộ ảnh nhà phố có nguồn, 6 bài viết, vật liệu và nhóm nội thất.
- `templates/home.html`: bố cục trang chủ và khung header/footer dùng chung. Nội dung card và dữ liệu nhúng được builder thay thế từ nguồn tập trung.
- `scripts/build_frontend.py`: tạo 48 HTML, CSS bundle và hash tài nguyên. File HTML đầu ra chạy độc lập sau build.
- `site/assets/js/main.js`: menu Thêm, drawer, carousel, lưu mẫu và bộ lọc trang chủ.
- `site/assets/js/pages.js`: tìm kiếm/danh mục, điều hướng qua HTML tĩnh, luồng nhu cầu/dự toán/tư vấn và trình xem ảnh. Fetch chỉ tải file HTML, không gọi API.
- `site/assets/css/hgp.css`, `pages.css`, `fonts.css`, `bootstrap-base.css`: CSS nguồn. `frontend.min.css` là bundle được sinh tự động.
- Font Inter/Lora tự lưu với giấy phép OFL; ảnh WebP và biến thể nhỏ từ bộ bàn giao. Giữ attribution HTML Codex/ThemeWagon và LICENSE.txt.

```powershell
python scripts/build_frontend.py
python audit_site.py
node --check site/assets/js/main.js
node --check site/assets/js/pages.js
```

Các lệnh cũ `scripts/render_content.py` và `scripts/stamp_assets.py` đều chuyển tới builder chung. Không chỉnh sửa riêng các trang HTML sinh ra. Sau sửa CSS/JS, chạy builder để cập nhật hash.

## Hành vi và dữ liệu cục bộ

- `hgp.savedSamples.v1` trong localStorage chỉ chứa ID mẫu đã lưu. Giữ tương thích `living`, `kitchen`, `bedroom`, bổ sung chín ID mẫu còn lại.
- `hgp.brief.v2` trong sessionStorage chỉ chứa các lựa chọn nội thất trong danh sách cho phép và số đo hợp lệ. Loại công trình được tách khỏi khu vực/hạng mục; Văn phòng không bị chuyển thành Nhà ở.
- Ghi chú, họ tên, điện thoại và nội dung tư vấn chỉ ở trong bộ nhớ trang. Chuyển bước giữ nội dung; refresh hoặc rời tài liệu sẽ xóa. Không ghi vào URL, storage, log, không gửi lên máy chủ.
- Bản tóm tắt tải thật bằng Blob UTF-8. Dự toán chỉ chuẩn bị thông số theo đơn vị/hạng mục, chưa có đơn giá được duyệt.
- Tư vấn có validation, xem lại, chỉnh sửa và xác nhận trước bước kết thúc ghi rõ **chưa gửi tới Hoàng Gia Phát**. Gọi điện/email do người dùng tự mở qua liên kết.
- Giá, chính sách và URL mạng xã hội chưa duyệt được xử lý trong [danh sách cần xác minh](docs/FRONTEND-DATA-REVIEW.md).

## Kiểm thử và bằng chứng

Cần Node 22+ và Chrome tại đường dẫn trong `tests/cdp.cjs`, cùng local server ở cổng 8080. Các suite dùng chung cổng debug, chạy tuần tự.

```powershell
node tests/refinement_check.cjs
node tests/header_check.cjs
node tests/keyboard_check.cjs
node tests/premium_check.cjs
node tests/phase3_gallery.cjs
python scripts/report_coverage.py
```

`refinement_check` chuyển tới suite mới `phase3_check.cjs`; `premium_check` chuyển tới `phase3_capture.cjs`. Các ca modal cũ đã được chuyển thành kiểm thử trang và luồng tương đương, giữ kiểm tra menu, focus và carousel. Ảnh chụp, JSON kiểm thử và Lighthouse nằm trong `tests/phase3/`.

- [Coverage từng trạng thái](docs/FRONTEND-COVERAGE.md)
- [Báo cáo chất lượng và giới hạn](docs/FRONTEND-QUALITY-REPORT.md)
- [Yêu cầu Phase 3](docs/PHASE3-FRONTEND-BRIEF.md)

Bản thử giữ noindex. Trang `404.html` đã có giao diện thương hiệu; việc ánh xạ một URL không tồn tại trực tiếp sang trang này cần cấu hình error document phía host, chưa thực hiện. Zoom được kiểm tra bằng CSS viewport/device scale tương đương 125%/150%; không tuyên bố đã vận hành zoom toolbar, thiết bị vật lý hoặc screen reader.

Các báo cáo Phase 1/2 trong `docs/` và screenshot cũ là lịch sử, không đại diện cho số đo Phase 3. Checkpoint bắt đầu Phase 3: `checkpoint/before-phase3` tại `4858d1c`. Không triển khai production; backend chỉ bắt đầu sau khi người dùng xác nhận giao diện.
