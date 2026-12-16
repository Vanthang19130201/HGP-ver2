# HGP-ver2 — Phase tiếp theo: Premium UI/UX Refinement & Interaction Completion

Hãy tiếp tục phát triển website Nội thất Hoàng Gia Phát trên source code hiện tại.

Repository: https://github.com/Vanthang19130201/HGP-ver2
Branch: main

Hãy chủ động làm việc với vai trò Senior Frontend Developer, UI/UX Designer và Creative Director có kinh nghiệm thiết kế website nội thất cao cấp.

## 1. Kiểm tra source code mới nhất

Trước khi chỉnh sửa:

- Kiểm tra git status, git log và commit mới nhất trên remote main.
- Đồng bộ source code mới nhất, không ghi đè những thay đổi local chưa được commit.
- Đọc README, cấu trúc thư mục, HTML, CSS, JavaScript và các bài kiểm thử hiện có.
- Kiểm tra những thay đổi kể từ commit b4b6dd2.
- Khởi chạy website và kiểm tra giao diện thực tế bằng trình duyệt.
- Không chỉ đọc code rồi kết luận giao diện hoạt động tốt.
- Chụp screenshot hiện trạng để đối chiếu trước và sau khi nâng cấp.

## 2. Định hướng thiết kế

Tiếp tục phát triển nhận diện hiện tại theo phong cách Modern Luxury, Premium Interior và Editorial Minimalism.

Giữ nguyên:

- Logo và nhận diện Hoàng Gia Phát.
- Bảng màu nâu gỗ, kem và trắng ấm.
- Hình ảnh nội thất hiện có.
- Tinh thần tối giản, sang trọng của thiết kế trước đó.
- Các chức năng đang hoạt động tốt.
- Nội dung và thông tin doanh nghiệp đã xác thực.

Không thay đổi toàn bộ thiết kế sang một template khác.

Tham khảo tư duy thiết kế của các thương hiệu nội thất cao cấp như Poliform, Minotti, Molteni&C và B&B Italia, nhưng không sao chép nguyên giao diện.

Ưu tiên chất lượng thị giác, sự tinh tế và tính nhất quán hơn số lượng hiệu ứng.

## 3. Sửa và nâng cấp menu Thêm

Đây là hạng mục ưu tiên cao nhất vì phần Thêm hiện chưa tương tác tốt trên giao diện thực tế.

Kiểm tra nguyên nhân gốc rễ trước khi sửa.

Rà soát:

- Event listener.
- Event bubbling.
- Focus management.
- Pointer events.
- Z-index và stacking context.
- Overflow clipping.
- ARIA expanded.
- Thuộc tính inert.
- Focusout.
- Xung đột JavaScript.
- Khả năng cache hoặc tải sai phiên bản asset.
- Tương tác trên desktop và mobile.

Thiết kế phần Thêm dưới dạng floating dropdown cao cấp, không phải danh sách chữ đơn giản.

Dropdown gồm:

- Về chúng tôi.
- Kiến thức nội thất.
- Hỗ trợ khách hàng.
- Chính sách bảo hành.
- Liên hệ với chúng tôi.

Mỗi mục cần có icon nhất quán, tiêu đề, mô tả ngắn và trạng thái hover rõ ràng.

Yêu cầu thiết kế:

- Nền sáng ấm.
- Border tinh tế.
- Shadow mềm, tự nhiên.
- Bo góc vừa phải.
- Khoảng cách nội dung hợp lý.
- Hiệu ứng mở và đóng mượt.
- Căn chỉnh chính xác với nút Thêm.
- Không bị cắt bởi header.
- Không tràn khỏi viewport.
- Không tạo cảm giác giống dropdown Bootstrap mặc định.

Yêu cầu tương tác:

- Click mở và click đóng.
- Click bên ngoài để đóng.
- Escape để đóng.
- Điều hướng bằng bàn phím.
- Touch hoạt động ổn định.
- Không tự đóng khi người dùng đang tương tác bên trong.
- Tất cả các mục phải dẫn đến đúng nội dung hoặc mở đúng chức năng.
- Trên mobile, dropdown hoạt động phù hợp với mobile drawer.
- Không làm ảnh hưởng đến tìm kiếm, mẫu đã lưu, dự toán và tư vấn.

## 4. Nâng cấp Header và Navigation

Hoàn thiện header để có cảm giác chuyên nghiệp như website thương hiệu nội thất cao cấp.

- Cân đối vị trí logo, navigation và nhóm công cụ bên phải.
- Điều chỉnh kích thước chữ, khoảng cách giữa các menu.
- Hoàn thiện trạng thái active theo section đang hiển thị.
- Xử lý sticky header khi cuộn.
- Đảm bảo độ tương phản trên hình ảnh hero.
- Làm transition khi header chuyển trạng thái mượt mà.
- Cải thiện icon tìm kiếm, bookmark và nút tư vấn.
- Kiểm tra vùng tương tác của từng nút.
- Không để header che mất tiêu đề khi điều hướng bằng anchor.

Header cần đẹp ở cả trạng thái đầu trang và sau khi cuộn.

## 5. Nâng cấp Hero Section

Giữ hình ảnh và tinh thần thiết kế hiện tại nhưng cải thiện chất lượng trình bày.

- Tối ưu tỷ lệ hình ảnh.
- Điều chỉnh vị trí headline.
- Cải thiện typography hierarchy.
- Tối ưu overlay để chữ dễ đọc nhưng không làm ảnh quá tối.
- Cải thiện CTA chính.
- Nâng cấp nút điều hướng carousel.
- Tối ưu chuyển cảnh giữa các ảnh.
- Tránh layout shift khi tải hình.
- Kiểm tra cách crop ảnh trên từng kích thước màn hình.

Không thêm nội dung quảng cáo chung chung hoặc thông tin doanh nghiệp chưa được xác thực.

## 6. Hoàn thiện toàn bộ giao diện trang chủ

Rà soát từng section theo thứ tự hiển thị.

### Mẫu nội thất

- Cải thiện hệ thống card.
- Đồng nhất tỷ lệ ảnh và khoảng cách.
- Nâng cấp bộ lọc danh mục.
- Cải thiện nút lưu mẫu.
- Thêm phản hồi trực quan khi lưu hoặc bỏ lưu.
- Đảm bảo click vào ảnh và tiêu đề mở đúng nội dung.
- Hoàn thiện empty state và trạng thái tìm kiếm.

### Hạng mục nhận làm

- Thiết kế lại cách trình bày card nếu cần thiết.
- Tạo phân cấp rõ giữa tên hạng mục và mô tả.
- Làm hover và trạng thái lựa chọn tinh tế.
- Giữ chức năng chọn nhiều hạng mục.
- Đảm bảo khách hàng hiểu bước tiếp theo sau khi lựa chọn.

### Giới thiệu và dịch vụ

- Cải thiện bố cục editorial.
- Cân đối hình ảnh với nội dung.
- Cải thiện typography.
- Nâng cấp cách trình bày danh sách dịch vụ.
- Đảm bảo mỗi dịch vụ có tương tác thực tế.

### Dự án

- Tạo bố cục hình ảnh chuyên nghiệp.
- Tối ưu tỷ lệ card.
- Hoàn thiện chức năng xem chi tiết.
- Phân biệt rõ dự án thực tế và hình ảnh tham khảo.
- Không tự tạo tên khách hàng, công trình hoặc thành tích không có dữ liệu xác thực.

### Kiến thức nội thất

- Hoàn thiện card bài viết.
- Cải thiện khả năng đọc.
- Làm rõ tiêu đề, mô tả và hành động xem bài.
- Chuẩn bị cấu trúc để có thể mở rộng thành trang bài viết độc lập.

### Footer

- Cải thiện phân cấp thông tin.
- Căn chỉnh các cột nội dung.
- Tối ưu thông tin liên hệ.
- Cải thiện CTA cuối trang.
- Đảm bảo footer không quá nặng về thị giác.
- Kiểm tra toàn bộ liên kết và nút bấm.

## 7. Hoàn thiện Design System

Rà soát và chuẩn hóa CSS hiện tại:

- Color tokens.
- Typography scale.
- Spacing scale.
- Border radius.
- Shadows.
- Button variants.
- Icon sizes.
- Container width.
- Grid system.
- Breakpoints.
- Transition duration.
- Focus states.

Loại bỏ các CSS trùng lặp hoặc xung đột nếu an toàn.

Không chồng thêm hàng loạt CSS override thiếu kiểm soát vào cuối stylesheet.

Sử dụng typography hỗ trợ tiếng Việt tốt. Giữ font hiện tại nếu phù hợp, chỉ thay đổi khi có lý do thiết kế rõ ràng.

## 8. Hoàn thiện tương tác

Audit toàn bộ website.

Mọi thành phần trông giống nút bấm hoặc có thể tương tác đều phải hoạt động thực tế.

Kiểm tra:

- Navigation.
- Dropdown.
- Mobile drawer.
- Carousel.
- Bộ lọc mẫu nội thất.
- Tìm kiếm.
- Bookmark.
- Chi tiết mẫu nội thất.
- Chi tiết dự án.
- Bài viết.
- Chọn nhu cầu.
- Dự toán.
- Form tư vấn.
- FAQ.
- Bảo hành.
- Liên hệ.
- Dialog và modal.
- Nút đóng và quay lại.
- Trạng thái rỗng.
- Validation.

Không sử dụng href="#" làm chức năng giả.

Không tạo nút chỉ để trang trí.

Không thông báo gửi form thành công nếu chưa có backend thực sự tiếp nhận dữ liệu.

## 9. SEO và cấu trúc frontend

Kiểm tra những nội dung quan trọng hiện đang được render hoàn toàn bằng JavaScript.

Trong phạm vi frontend hiện tại:

- Ưu tiên nội dung quan trọng có thể đọc được từ HTML.
- Giữ semantic HTML.
- Đảm bảo heading hierarchy chính xác.
- Tối ưu title, meta description và alt text.
- Chuẩn bị URL thân thiện cho trang dịch vụ, dự án và bài viết.
- Nếu triển khai trang chi tiết độc lập, phải đồng bộ header, footer và design system.
- Không tạo các trang rỗng hoặc nội dung placeholder hàng loạt.

Chuẩn bị kiến trúc để sau này chuyển sang PHP MVC và MariaDB mà không phải thiết kế lại frontend.

Giai đoạn này chưa triển khai backend, database, CMS hoặc hệ thống quản trị.

## 10. Responsive và accessibility

Kiểm tra bằng trình duyệt thực tế hoặc Playwright tại các viewport:

- 320px.
- 375px.
- 390px.
- 430px.
- 768px.
- 820px.
- 1024px.
- 1280px.
- 1440px.
- 1920px.

Kiểm tra thêm browser zoom 125% và 150%.

Yêu cầu:

- Không horizontal overflow.
- Không chồng chữ.
- Không cắt dropdown.
- Không có nút bấm quá nhỏ.
- Không có khoảng trắng bất hợp lý.
- Không có ảnh bị méo.
- Không có layout shift nghiêm trọng.
- Điều hướng được bằng bàn phím.
- Focus visible rõ ràng.
- Hỗ trợ prefers-reduced-motion.
- Tương phản màu sắc phù hợp.

## 11. Hiệu năng và triển khai

Website cần tiếp tục phù hợp với hosting PHP truyền thống như cPanel hoặc DirectAdmin.

- Không bổ sung framework nặng nếu không thực sự cần.
- Không yêu cầu Node.js server để vận hành production.
- Hạn chế dependency bên ngoài.
- Tối ưu kích thước ảnh và assets.
- Lazy load ảnh ngoài viewport.
- Ưu tiên tải ảnh hero.
- Kiểm tra lỗi 404 và JavaScript console.
- Xem xét cache busting cho CSS và JavaScript nếu có nguy cơ trình duyệt giữ asset cũ.
- Không thay đổi DNS, domain hoặc cấu hình hosting production trong giai đoạn này.

## 12. Kiểm thử và tự đánh giá

Không dừng lại ngay sau khi viết code.

Thực hiện quy trình:

Audit → Implement → Run → Screenshot → Review → Refine → Test.

Sử dụng Playwright hoặc công cụ browser testing có sẵn.

Kiểm thử đặc biệt phần Thêm bằng:

- Click chuột thực tế.
- Touch emulation.
- Keyboard navigation.
- Mở đóng nhiều lần.
- Chuyển đổi desktop sang mobile.
- Click các mục bên trong.
- Mở các dialog từ dropdown.
- Kiểm tra focus sau khi đóng.

Không chỉ dựa vào kết quả kiểm thử cũ đã commit trong repository.

Chụp screenshot mới sau khi hoàn thiện và tự đánh giá chất lượng giao diện. Nếu vẫn còn điểm thiếu tinh tế hoặc lỗi bố cục, tiếp tục chỉnh sửa trước khi kết thúc.

## 13. Quy tắc làm việc

- Chủ động đưa ra quyết định thiết kế phù hợp với nhận diện hiện tại.
- Không cần hỏi tôi về từng thay đổi nhỏ.
- Không chỉ đưa ra đề xuất hoặc kế hoạch. Hãy trực tiếp sửa source code.
- Không xóa chức năng đang hoạt động để đơn giản hóa công việc.
- Không tạo dữ liệu doanh nghiệp giả.
- Không ghi đè thay đổi của người khác.
- Không force push.
- Không triển khai lên hosting production.
- Ưu tiên chất lượng hoàn thiện thay vì thêm nhiều tính năng không cần thiết.

## 14. Kết quả bàn giao

Sau khi hoàn thiện:

1. Báo cáo commit ban đầu đã kiểm tra.
2. Giải thích nguyên nhân thực tế khiến menu Thêm chưa tương tác tốt.
3. Liệt kê những thay đổi UI/UX đã triển khai.
4. Liệt kê file đã chỉnh sửa.
5. Cung cấp screenshot trước và sau.
6. Báo cáo kết quả kiểm thử desktop, tablet và mobile.
7. Báo cáo lỗi còn tồn tại nếu có.
8. Cập nhật README với các thay đổi cần thiết.
9. Commit những thay đổi đã kiểm thử.
10. Push lên main nếu có quyền và không có xung đột. Nếu không, ghi rõ blocker và giữ nguyên commit local.

Commit message đề xuất:

refine(ui): elevate premium interface and complete navigation interactions

Hãy bắt đầu ngay bằng việc kiểm tra bản push mới nhất và chạy website. Tập trung hoàn thiện giao diện và trải nghiệm người dùng ở mức tốt nhất có thể trước khi chuyển sang phát triển backend.