# HGP-ver2 — Phase 4: Premium Visual Polish & Frontend Stability

Tiếp tục phát triển HGP-ver2 từ commit 348a6ad8112e1420a23d4603f245aa1ad17cf9a2 hoặc commit mới nhất trên main.

Giai đoạn trước đã triển khai 43 trang HTML, 67 trạng thái khách hàng và 134 khung desktop/mobile theo Design 2.1.

Giai đoạn này không cần mở rộng thêm hàng loạt tính năng. Hãy tập trung nâng chất lượng giao diện hiện có lên mức website nội thất cao cấp thực sự.

## 1. Audit trước khi chỉnh sửa

- Kiểm tra git status và remote main.
- Đọc FRONTEND-COVERAGE.md và FRONTEND-QUALITY-REPORT.md.
- Đọc builder, templates, CSS, main.js, pages.js và dữ liệu design21.json.
- Chạy website thực tế.
- Mở và đánh giá trực quan toàn bộ 43 trang.
- Đối chiếu screenshot với Design 2.1.
- Tìm những điểm giao diện còn thiếu tinh tế, thiếu đồng nhất hoặc gây khó sử dụng.

Không mặc định 134 trạng thái Verified đồng nghĩa với chất lượng thiết kế đã hoàn hảo.

## 2. Nâng cấp art direction

Phát triển bản sắc riêng của Hoàng Gia Phát theo phong cách Modern Luxury, Warm Natural Interior và Editorial Minimalism.

Tham khảo cách trình bày của Poliform, Minotti, Molteni&C, Rimadesio và B&B Italia nếu có thể truy cập.

Chỉ tham khảo tư duy thiết kế, không sao chép thương hiệu hoặc hình ảnh.

Tập trung vào:

- Typography cao cấp.
- Tỷ lệ bố cục.
- Nhịp điệu thị giác.
- Khoảng trắng.
- Hình ảnh nội thất.
- Màu sắc tự nhiên.
- Chi tiết đường kẻ và icon.
- Chất lượng CTA.
- Sự đồng nhất giữa các trang.

Loại bỏ cảm giác template đại trà, giao diện Bootstrap mặc định hoặc website AI-generated.

## 3. Hoàn thiện header và footer

Rà soát header trên toàn bộ trang.

- Cân đối logo, menu và công cụ.
- Tối ưu sticky header.
- Làm rõ active navigation.
- Tinh chỉnh menu Thêm.
- Hoàn thiện dropdown và mobile drawer.
- Giữ nguyên bản sửa pointer/focus.
- Đảm bảo header không che nội dung.
- Đồng nhất trạng thái hover, focus và active.

Footer cần gọn, sang trọng, dễ đọc và cân đối.

Không tự thêm thông tin liên hệ hoặc mạng xã hội chưa xác thực.

## 4. Nâng cấp trang chủ

- Đánh giá lại hero và tỷ lệ hình ảnh.
- Tinh chỉnh headline và CTA.
- Tối ưu cách crop ảnh trên mobile.
- Hoàn thiện carousel.
- Cải thiện chuyển tiếp giữa các section.
- Làm đẹp bố cục mẫu nội thất.
- Nâng cấp cách trình bày dịch vụ và dự án.
- Tránh các section có bố cục lặp lại nhàm chán.
- Tạo điểm nhấn thị giác nhưng không làm website rối.

## 5. Hoàn thiện trang con

Rà soát toàn bộ 43 trang HTML.

Đặc biệt:

- Danh mục 12 mẫu nội thất.
- Trang chi tiết mẫu.
- Dịch vụ.
- Dự án.
- Album ảnh.
- Giới thiệu.
- Kiến thức.
- Tìm kiếm.
- Mẫu đã lưu.
- Nhu cầu.
- Dự toán.
- Tư vấn.

Tạo sự khác biệt bố cục phù hợp với từng loại trang, không dùng một layout đơn điệu cho tất cả nội dung.

Đồng bộ breadcrumb, page title, CTA, container, spacing và typography.

## 6. Hoàn thiện trải nghiệm tương tác

Nâng cấp micro-interactions một cách tinh tế:

- Hover hình ảnh.
- Lưu và bỏ lưu mẫu.
- Chọn bộ lọc.
- Chuyển ảnh.
- Mở đóng dropdown.
- Mở đóng viewer.
- Chuyển bước form.
- Validation.
- Phản hồi khi tải xuống.
- Empty states.
- Focus states.

Không lạm dụng animation hoặc thêm hiệu ứng gây chậm website.

Tôn trọng prefers-reduced-motion.

Mọi tương tác phải có mục đích thực tế.

## 7. Tối ưu mobile

Không chỉ thu nhỏ giao diện desktop.

Hãy thiết kế bố cục mobile phù hợp với thao tác một tay, khả năng đọc và hành vi cuộn.

Kiểm tra:

- Menu và dropdown.
- Card nội thất.
- Bộ lọc.
- Gallery.
- Form nhiều bước.
- CTA.
- Bàn phím ảo.
- Safe area.
- Sticky elements.
- Footer.
- Vùng chạm.
- Chiều cao viewport động.

Ưu tiên kiểm thử Safari/iOS và WebKit nếu môi trường hỗ trợ.

Nếu không hỗ trợ, báo rõ chưa kiểm thử, không giả định đã tương thích hoàn toàn.

## 8. Kiểm tra cấu trúc code

Giữ một hệ thống frontend thống nhất.

Mọi thay đổi layout dùng chung phải được thực hiện trong template, builder hoặc stylesheet nguồn phù hợp.

Không sửa thủ công 43 file HTML generated rồi để builder ghi đè.

- Kiểm tra tính idempotent của builder.
- Loại bỏ CSS và JavaScript không còn sử dụng.
- Tránh thêm override thiếu kiểm soát.
- Kiểm tra dependency.
- Đảm bảo build lại không làm mất giao diện.
- Giữ content hash cho assets.
- Không thêm framework nặng.

## 9. Kiểm tra hiệu năng

Đo lại Lighthouse trên các nhóm trang chính, không chỉ trang chủ.

Mục tiêu:

- Performance mobile từ 90 trở lên trong điều kiện đo phù hợp.
- LCP không quá 2,5 giây.
- CLS không quá 0,1.
- Không có lỗi JavaScript.
- Không có broken links hoặc lỗi ảnh ngoài dự kiến.

Kiểm tra nhiều lượt để đánh giá dao động hiệu năng.

Giữ noindex trong môi trường phát triển.

Không tối ưu điểm Lighthouse bằng cách hy sinh chất lượng hình ảnh hoặc trải nghiệm người dùng.

## 10. Kiểm thử hồi quy

Chạy lại toàn bộ suite Phase 3.

Đảm bảo:

- 43 trang hoạt động.
- 67 trạng thái khách hàng không bị mất.
- 134 khung tham chiếu tiếp tục được kiểm tra.
- Menu Thêm hoạt động ổn định.
- Bookmark cũ được giữ.
- Tìm kiếm chính xác.
- Viewer hoạt động.
- REG-VP không bị lỗi.
- Form không mất lựa chọn ngoài dự kiến.
- Không lưu dữ liệu cá nhân.
- Không gửi dữ liệu lên máy chủ.

## 11. Nghiệm thu trực quan

Thực hiện ít nhất hai vòng visual review và refinement.

Chụp screenshot trước và sau tại các trang quan trọng.

Đánh giá bằng mắt, không chỉ dựa vào test tự động.

Nếu giao diện mới không đẹp hơn hoặc làm trải nghiệm kém hơn, điều chỉnh hoặc giữ lại phương án cũ.

## 12. Giới hạn phạm vi

FRONTEND ONLY.

Không triển khai PHP, Laravel, MariaDB, API, CMS, admin, authentication hoặc backend.

Không thay đổi hosting, DNS hoặc website production.

Không tạo giá bán, dữ liệu khách hàng, công trình, thành tích hoặc chính sách giả.

## 13. Bàn giao

Tạo docs/PHASE4-VISUAL-POLISH.md.

Báo cáo:

- Những vấn đề phát hiện.
- Thay đổi thiết kế.
- File đã chỉnh sửa.
- Screenshot trước/sau.
- Kết quả kiểm thử.
- Kết quả Lighthouse.
- Các giới hạn còn tồn tại.
- Những khác biệt có chủ đích so với Design 2.1.

Commit và push sau khi kiểm thử thành công, nếu có quyền và không có xung đột.

Commit message:

refine(frontend): elevate visual craftsmanship and cross-device stability

Hãy trực tiếp thực hiện, không chỉ viết kế hoạch. Ưu tiên chất lượng thiết kế và sự ổn định. Chưa chuyển sang backend cho đến khi tôi xác nhận giao diện đạt yêu cầu.