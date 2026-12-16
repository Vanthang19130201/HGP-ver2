# HOÀNG GIA PHÁT V2 — Phase 1: UI redesign

Bạn là Senior UI/UX Designer và PHP Full-stack Developer. Hãy thực sự chỉnh sửa/tạo file trong workspace, không chỉ trả lời bằng kế hoạch. Xây dựng bản giao diện responsive cho website Nội Thất Hoàng Gia Phát, lấy bố cục iStudio và ưu tiên tuyệt đối ảnh đã trích xuất từ Figma của tôi.

## 1. Nguồn và phạm vi
- `reference/istudio/`: source iStudio nguyên bản (giữ nguyên để đối chiếu), Bootstrap 5, CSS/SCSS, jQuery, Owl Carousel, WOW.js, Animate.css. Đọc index.html, css/style.css, css/bootstrap.min.css, scss/bootstrap.scss, js/main.js và LICENSE.txt trước khi viết code.
- `reference/brand/images/`: ảnh Figma. Dùng phiên bản JPG lớn nhất có sẵn, không dùng ảnh stock iStudio để thay thế. `reference/brand/logo-5191.png`: logo trắng từ website cũ, dùng trên nền đủ tối. `logo1-5475.png`: kiểm tra hình ảnh trước khi sử dụng làm favicon/logo phụ. Không thay đổi logo gốc.
- Tạo bản làm việc riêng `site/`, giữ nguyên reference. Giai đoạn này chỉ làm UI trang chủ và khung điều hướng, ưu tiên duyệt thiết kế trước khi làm backend. Không kết nối production, không chạy migration, không đụng 52 bảng cũ. Sau khi UI được duyệt sẽ chuyển sang PHP MVC server-rendered + MariaDB 10.3, Bootstrap 5; không React, Node server, Laravel, Docker, SSH. Có thể dùng công cụ build CSS trên máy local nếu cần, không yêu cầu build trên hosting.

## 2. Design tokens
Primary #795438; dark #3D2B1F; accent #B38B59; cream #F7F3ED; beige #E9DDCF; white #FFFFFF; body text #65594F. Đây là màu đề xuất, không phải token Figma đã xác minh. Dùng nền sáng chủ đạo, accent vừa phải. Font đề xuất Be Vietnam Pro (đảm bảo đủ dấu tiếng Việt, fallback system sans-serif); heading 600–700, body 400–500. Hero 56–72px desktop, 32–40px mobile; heading section 32–44px desktop, giảm phù hợp trên mobile; body 15–16px. Khoảng cách section 96px/48px, container tối đa 1320px. Giữ nét hình học tinh gọn iStudio, bo góc 0–6px, không lạm dụng shadow, gradient hoặc animation.

## 3. Homepage — bám cấu trúc iStudio
1. Navbar: logo trên nền phù hợp, menu Trang chủ / Giới thiệu / Dịch vụ / Không gian nội thất / Quy trình / Liên hệ, CTA Nhận tư vấn. Sticky header không nhảy layout; mobile collapse đúng Bootstrap; keyboard focus rõ.
2. Hero: giữ bố cục hai cột của `.hero-header`, tiêu đề “Kiến tạo không gian sống mang dấu ấn riêng”, mô tả “Thiết kế tinh tế. Thi công chỉn chu. Tối ưu từng không gian sống.”, hai CTA Khám phá không gian và Nhận tư vấn. `.header-carousel` dùng living-warm-wood.jpg, living-tv-wall.jpg, kitchen-island.jpg. Giữ khung màu và dots iStudio, giảm padding 90px trên màn hình nhỏ; tỉ lệ ảnh nhất quán, không kéo méo. Bốn điểm ngắn bên dưới: Thiết kế theo nhu cầu / Giải pháp vật liệu / Tối ưu công năng / Đồng hành hoàn thiện. Không bịa số năm/giải thưởng.
3. About: giữ layout ảnh ghép hai cột iStudio, dùng living-sunlight.jpg và workshop.jpg; đoạn giới thiệu ngắn, không bịa năng lực hay công trình đã thực hiện. Thay badge giải thưởng bằng nhãn trung tính.
4. Feature: giữ grid icon, dùng 4 điểm lợi thế như tư vấn cá nhân hóa, tối ưu không gian, lựa chọn vật liệu, quy trình rõ ràng. Chỉ ghi nội dung xác thực, không cam kết vô căn cứ.
5. Project: giữ grid `.project-item` và `.project-overlay`, đổi thành “Cảm hứng không gian nội thất” cho ảnh chưa xác minh. Dùng living-display-shelves.jpg (phòng khách), kitchen-dark-wood.jpg (bếp), bedroom-wood.jpg (phòng ngủ), wardrobe.jpg (tủ), armchairs.jpg (nội thất rời), tv-console.jpg (kệ TV). Desktop 3 cột, tablet 2, mobile 1. Ảnh 4:3 hoặc 3:2, object-fit: cover, object-position có chủ đích, không dùng ảnh stock. Link chỉ đến section hoặc trang có thật.
6. Service: giữ card iStudio nhưng 3 dịch vụ dự kiến: Thiết kế nội thất (kitchen-light-wood.jpg), Thi công nội thất (living-warm-wood.jpg), Sản xuất đồ gỗ theo yêu cầu (workshop.jpg). Xác minh mô tả dịch vụ trước khi đưa live.
7. Team → Quy trình làm việc: thay toàn bộ chân dung/nhân sự mẫu bằng 4 bước: Tiếp nhận nhu cầu, Tư vấn và lên ý tưởng, Thiết kế và báo giá, Thi công và bàn giao. Không dùng số liệu giả. Thiết kế 4 cột desktop, 2 cột tablet, 1 cột mobile.
8. Testimonial: ẩn nếu không có phản hồi thật được cấp phép; tuyệt đối không dùng testimonial demo, tên nhân vật mẫu hoặc ảnh chân dung stock. Có thể giữ cấu trúc component để bật sau.
9. Newsletter → Tư vấn: split layout với kitchen-window.jpg, form họ tên, điện thoại, nhu cầu, nội dung. Phase 1 chỉ demo UI/validation, ghi rõ chưa gửi dữ liệu; không giả lập thành công hay gửi thông tin cá nhân ra ngoài. Sau này PHP xử lý CSRF, validation và ghi `new_contacts`.
10. Footer: logo trắng trên nền dark, menu nhanh, thông tin doanh nghiệp đã xác minh (không tự đặt hotline, địa chỉ, Zalo). Giữ credit HTML Codex/ThemeWagon và LICENSE.txt. Nút liên hệ chỉ bật khi có URL thật.

## 4. File cần chỉnh trong bản sao
- `site/index.html`: nội dung tiếng Việt, lang=vi, một h1, heading semantic, section IDs, cấu trúc trên, ảnh local, meta mô tả.
- `site/css/style.css`: giữ CSS gốc khi dùng được. Tạo `site/css/hgp.css` load cuối để quản lý tokens và override. Đồng bộ cả .btn-primary, outline, .bg-primary, .text-primary, .bg-light, .bg-dark, border, hover, focus, carousel dots, overlay. Chỉ sửa :root là không đủ vì Bootstrap minified có màu được biên dịch cứng. Có thể sửa scss/bootstrap.scss trong bản sao và compile local, hoặc override CSS đầy đủ; không sửa trực tiếp thư viện minified nếu không cần.
- `site/js/main.js`: giữ carousel, WOW, sticky header và back-to-top; thêm guard nếu component thiếu, giảm chuyển động khi prefers-reduced-motion, pause slider nếu phù hợp, loại bỏ lỗi JS. Kiểm tra tương thích touch và keyboard.
- `site/img/hgp/`: copy các ảnh JPG Figma và logo cần dùng từ reference; không tham chiếu đường dẫn reference lúc chạy. Đảm bảo không còn ảnh demo hiển thị, kể cả background hero/about/newsletter trong CSS. Có thể tối ưu WebP nhưng giữ ảnh gốc reference. Hero đầu ưu tiên tải, ảnh dưới fold lazy load, khai báo width/height hoặc aspect-ratio tránh CLS.
- Các trang con sẽ làm ở phase tiếp theo; không để navigation dẫn link hỏng hoặc trang tiếng Anh demo. Dùng anchor đến section thực tế ở phase 1; không giả vờ hoàn thiện các trang chưa triển khai.

## 5. Kiểm thử và kết quả
- Kiểm tra ở 360, 390, 768, 1024, 1440px. Không tràn ngang, chữ có dấu không cắt, menu và carousel hoạt động, hình ảnh không biến dạng, contrast chữ/CTA đủ rõ.
- Kiểm tra mọi ảnh và link local, không còn nội dung demo tiếng Anh, số điện thoại giả, logo iStudio hiển thị ngoài credit bắt buộc; không lỗi console; ảnh không 404. Nếu có browser/Playwright hãy chạy và chụp ảnh kiểm tra desktop/mobile. Nếu không có thì ghi rõ chưa kiểm thử bằng trình duyệt.
- Tạo README.md hướng dẫn mở `site/index.html` bằng Live Server hoặc local server, ghi danh sách file đổi và việc còn lại. Không thêm secret hay backup SQL. Báo rõ đã thực hiện và đã test gì, không claim deploy hay backend hoàn thành.
- Sau duyệt UI: chuyển component sang PHP MVC + MariaDB hiện tại, dùng bảng `new_` tách khỏi `table_`, render HTML server-side, tạo Admin CRUD và kiểm thử subdomain. Không tự làm bước này hoặc deploy production trong phase 1.

Bắt đầu ngay: inspect workspace, copy template vào site/, triển khai homepage và CSS/JS theo yêu cầu trên, kiểm thử và báo kết quả.
