# Phase 4 — Premium Visual Polish & Frontend Stability

Bắt đầu từ `348a6ad8112e1420a23d4603f245aa1ad17cf9a2`, working tree sạch và local main đồng bộ origin/main. Phạm vi giữ nguyên 43 trang / 67 trạng thái khách hàng, frontend tĩnh. Không mở rộng backend hoặc dữ liệu doanh nghiệp.

## Audit và hướng thiết kế

Đã đọc coverage, quality report, builder, template, CSS/JS và dữ liệu Design 2.1; chạy local website và chụp/đánh giá 43 trang ở desktop/mobile (86 lượt). Các khung Design 2.1 và báo cáo Phase 3 là nguồn đối chiếu, không được coi là bằng chứng thiết kế đã hoàn hảo.

Tham khảo cấu trúc nhóm sản phẩm và mạch nội dung trên [Poliform](https://www.poliform.it/en/), [Minotti](https://www.minotti.com/en) và [Rimadesio](https://www.rimadesio.it/en/). Không sao chép ảnh, logo, nội dung hay nhận diện của các thương hiệu này. Art direction vẫn là bảng màu Hoàng Gia Phát, Inter/Lora, ảnh được bàn giao và tinh thần nội thất tự nhiên.

Các vấn đề tìm thấy:

- Dịch vụ, dự án, bài viết và mẫu đang dùng lưới/chi tiết gần giống nhau; nhịp trang thiếu khác biệt.
- Nút pill và khối nền ghi chú lặp nhiều, cạnh tranh với hình ảnh; breadcrumb giống CTA.
- Heading trong nội dung bài viết/quy trình đang chỉ là đoạn văn, chưa có phân cấp đủ rõ.
- Mobile có bộ lọc trang chủ xuống dòng lẻ, vùng điều khiển viewer thừa khi chỉ có một ảnh; safe area và viewport thấp chưa được xử lý rõ.
- Query chọn trước được áp sau khi hydrate checkbox; reset có thể áp lại query cũ. Lựa chọn công trình chưa hoàn chỉnh chưa được giữ ngay khi thay đổi.
- Carousel giữ promise lỗi trong cache và suy ra index từ URL; retry sau mạng lỗi và đổi kích thước có thể không nhất quán.
- WebKit thực sự có touch-adjusted click chuyển từ vùng nhãn menu sang nút Thêm gần đó, làm đóng disclosure. Đây là phát hiện mới qua test, không phải giả định tương thích Safari.

## Thay đổi

| Nhóm | Kết quả |
|---|---|
| Typography/CTA | Tăng độ thoáng line-height và giảm tracking âm; CTA có cạnh gọn 2px, breadcrumb chuyển thành liên kết nhẹ. Giữ font tiếng Việt và bảng màu. |
| Mẫu nội thất | Ảnh tỷ lệ 3:2, bookmark 44px trên ảnh, metadata và tiêu đề gọn; bỏ nút lưu dạng pill lặp dưới từng card. |
| Dịch vụ | Lưới hai cột rộng hơn, số thứ tự nhẹ; mục cuối thành bố cục ảnh/chữ trải ngang để kết thúc danh sách có chủ ý. |
| Dự án/bài viết | Nhịp hai cột lệch có kiểm soát, ảnh chi tiết dự án lớn hơn; bài đọc có độ dài dòng riêng và subheading ngữ nghĩa. Mobile trở lại mạch một cột, không giữ khoảng lệch desktop. |
| Ghi chú/footer | Ghi chú dùng đường kẻ và nhãn nhỏ thay khối nền lặp; footer dùng tên thương hiệu serif, khoảng cách và vùng chạm rõ. Giữ nguyên thông tin liên hệ đã có. |
| Mobile/viewer | Safe-area padding cho header/drawer/toast/viewer; không cố định nội dung theo viewport cũ; sidebar tư vấn trở lại static khi màn hình thấp; điều khiển một ảnh không hiển thị mũi tên vô nghĩa. |
| Tương tác | Download có phản hồi thật về việc tạo tệp; lỗi form liên kết aria-describedby và focus đúng nhóm thiếu; carousel retry và breakpoint fallback được sửa. |
| Menu đa engine | Giữ guard pointer/focus Phase 3, bổ sung đối chiếu pointer target trước khi xử lý click bị WebKit điều chỉnh. Không dùng delay mơ hồ để đóng/mở menu. |
| Code/build | Thay đổi ở builder/template/CSS nguồn và controller dùng chung. Builder vẫn ghi nguyên tử, không tạo lại file nếu byte không đổi; không thêm framework/dependency production. |

Đo LCP phát hiện ảnh đầu danh mục vẫn lazy load dù nằm trong màn hình đầu (một lượt 2.58s). Đã ưu tiên riêng ảnh này, giữ lazy loading cho ảnh còn lại và giữ nguyên byte/chất lượng ảnh. Hai báo cáo `catalog-before-priority-*.json` lưu lần đo chẩn đoán; bảng bên dưới là các lượt đo sau thay đổi cuối.

## Hai vòng visual review

1. **Before → round1:** xem 43 trang, đối chiếu Design 2.1/Phase 3, thực hiện thay đổi typography, card, page-family layouts, CTA và ghi chú. Chụp 18 lượt desktop/mobile cho các trang tiêu biểu và mở ảnh toàn trang.
2. **Round1 → after:** nhận thấy bộ lọc mobile xuống dòng lẻ và dịch vụ cuối bị để trống nửa hàng; đổi thanh lọc thành một hàng cuộn, thiết kế lại mục cuối, làm gọn viewer. Chụp lại toàn bộ 43 trang ở hai kích thước, xem đủ 8 sheet và ảnh dài của trang chủ/dịch vụ/dự án/danh mục.

Các phương án giữ lại: hero ảnh phủ và nội dung trái từ Phase 3, original imagery/crop, native drawer/viewer, footer gọn/mở rộng. Không ép mọi trang thành cùng một template hoặc thay ảnh để đạt điểm hiệu năng.

| Trang | Trước | Sau |
|---|---|---|
| Trang chủ mobile | [Before](../tests/phase4/before/full-mobile-home.jpg) | [After](../tests/phase4/after/full-mobile-home.jpg) |
| Dịch vụ desktop | [Before](../tests/phase4/before/full-desktop-dich-vu_.jpg) | [After](../tests/phase4/after/full-desktop-dich-vu_.jpg) |
| Dự án desktop | [Before](../tests/phase4/before/full-desktop-du-an_.jpg) | [After](../tests/phase4/after/full-desktop-du-an_.jpg) |
| Danh mục mobile | [Before](../tests/phase4/before/full-mobile-mau-noi-that_.jpg) | [After](../tests/phase4/after/full-mobile-mau-noi-that_.jpg) |
| Tư vấn mobile | [Before](../tests/phase4/before/full-mobile-tu-van_.jpg) | [After](../tests/phase4/after/full-mobile-tu-van_.jpg) |

Sheet và ảnh viewport còn lại nằm trong `tests/phase4/before`, `round1`, `after`. Đây là review bằng mắt và kiểm thử trạng thái; không tuyên bố pixel-perfect.

## Kiểm thử

- Chạy lại cả 5 suite: refinement (43 route × 13 độ rộng, zoom tương đương 125%/150%, REG-VP, saved/search/forms), header, keyboard, premium (134 khung), edge cases. [Kết quả runner](../tests/phase4/regression-results.json).
- Kiểm tra bổ sung query hydration/reset, giữ lựa chọn radio chưa hoàn chỉnh, focus lỗi form, carousel sau mạng lỗi, ảnh hero khi đổi breakpoint, download feedback và single-photo viewer. [Kết quả](../tests/phase4/stability-results.json).
- **WebKit trên Windows, cấu hình iPhone 13 emulation:** 43 trang tại 390/1280px, menu touch và nhãn nội bộ, điều hướng drawer, REG-VP, viewer/zoom, tư vấn local và xóa thông tin liên hệ sau refresh. [Kết quả](../tests/phase4/webkit-results.json). Lỗi menu ban đầu được tái hiện, sửa và retest thành công.
- Audit tài nguyên/links/alt/h1/ID/noindex và JS syntax pass. Builder idempotent cả byte và mtime của 45 file đầu ra. [Kết quả build](../tests/phase4/build-results.json).
- Test harness được sửa để chờ vòng sự kiện resize/media và native dialog cancel/close trước khi assert. Quan sát ban đầu xác nhận disclosure đã đóng sau sự kiện resize, nên không thêm delay vào giao diện để chữa một assertion chạy quá sớm.
- Không có lỗi JavaScript hoặc lỗi HTTP/ảnh ngoài dự kiến. Edge suite chủ động tạo một HTTP 404 và chặn ảnh để kiểm tra fallback/retry.

## Lighthouse mobile

Sáu nhóm trang, mỗi nhóm hai lượt chạy tuần tự khi các suite trình duyệt đã kết thúc. Cấu hình mobile mặc định Lighthouse, simulated Slow 4G và CPU 4× trên local server; mọi raw JSON được giữ. Bảng thể hiện cả hai lượt, không chọn riêng lượt tốt. Giữ noindex; không thay cache/gzip/hosting hoặc giảm chất lượng ảnh để tăng điểm.

| Trang/lượt | Performance | Accessibility | Best Practices | SEO | LCP | CLS | Báo cáo |
|---|---:|---:|---:|---:|---:|---:|---|
| home / 1 | 97 | 100 | 100 | 63 | 2.49s | 0.000 | [JSON](../tests/phase4/lighthouse/home-1.json) |
| home / 2 | 95 | 100 | 100 | 63 | 2.64s | 0.000 | [JSON](../tests/phase4/lighthouse/home-2.json) |
| catalog / 1 | 97 | 100 | 100 | 63 | 2.26s | 0.000 | [JSON](../tests/phase4/lighthouse/catalog-1.json) |
| catalog / 2 | 97 | 100 | 100 | 63 | 2.27s | 0.000 | [JSON](../tests/phase4/lighthouse/catalog-2.json) |
| product / 1 | 89 | 100 | 100 | 63 | 2.11s | 0.000 | [JSON](../tests/phase4/lighthouse/product-1.json) |
| product / 2 | 98 | 100 | 100 | 63 | 2.11s | 0.000 | [JSON](../tests/phase4/lighthouse/product-2.json) |
| service / 1 | 98 | 100 | 100 | 63 | 2.04s | 0.000 | [JSON](../tests/phase4/lighthouse/service-1.json) |
| service / 2 | 98 | 100 | 100 | 63 | 2.05s | 0.000 | [JSON](../tests/phase4/lighthouse/service-2.json) |
| project / 1 | 97 | 100 | 100 | 63 | 2.26s | 0.000 | [JSON](../tests/phase4/lighthouse/project-1.json) |
| project / 2 | 97 | 100 | 100 | 63 | 2.18s | 0.000 | [JSON](../tests/phase4/lighthouse/project-2.json) |
| consult / 1 | 99 | 100 | 100 | 63 | 1.66s | 0.000 | [JSON](../tests/phase4/lighthouse/consult-1.json) |
| consult / 2 | 99 | 100 | 100 | 63 | 1.66s | 0.000 | [JSON](../tests/phase4/lighthouse/consult-2.json) |

Mục tiêu Performance ≥90, LCP ≤2.5s và CLS ≤0.1 được đối chiếu với từng lượt; các số đo chưa đạt được giữ nguyên. Điểm local/throttling có thể dao động, không phải field data production. SEO vẫn chịu giới hạn noindex.

Lượt chi tiết mẫu đầu ghi Performance 89 cùng TBT khoảng 365ms, lượt thứ hai 98; giữ cả hai, không coi mọi lượt đều đạt 90. Trang chủ có một lượt LCP khoảng 2.64s, nên chưa tuyên bố LCP luôn dưới 2.5s. Danh mục sau ưu tiên ảnh đầu đạt khoảng 2.26s ở cả hai lượt. Một lượt Lighthouse bị Chrome Target closed được chạy lại vì chưa có kết quả hợp lệ; lỗi hạ tầng được ghi riêng, không biến thành điểm thành công giả.

Phiên bản đo: 13.8.0; raw JSON lưu user agent, cấu hình throttling và thời điểm từng lượt.

## File và khác biệt có chủ đích

- `scripts/build_frontend.py`: page-family markup, bookmark, note labels, heading structure và download status; tái sinh 43 HTML.
- `site/assets/css/hgp.css`, `pages.css` và bundle generated: art direction, spacing, mobile/safe-area và viewer.
- `site/assets/js/main.js`, `pages.js`: menu WebKit, carousel recovery, hydrate/reset/persist và phản hồi.
- `tests/phase4_*.cjs`, `scripts/measure_phase4.py`, `scripts/report_phase4.py`, `tests/phase4/`: QA và bằng chứng; toàn bộ tools Playwright/WebKit nằm trong `.browser-check/` bị ignore.
- `README.md`, `AGENTS.md`, coverage và báo cáo này: tài liệu vận hành/kiểm chứng.

Khác với Design 2.1: CTA cạnh gọn thay một số pill, nhịp ảnh/editorial theo từng nhóm trang, header/menu disclosure giữ bản sửa, footer có trạng thái mở rộng, bản dự toán không có giá chưa duyệt và tư vấn chỉ chuẩn bị trên thiết bị. Các khác biệt hỗ trợ khả năng đọc, bản sắc và phạm vi frontend-only.

## Giới hạn

WebKit emulation không thay thế thiết bị Safari/iOS thật. Chưa kiểm tra notch/safe-area và bàn phím ảo trên phần cứng thực, screen reader hoặc browser-toolbar zoom; zoom suite dùng CSS viewport/device scale tương đương. Direct HTTP 404 lần đầu vẫn cần error-document phía host; không đổi cấu hình hosting. Nội dung chính sách/giá/thông tin liên hệ cần doanh nghiệp duyệt như danh sách Phase 3. Không triển khai backend, gửi email/SMS, API, database, CMS, admin, authentication, production hoặc DNS.
