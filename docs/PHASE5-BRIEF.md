# HGP-ver2 — Phase 5: Master Visual Refinement & Complete Frontend Experience

Repository: https://github.com/Vanthang19130201/HGP-ver2

Branch: main

Commit tham chiếu: b18e072467e1966cf66321b39a922e5695fc24f3

## 1. Mục tiêu tổng thể

Tiếp tục phát triển website Nội thất Hoàng Gia Phát từ source code mới nhất.

Đóng vai trò một đội ngũ gồm:

- Creative Director.
- Senior UI/UX Designer.
- Senior Frontend Developer.
- Design System Engineer.
- Accessibility Specialist.
- QA Engineer.

Mục tiêu không còn là chỉ bổ sung đủ trang hoặc làm cho các bài kiểm thử pass.

Mục tiêu là hoàn thiện toàn bộ chất lượng thị giác, trải nghiệm người dùng và tương tác của website ở mức chuyên nghiệp, cao cấp, đồng nhất, có bản sắc thương hiệu riêng và đủ chất lượng để khách hàng nghiệm thu giao diện.

Hoàn thiện mọi thành phần từ header đến footer, trên tất cả 43 trang hiện có và 67 trạng thái giao diện khách hàng thuộc Design 2.1.

Đây là giai đoạn FRONTEND ONLY.

Không triển khai backend, PHP, Laravel, database, API, CMS, admin hoặc thay đổi hosting.

## 2. Kiểm tra phiên bản mới nhất

Trước khi thực hiện:

- Kiểm tra git status.
- Kiểm tra git log.
- Fetch remote main.
- Xác định commit mới nhất thực tế.
- Kiểm tra các thay đổi chưa commit.
- Không ghi đè công việc hiện có.
- Tạo checkpoint an toàn trước khi chỉnh sửa.

Đọc kỹ:

- README.md.
- AGENTS.md nếu có.
- docs/TYPOGRAPHY.md.
- docs/FRONTEND-COVERAGE.md.
- docs/FRONTEND-QUALITY-REPORT.md.
- docs/PHASE4-VISUAL-POLISH.md.
- docs/FRONTEND-DATA-REVIEW.md.
- Bộ bàn giao Design 2.1 nếu có trong workspace.
- Các bài kiểm thử hiện có.

Kiểm tra các file nguồn:

- templates/home.html.
- scripts/build_frontend.py.
- site/assets/data/design21.json.
- site/assets/css/hgp.css.
- site/assets/css/pages.css.
- site/assets/css/fonts.css.
- site/assets/css/bootstrap-base.css.
- site/assets/js/main.js.
- site/assets/js/pages.js.

Không chỉnh sửa thủ công hàng loạt 43 file HTML được generate.

Chỉnh sửa nguồn template, CSS, JavaScript và builder, sau đó build lại toàn bộ website.

Không chỉnh trực tiếp frontend.min.css nếu có thể tạo lại từ CSS nguồn.

## 3. Visual Audit toàn bộ website

Khởi chạy website thực tế.

Mở từng trang bằng trình duyệt, không chỉ đọc source.

Chụp screenshot trước khi chỉnh sửa.

Kiểm tra toàn bộ 43 trang và các trạng thái tương tác.

Đánh giá:

- Visual hierarchy.
- Alignment.
- Typography.
- Spacing.
- Composition.
- Image crop.
- Color balance.
- Contrast.
- Visual consistency.
- Navigation.
- CTA hierarchy.
- Readability.
- Interaction feedback.
- Mobile ergonomics.

Tạo docs/PHASE5-VISUAL-AUDIT.md.

Ghi rõ từng vấn đề quan sát được, nguyên nhân và phương án cải thiện.

Không mặc định các trang đang đẹp chỉ vì đã vượt qua kiểm thử kỹ thuật.

## 4. Creative Direction

Phát triển bản sắc riêng cho Hoàng Gia Phát:

HGP — Warm Architectural Luxury.

Định hướng kết hợp:

- Modern Luxury.
- Contemporary Interior.
- Architectural Editorial.
- Natural Materials.
- Timeless Minimalism.

Tham khảo tư duy trình bày của Poliform, Minotti, Molteni&C, B&B Italia và Aesop.

Không sao chép bố cục hoặc nhận diện thương hiệu khác.

Giao diện cần truyền tải:

- Sự tinh tế.
- Chất lượng vật liệu.
- Tính chuyên nghiệp.
- Sự ấm áp của không gian sống.
- Sự rõ ràng trong dịch vụ.
- Niềm tin đối với doanh nghiệp.

Tránh:

- Giao diện giống template Bootstrap mặc định.
- Giao diện mang cảm giác AI-generated.
- Quá nhiều card hình chữ nhật giống nhau.
- Quá nhiều pill.
- Quá nhiều border radius.
- Shadow đậm.
- Gradient không cần thiết.
- Animation phô trương.
- Khoảng trắng quá lớn mà không có mục đích.
- Chữ quá nhỏ hoặc quá mờ.
- Nội dung marketing sáo rỗng.

## 5. Hoàn thiện Design System

Giữ font Lora và Inter tự lưu hiện tại nếu phù hợp.

Không tiếp tục thay font chỉ vì muốn tạo khác biệt.

Chuẩn hóa toàn bộ:

- Brand colors.
- Background surfaces.
- Text colors.
- Semantic status colors.
- Heading scale.
- Body text scale.
- Font weights.
- Line heights.
- Letter spacing.
- Spacing tokens.
- Container widths.
- Grid columns.
- Border treatments.
- Border radius.
- Button variants.
- Link styles.
- Icon sizes.
- Input styles.
- Focus states.
- Hover states.
- Disabled states.
- Loading states.
- Empty states.
- Animation duration.
- Z-index layers.
- Responsive breakpoints.

Đảm bảo chữ tiếng Việt hiển thị đúng dấu và không bị cắt.

Rà soát CSS trùng lặp giữa hgp.css và pages.css.

Hợp nhất những quy tắc có thể dùng chung.

Không thêm hàng loạt override và !important để vá lỗi.

Tạo hệ thống component nhất quán, dễ mở rộng.

## 6. Header — hoàn thiện ở mức cao cấp

Thiết kế và tinh chỉnh toàn bộ header.

Kiểm tra cả hai dạng:

- Header trang chủ trên hero.
- Header nền sáng của trang con.

Yêu cầu:

- Logo đúng tỷ lệ, không quá nhỏ hoặc mất cân đối.
- Kiểm tra độ tương phản logo trên nền sáng và nền tối.
- Navigation căn chỉnh chính xác.
- Khoảng cách menu nhất quán.
- Kích thước chữ đủ dễ đọc.
- Trạng thái active rõ ràng nhưng tinh tế.
- Icon tìm kiếm và lưu mẫu cùng hệ thống nét.
- Nút tư vấn nổi bật vừa đủ.
- Header khi cuộn có chuyển đổi tự nhiên.
- Không giật hoặc dịch chuyển bố cục.
- Không che nội dung trang.
- Không che phần tử được focus.
- Không tràn ngang tại breakpoint.
- Không để thanh điều hướng chiếm quá nhiều chiều cao.

Đánh giá lại breakpoint hiện tại khi chuyển navigation sang mobile drawer.

Chỉ thay đổi breakpoint nếu có bằng chứng bố cục tốt hơn.

## 7. Menu Thêm và Mobile Navigation

Giữ các bản sửa pointer, focusout và inert hiện có.

Không làm hồi quy lỗi dropdown trước đây.

Hoàn thiện:

- Dropdown Thêm trên desktop.
- Mobile drawer.
- Accordion trong mobile menu.
- Active state.
- Icon.
- Tiêu đề.
- Mô tả.
- Khoảng cách.
- Hover.
- Focus.
- Arrow indicator.
- Hiệu ứng mở và đóng.
- Scroll bên trong khi chiều cao màn hình thấp.

Kiểm tra dropdown trên tất cả nhóm trang.

Tất cả menu phải dẫn đến đúng route.

Menu phải đóng đúng lúc, không tự đóng trong lúc người dùng thao tác nội bộ.

Kiểm tra click, touch, keyboard, Escape, click ngoài, resize và focus restoration.

Không sử dụng hover làm cách duy nhất để mở menu.

## 8. Hero Section

Đánh giá lại toàn bộ ba slide hiện tại.

Không chỉ sửa slide đầu tiên.

Mỗi slide cần:

- Điểm nhìn hình ảnh rõ ràng.
- Crop phù hợp với từng viewport.
- Overlay cân bằng.
- Tiêu đề dễ đọc.
- CTA rõ.
- Bố cục nhất quán.
- Điều hướng carousel tinh tế.

Ưu tiên hình ảnh nội thất.

Không để hero quá tối, chữ quá lớn che phần đẹp của ảnh hoặc hero quá cao trên màn hình nhỏ.

Đánh giá phương án căn trái hiện tại và phương án editorial khác nếu thực sự tốt hơn.

Không bắt buộc thay đổi chỉ để tạo cảm giác mới.

Tối ưu mobile hero như một thiết kế riêng, không đơn thuần thu nhỏ desktop.

Kiểm tra swipe, keyboard, carousel controls, reduced motion và layout shift.

## 9. Hoàn thiện toàn bộ trang chủ

Rà soát mọi section theo thứ tự từ đầu đến cuối.

Tạo nhịp điệu thị giác thông qua sự kết hợp:

- Hình ảnh lớn.
- Khoảng trắng.
- Bố cục editorial.
- Typography.
- Đường phân cách tinh tế.
- Những vùng nền có sắc độ nhẹ.

Tránh sử dụng cùng một bố cục lặp lại cho tất cả section.

Hoàn thiện:

- Hero.
- Mẫu nội thất nổi bật.
- Hạng mục nhận làm.
- Giới thiệu doanh nghiệp.
- Dịch vụ.
- Dự án tham khảo.
- Kiến thức nội thất.
- Chọn nhu cầu.
- CTA cuối trang.
- Footer.

Đảm bảo mọi section có vai trò rõ ràng.

Trang chủ cần tạo cảm giác như một website thương hiệu nội thất, không phải một danh sách module chức năng ghép lại.

## 10. Danh mục 12 mẫu nội thất

Hoàn thiện trang catalog.

Đánh giá:

- Page intro.
- Breadcrumb.
- Bộ lọc.
- Tìm kiếm.
- Số lượng kết quả.
- Grid.
- Card.
- Aspect ratio.
- Hình ảnh.
- Tiêu đề.
- Metadata.
- Icon bookmark.
- Trạng thái hover.
- Empty state.

Thiết kế card theo phong cách editorial gallery.

Ảnh phải là trọng tâm.

Không đặt quá nhiều nội dung hoặc nút trên ảnh.

Cân nhắc mật độ hiển thị trên desktop và tablet để người dùng có thể khám phá nhiều mẫu mà không làm mất chất lượng hình ảnh.

Mobile phải dễ duyệt và dễ sử dụng bộ lọc.

Kiểm tra đầy đủ trạng thái lọc theo phòng, vật liệu, tìm kiếm và mẫu đã lưu.

## 11. Trang chi tiết của 12 mẫu nội thất

Hoàn thiện tất cả 12 trang, không chỉ dùng một trang để kiểm tra đại diện.

Thiết kế:

- Breadcrumb.
- Gallery ảnh.
- Tên mẫu.
- Danh mục.
- Vật liệu.
- Mô tả.
- Nút lưu.
- CTA tư vấn.
- Mẫu liên quan.
- Điều hướng quay lại.

Bố cục cần làm nổi bật chất liệu và hình ảnh.

Đánh giá khả năng sử dụng sticky thông tin hoặc CTA nếu phù hợp với chiều cao nội dung.

Không để sticky element gây khó khăn khi cuộn.

Cải thiện photo viewer:

- Backdrop.
- Nút đóng.
- Điều hướng ảnh.
- Bộ đếm.
- Caption.
- Touch.
- Swipe.
- Keyboard.
- Focus restoration.

Không crop sai hình ảnh quan trọng.

Không tự thêm thông số kỹ thuật hoặc giá chưa được xác nhận.

## 12. Trang dịch vụ

Hoàn thiện trang tổng hợp và 5 trang chi tiết.

Không tạo cảm giác năm trang chi tiết giống hệt nhau ngoài việc thay chữ.

Có thể sử dụng cùng component nhưng thay đổi cách trình bày phù hợp với nội dung thực tế.

Tối ưu:

- Hình ảnh đại diện.
- Tiêu đề.
- Mô tả.
- Phân cấp nội dung.
- Các nhóm thông tin.
- Quy trình liên quan.
- CTA tư vấn.
- Dịch vụ liên quan.

Không thêm thành tích, chứng nhận, cam kết hoặc thông tin chưa được cung cấp.

## 13. Dự án và Portfolio

Nâng cấp trang dự án theo phong cách portfolio nội thất cao cấp.

Đánh giá bố cục hai dự án hiện tại.

Sử dụng hình ảnh lớn, khoảng trắng và caption phù hợp.

Hoàn thiện trang chi tiết dự án:

- Hero ảnh hoặc gallery.
- Tiêu đề dự án.
- Nội dung giới thiệu.
- Thông tin vật liệu.
- Album.
- Điều hướng ảnh.
- Lightbox.
- CTA theo dự án.
- Nội dung liên quan.

Giữ nhãn hình ảnh minh họa khi dữ liệu chưa xác thực là công trình thực tế.

Không tạo khách hàng hoặc địa điểm giả.

## 14. Kiến thức nội thất

Thiết kế như một editorial journal.

Hoàn thiện:

- Trang danh sách bài viết.
- Card bài viết.
- Hình ảnh.
- Tiêu đề.
- Mô tả.
- Metadata có dữ liệu xác thực.
- Trang chi tiết bài viết.
- Chiều rộng cột đọc.
- Typography.
- Heading hierarchy.
- Khoảng cách đoạn văn.
- Liên kết nội dung liên quan.

Không để trang bài viết giống một modal được chuyển thành trang lớn.

Không thêm ngày xuất bản hoặc tên tác giả giả.

## 15. Các trang thông tin doanh nghiệp

Hoàn thiện giao diện:

- Giới thiệu.
- Vật liệu.
- Quy trình.
- FAQ.
- Bảo hành.
- Bảo mật.
- Điều khoản.

Mỗi trang cần được thiết kế đúng mục đích.

Trang giới thiệu nên có phong cách kể chuyện thương hiệu.

Trang vật liệu nên dễ xem và so sánh.

Trang quy trình nên có trình tự rõ ràng.

FAQ cần dễ tìm và đọc câu trả lời.

Các trang chính sách cần ưu tiên readability, heading và khoảng cách.

Không dùng một template nội dung đơn điệu cho mọi loại trang nếu có thể cải thiện.

## 16. Tìm kiếm và Mẫu đã lưu

Hoàn thiện toàn bộ trạng thái:

- Chưa nhập.
- Đang nhập.
- Gợi ý.
- Có kết quả.
- Không có kết quả.
- Danh sách đã lưu.
- Danh sách trống.
- Bỏ lưu.
- Xóa danh sách.

Thiết kế kết quả tìm kiếm dễ quét thông tin.

Giữ tìm kiếm tiếng Việt có dấu và không dấu.

Cải thiện phản hồi lưu mẫu nhưng tránh toast quá lớn hoặc che CTA.

Giữ tương thích với bookmark hiện có.

Không làm mất dữ liệu người dùng khi cập nhật frontend.

## 17. Customer Journey — Chọn nhu cầu

Nâng cấp toàn bộ luồng nhu cầu thành một trải nghiệm chuyên nghiệp.

Hoàn thiện giao diện từng bước:

- Nhu cầu.
- Hạng mục.
- Tóm tắt.
- Xem trước bản tải xuống.

Thiết kế stepper rõ ràng.

Người dùng luôn biết:

- Đang ở bước nào.
- Đã hoàn thành phần nào.
- Cần chọn gì tiếp theo.
- Có thể quay lại sửa ở đâu.

Cải thiện:

- Choice cards.
- Radio.
- Checkbox.
- Selected states.
- Disabled states.
- Validation.
- Summary.
- CTA tiếp tục.
- CTA quay lại.
- Tải bản tóm tắt.

Không làm form giống giao diện quản trị.

Đảm bảo giữ nguyên lựa chọn khi chuyển bước.

Không làm hồi quy ca Văn phòng hoặc nhiều hạng mục.

## 18. Dự toán

Hoàn thiện giao diện dự toán theo hướng trực quan, dễ hiểu và cao cấp.

Tối ưu:

- Phân nhóm trường dữ liệu.
- Label.
- Placeholder phù hợp.
- Đơn vị đo.
- Kích thước.
- Diện tích.
- Vật liệu.
- Hạng mục.
- Thông báo lỗi.
- Tóm tắt thông số.
- Điều hướng.
- CTA tư vấn.

Không tự tạo bảng giá.

Không tính số tiền khi thiếu đơn giá được duyệt.

Giữ trạng thái trung thực rằng khách hàng cần báo giá thực tế.

## 19. Tư vấn và xác nhận

Hoàn thiện mọi trạng thái của form tư vấn.

Thiết kế form và bản tóm tắt nhu cầu đồng bộ.

Cải thiện:

- Form layout.
- Label.
- Required fields.
- Focus state.
- Error state.
- Inline validation.
- Review state.
- Edit state.
- Confirmation.
- Local-only completion state.

Kiểm tra keyboard trên mobile, viewport khi nhập liệu, scroll đến trường lỗi và tránh nút bị che.

Không gửi dữ liệu ra ngoài.

Không lưu thông tin cá nhân vào localStorage hoặc sessionStorage.

Không thông báo đã gửi thành công tới Hoàng Gia Phát.

Không triển khai backend.

## 20. Footer — hoàn thiện toàn diện

Đây là hạng mục đặc biệt quan trọng.

Thiết kế footer như một phần hoàn chỉnh của nhận diện thương hiệu.

Kiểm tra cả trạng thái gọn và mở rộng.

Hoàn thiện:

- Logo.
- Tên thương hiệu.
- Hotline.
- Email.
- Địa chỉ đã xác thực.
- Liên kết điều hướng.
- Dịch vụ.
- Chính sách.
- Thông tin bản quyền.
- CTA liên hệ.
- Các URL mạng xã hội đã được xác nhận.

Tối ưu:

- Bố cục cột.
- Khoảng trắng.
- Chiều cao.
- Typography.
- Contrast.
- Căn lề.
- Độ dài dòng.
- Hover.
- Focus.
- Expand/collapse interaction.

Footer không được quá nặng, quá cao hoặc có khoảng trống khó hiểu.

Mobile cần dễ đọc, dễ tìm thông tin và không buộc người dùng phải cuộn quá nhiều.

Không thêm URL mạng xã hội giả.

Không xóa attribution bắt buộc theo giấy phép.

## 21. Micro-interactions và trạng thái hệ thống

Rà soát toàn bộ thành phần tương tác.

Chuẩn hóa:

- Button hover.
- Button active.
- Focus visible.
- Loading feedback.
- Bookmark feedback.
- Dropdown transition.
- Dialog transition.
- Accordion.
- Image hover.
- Form validation.
- Disabled state.
- Empty state.
- Image fallback.
- 404.

Ưu tiên chuyển động nhẹ, tự nhiên và phản hồi rõ.

Không thêm animation gây chậm trang.

Không dùng animation để che lỗi bố cục.

Hỗ trợ prefers-reduced-motion.

## 22. Mobile-first visual refinement

Không chỉ dùng responsive CSS để thu nhỏ desktop.

Đánh giá mobile như một trải nghiệm thiết kế độc lập.

Kiểm tra đặc biệt:

- Header.
- Logo.
- Drawer.
- Hero.
- Navigation.
- Card.
- Bộ lọc.
- Gallery.
- Lightbox.
- Form.
- Stepper.
- CTA.
- Footer.
- Safe area.
- Touch target.
- Bàn phím ảo.
- Landscape orientation.
- Scroll.

Tất cả thành phần cần hoạt động tốt ngay cả ở màn hình nhỏ.

Không dùng font quá nhỏ để ép nội dung vừa màn hình.

Không ẩn nội dung quan trọng chỉ để bố cục đẹp.

## 23. Chuẩn hóa cấu trúc và hiệu năng

Giữ kiến trúc frontend tĩnh hiện tại.

Không đưa React, Vue, Next.js hoặc framework khác vào nếu không thực sự cần thiết.

Không yêu cầu Node server trong production.

Rà soát:

- CSS không sử dụng.
- JavaScript trùng lặp.
- Asset loading.
- Responsive images.
- srcset.
- sizes.
- WebP.
- Font preload.
- Vietnamese font subsets.
- Lazy loading.
- Cache busting.
- Image dimensions.
- Layout stability.

Chạy lại Lighthouse sau đợt refinement.

Mục tiêu trong môi trường đo phù hợp:

- Performance mobile từ 90 trở lên.
- Accessibility từ 95 trở lên.
- Best Practices từ 95 trở lên.
- LCP không quá 2,5 giây.
- CLS không quá 0,1.

Báo cáo số đo thực tế.

Không bỏ noindex của bản thử nghiệm chỉ để tăng điểm SEO.

Không tuyên bố đạt mục tiêu nếu chưa đo.

## 24. Kiểm thử toàn bộ website

Kiểm tra đủ 43 route và 67 trạng thái khách hàng.

Không chỉ kiểm tra trang chủ hoặc bốn trang đại diện.

Viewport:

- 320px.
- 360px.
- 375px.
- 390px.
- 414px.
- 430px.
- 768px.
- 820px.
- 1024px.
- 1280px.
- 1366px.
- 1440px.
- 1536px.
- 1920px.

Kiểm tra các kích thước màn hình có chiều cao thấp.

Kiểm tra zoom 125% và 150%, ghi rõ là zoom thực hay emulation.

Sử dụng Chrome và WebKit. Bổ sung Firefox nếu môi trường hỗ trợ.

Kiểm tra:

- Không horizontal overflow.
- Không text clipping.
- Không broken links.
- Không broken assets.
- Không console errors.
- Không layout shift nghiêm trọng.
- Không mất focus.
- Không nút chết.
- Không click nhầm do overlay.
- Không lỗi khi refresh route.
- Không lỗi Back và Forward.
- Không lỗi khi quay lại luồng nhiều bước.
- Không mất bookmark.
- Không mất lựa chọn nội thất ngoài những giới hạn đã quy định.

Chạy toàn bộ regression suite hiện có.

Bổ sung các ca kiểm thử cần thiết.

## 25. Visual QA nhiều vòng

Thực hiện quy trình bắt buộc:

Audit → Art Direction → Implement → Browser Test → Screenshot → Visual Review → Refine → Retest.

Sau mỗi nhóm thay đổi, mở lại trình duyệt.

Chụp ảnh trước và sau.

Quan sát từng ảnh thực tế.

Không chỉ tạo screenshot mà không xem.

Nếu giao diện còn mất cân đối, thiếu tinh tế hoặc thiếu đồng nhất thì tiếp tục chỉnh sửa.

Không dừng lại chỉ vì tất cả test kỹ thuật đã pass.

Tự đánh giá mỗi nhóm giao diện dựa trên:

- Brand identity.
- Visual hierarchy.
- Typography.
- Composition.
- Spacing.
- Image presentation.
- Interaction quality.
- Responsive quality.
- Accessibility.
- Consistency.

Điểm tự đánh giá chỉ phục vụ nội bộ, không thay thế việc người dùng duyệt thiết kế.

Ưu tiên chất lượng thay vì số lượng file thay đổi.

## 26. Báo cáo và bằng chứng

Tạo:

- docs/PHASE5-VISUAL-AUDIT.md.
- docs/PHASE5-MASTER-UI-REPORT.md.
- tests/phase5/results.json.
- tests/phase5/before/.
- tests/phase5/after/.

Cập nhật docs/FRONTEND-COVERAGE.md với bằng chứng mới khi trạng thái được kiểm thử lại.

Lưu screenshot desktop và mobile của từng route và những trạng thái tương tác quan trọng.

Tạo contact sheet tổng hợp theo nhóm trang để người dùng dễ đánh giá.

Báo cáo:

- Commit bắt đầu.
- Các vấn đề thị giác quan sát được.
- Các thay đổi đã thực hiện.
- Các quyết định thiết kế.
- Lý do thay đổi.
- File đã chỉnh sửa.
- Kết quả kiểm thử.
- Kết quả Lighthouse.
- Screenshot trước và sau.
- Vấn đề còn tồn tại.
- Giới hạn môi trường kiểm thử.
- Những phần cần người dùng xác nhận.

Không sử dụng báo cáo kiểm thử cũ để thay thế kiểm thử mới.

## 27. Quy tắc bắt buộc

Được chủ động đưa ra quyết định thiết kế và thay đổi bố cục nếu có lợi cho chất lượng giao diện.

Không cần hỏi tôi về từng chi tiết nhỏ.

Không xóa chức năng hiện có để đơn giản hóa giao diện.

Không bỏ trang hoặc trạng thái đã triển khai.

Không tạo dữ liệu doanh nghiệp giả.

Không sao chép toàn bộ website thương hiệu khác.

Không chỉnh sửa website cũ.

Không thay đổi DNS hoặc hosting.

Không triển khai PHP, Laravel, backend, MariaDB, MySQL, API, CMS, admin hoặc authentication.

Giữ toàn bộ website hoạt động bằng frontend tĩnh.

Chưa chuyển sang backend cho đến khi tôi duyệt giao diện.

## 28. Hoàn thành và push

Sau khi hoàn thiện:

- Build lại toàn bộ frontend.
- Chạy audit_site.py.
- Kiểm tra cú pháp JavaScript.
- Chạy regression suite.
- Kiểm tra screenshot mới.
- Kiểm tra git diff.
- Đảm bảo không commit file tạm, dependency hoặc thông tin nhạy cảm.
- Cập nhật README.
- Commit.
- Push lên main nếu có quyền và không có xung đột.

Không force push.

Không tự triển khai lên hosting production.

Commit message đề xuất:

refine(ui): finalize premium visual identity and all customer frontend experiences

Hãy bắt đầu bằng việc kiểm tra bản push mới nhất và mở toàn bộ website để đánh giá trực quan.

Đây phải là một đợt hoàn thiện giao diện tổng thể từ header đến footer, trên tất cả các trang và trạng thái, không phải một bản sửa typography hoặc CSS nhỏ.

Tập trung làm website đẹp nhất có thể, chuyên nghiệp, tinh tế, có bản sắc Hoàng Gia Phát và tương tác thực tế.

Hãy trực tiếp thực hiện thay vì chỉ lập kế hoạch.