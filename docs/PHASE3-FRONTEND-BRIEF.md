# HGP-ver2 — Phase 3: Design 2.1 Coverage & Premium Frontend Completion

Tiếp tục phát triển website Nội thất Hoàng Gia Phát.

Repository: https://github.com/Vanthang19130201/HGP-ver2

Branch: main

Commit tham chiếu gần nhất: 4858d1c89030972d0453d8274de7978736be3416.

Tài liệu bổ sung: Hoang-Gia-Phat-Gui-Dev-2026-12-16.zip.

## 1. Mục tiêu

Hoàn thiện toàn bộ giao diện khách hàng của website, kết hợp những cải tiến UI/UX trong HGP-ver2 hiện tại với đầy đủ màn hình, nội dung, hình ảnh và luồng tương tác từ bộ bàn giao Design 2.1.

Đóng vai trò Senior UI/UX Designer, Creative Director, Senior Frontend Developer và QA Engineer.

Đây là giai đoạn FRONTEND ONLY.

Tuyệt đối chưa triển khai backend, PHP, Laravel, database, API, CMS, admin, authentication hoặc hosting.

Không thay thế repository HGP-ver2 bằng source fullstack trong ZIP.

## 2. Kiểm tra và đối chiếu đầu vào

Trước khi chỉnh sửa:

- Kiểm tra git status, git log và remote main mới nhất.
- Đọc source code hiện tại và các bài kiểm thử.
- Giải nén ZIP tham chiếu vào thư mục riêng.
- Không ghi đè source đang phát triển.
- Đọc 00-DOC-TRUOC.txt.
- Đọc docs/FIGMA-MAPPING.md.
- Đọc docs/DEV-HANDOVER.md.
- Đọc docs/MISSING-DATA.md.
- Đọc docs/QA-REPORT.md.
- Đọc AGENTS.md để hiểu nghiệp vụ và ràng buộc thiết kế phù hợp với frontend.
- Mở Hoang-Gia-Phat-Preview/index.html.
- Đối chiếu ảnh Desktop và Mobile.
- Đọc các thành phần frontend trong source fullstack để tham khảo.
- Đọc dữ liệu mẫu trong database/seeders/local.json.
- Đọc routes/web.php và config/hgp.php để hiểu cấu trúc trang và luồng sử dụng, không triển khai các route backend.

Bộ thiết kế có 94 cặp trạng thái desktop/mobile, gồm 67 trạng thái khách hàng và 27 trạng thái quản trị.

Giai đoạn này chỉ hoàn thiện 67 trạng thái khách hàng trên cả desktop và mobile, tương ứng 134 khung tham chiếu.

Không hiểu nhầm 134 khung là 134 trang HTML độc lập.

## 3. Lập bảng Gap Analysis

Tạo docs/FRONTEND-COVERAGE.md.

Liệt kê từng trạng thái khách hàng theo FIGMA-MAPPING.md, gồm:

- ID Figma desktop.
- ID Figma mobile.
- Tên màn hình.
- Ảnh tham chiếu.
- URL dự kiến.
- Component sử dụng.
- Chức năng cần có.
- Trạng thái hiện tại trong HGP-ver2.
- Phần còn thiếu.
- Thay đổi đã triển khai.
- Kết quả kiểm thử.
- Screenshot sau hoàn thiện.

Phân loại:

- Implemented.
- Partial.
- Missing.
- Verified.
- Deferred.

Không đánh dấu Verified nếu chưa kiểm tra thực tế.

Dùng bảng này để kiểm soát tiến độ và tránh bỏ sót màn hình.

## 4. Định hướng thiết kế

Giữ và phát triển những cải tiến chất lượng cao trong commit 4858d1c.

Phong cách:

- Modern Luxury.
- Editorial Minimalism.
- Warm Natural Interior.
- Tinh tế, tối giản, có bản sắc riêng.

Giữ hệ nhận diện Hoàng Gia Phát, logo, màu sắc và typography phù hợp.

Đối chiếu Design 2.1 nhưng được cải thiện bố cục nếu có lợi cho chất lượng thiết kế và trải nghiệm.

Không sao chép máy móc toàn bộ giao diện tham chiếu.

Không sử dụng template khác để thay thế.

Không lạm dụng gradient, card, shadow, border radius hoặc animation.

Ưu tiên hình ảnh nội thất, tỷ lệ bố cục, khoảng trắng, typography và sự nhất quán.

## 5. Header và điều hướng

Hoàn thiện hai trạng thái header:

- Header trang chủ phù hợp với hình ảnh hero.
- Header trang con nền sáng, rõ ràng và đồng bộ.

Giữ bản sửa menu Thêm trong commit hiện tại.

Đảm bảo các tương tác chuột, touch, focus, Escape và keyboard không bị hồi quy.

Đối chiếu menu.jpg của Design 2.1.

Bổ sung điều hướng đến đầy đủ các trang mới.

Đảm bảo:

- Active navigation chính xác.
- Không có liên kết giả.
- Có breadcrumb trên trang chi tiết phù hợp.
- Browser Back và Forward hoạt động.
- Có thể mở trực tiếp URL trang con.
- Refresh trang con không làm mất nội dung cần hiển thị.
- Không tràn ngang.
- Mobile drawer hoạt động ổn định.
- Các vùng chạm tối thiểu 44 × 44px khi phù hợp.

## 6. Hoàn thiện danh mục 12 mẫu nội thất

Tận dụng dữ liệu và ảnh có trong ZIP tham chiếu.

Danh sách:

1. Tủ trang trí liền vách.
2. Bếp đảo vân gỗ dọc.
3. Phòng ngủ gỗ óc chó.
4. Phòng khách gỗ sồi.
5. Tủ bếp gỗ sồi sáng màu.
6. Tủ áo kịch trần.
7. Phòng khách nâu ấm.
8. Tủ bếp liền phòng ăn.
9. Bàn trà và kệ tivi thấp.
10. Vách tivi kết hợp kệ mở.
11. Tủ bếp cạnh vườn.
12. Sofa tay gỗ bo cong.

Hoàn thiện trang danh mục:

- Grid hình ảnh.
- Lọc theo danh mục.
- Lọc vật liệu theo dữ liệu thực tế có sẵn.
- Hiển thị số lượng kết quả.
- Xóa bộ lọc.
- Empty state.
- Lưu và bỏ lưu.
- Tìm kiếm tiếng Việt có dấu và không dấu.
- Giữ trạng thái lọc khi quay lại nếu phù hợp.

Không cần đưa toàn bộ 12 mẫu lên trang chủ. Trang chủ có thể giới thiệu các mẫu chọn lọc và CTA xem toàn bộ.

## 7. Trang chi tiết mẫu nội thất

Hoàn thiện giao diện cho đủ 12 mẫu.

Sử dụng template frontend dùng chung thay vì sao chép code thủ công.

Tham chiếu item0.jpg đến item11.jpg và các ảnh mobile tương ứng.

Yêu cầu:

- Breadcrumb.
- Hình ảnh lớn.
- Tên mẫu.
- Danh mục và vật liệu.
- Mô tả.
- Thông tin phù hợp từ dữ liệu nguồn.
- Nút lưu mẫu.
- Nút tư vấn theo mẫu.
- Mẫu nội thất liên quan.
- Điều hướng quay lại danh mục.
- Trình xem ảnh phóng lớn.
- Đóng bằng Escape, nút đóng và thao tác phù hợp trên mobile.

Tham chiếu photo0.jpg đến photo11.jpg.

Không thêm giá bán, kích thước hoặc thông số chưa được xác nhận.

## 8. Hệ thống trang dịch vụ

Tạo trang danh sách dịch vụ và đủ 5 trang chi tiết:

- Thiết kế nội thất.
- Sản xuất nội thất.
- Thi công và lắp đặt.
- Nội thất trọn gói.
- Nội thất theo yêu cầu.

Tham chiếu services.jpg và s0.jpg đến s4.jpg.

Mỗi trang cần có bố cục chuyên nghiệp, hình ảnh, nội dung thực tế từ nguồn, CTA tư vấn và điều hướng liên quan.

Không tạo nội dung dịch vụ giả.

## 9. Dự án và thư viện ảnh

Hoàn thiện:

- Trang danh sách dự án.
- Nhà ở · Phòng khách và bếp.
- Căn hộ · Bếp và phòng ngủ.
- Trang chi tiết từng dự án.
- Album ảnh theo dự án.
- Lightbox.
- Điều hướng ảnh trước và sau.
- Bộ đếm ảnh.
- Swipe trên mobile.
- Liên kết từ ảnh dự án đến mẫu nội thất liên quan nếu dữ liệu hỗ trợ.
- CTA tư vấn theo dự án.

Đối chiếu projects.jpg, project0.jpg, project1.jpg, projZoom.jpg, projNext.jpg, projA3.jpg, projB.jpg, projB2.jpg và projB3.jpg.

Không trình bày ảnh minh họa như công trình thực tế đã bàn giao.

## 10. Các trang thông tin

Hoàn thiện các trang riêng:

- Giới thiệu Hoàng Gia Phát.
- Chọn vật liệu.
- Quy trình làm việc.
- Câu hỏi thường gặp.
- Chính sách bảo hành.
- Chính sách bảo mật.
- Điều khoản sử dụng.
- Kiến thức nội thất.
- Chi tiết bài Đo bếp trước khi đặt tủ.
- Chi tiết bài Chọn tủ cho phòng ngủ.
- Liên hệ hoặc yêu cầu tư vấn.

Sử dụng dữ liệu và nội dung trong bộ bàn giao làm tham chiếu.

Đánh dấu nội dung chính sách hoặc thông tin doanh nghiệp chưa được duyệt trong tài liệu nội bộ.

Không tự phát minh chứng nhận, thành tích, khách hàng, năm kinh nghiệm hoặc cam kết bảo hành.

## 11. Tìm kiếm và mẫu đã lưu

Tạo trang tìm kiếm độc lập theo search.jpg và result.jpg.

Hoàn thiện trạng thái:

- Chưa nhập từ khóa.
- Đang nhập.
- Có kết quả.
- Không có kết quả.
- Xóa tìm kiếm.
- Gợi ý từ khóa phù hợp.

Tạo trang mẫu đã lưu theo saved.jpg.

Sử dụng localStorage cho ID mẫu nội thất đã lưu.

Không lưu thông tin cá nhân khách hàng vào localStorage.

Duy trì khả năng tương thích với dữ liệu bookmark hiện có nếu an toàn.

## 12. Luồng chọn nhu cầu nhiều bước

Đây là hạng mục ưu tiên cao.

Đối chiếu scope.jpg, plan.jpg, review.jpg và download.jpg.

Bước 1: Nhu cầu của bạn.

- Chọn loại công trình.
- Chọn phạm vi thực hiện.
- Chọn nhu cầu phù hợp theo dữ liệu nguồn.

Bước 2: Chọn hạng mục.

Hỗ trợ đầy đủ 7 nhóm:

- Phòng ngủ.
- Phòng bếp.
- Phòng khách.
- Phòng tắm.
- Vách ngăn.
- Văn phòng.
- Phòng trà.

Cho phép chọn nhiều hạng mục, thêm ghi chú và quay lại sửa.

Bước 3: Bản tóm tắt nhu cầu.

- Hiển thị đầy đủ lựa chọn.
- Chỉnh sửa từng nhóm.
- Xem trước bản tóm tắt.
- Tải bản tóm tắt thực sự bằng chức năng frontend phù hợp.
- Có CTA chuyển sang dự toán hoặc tư vấn.

Bảo toàn lựa chọn khi quay lại, sửa và chuyển bước.

Tách loại công trình khỏi hạng mục nội thất.

Tuyệt đối không tự đổi Văn phòng thành Nhà ở.

Không cần server session. Có thể sử dụng trạng thái JavaScript hoặc sessionStorage cho các lựa chọn nội thất không nhạy cảm.

Không lưu dữ liệu cá nhân.

## 13. Dự toán nội thất

Đối chiếu estimate.jpg và cost.jpg.

Hoàn thiện giao diện form dự toán theo từng nhóm nội thất.

- Loại công trình.
- Hạng mục.
- Phạm vi.
- Vật liệu.
- Đơn vị đo.
- Kích thước hoặc diện tích phù hợp.
- Ghi chú.
- Validation.
- Bản tóm tắt thông số.
- Chỉnh sửa lựa chọn.
- Chuyển sang tư vấn.

Giữ nguyên các lựa chọn từ luồng nhu cầu.

Không sử dụng đơn giá thử nghiệm trong database.

Không tự tạo bảng giá.

Không áp giá của tủ bếp cho các hạng mục khác.

Khi chưa có đơn giá được duyệt, hiển thị trạng thái cần báo giá trực tiếp.

Ưu tiên hoàn thiện giao diện, không xây dựng nghiệp vụ tính giá backend.

## 14. Form tư vấn và xác nhận

Đối chiếu contact.jpg, confirm.jpg và sent.jpg.

Hoàn thiện:

- Giao diện nhập thông tin.
- Tóm tắt nhu cầu bên cạnh form.
- Dữ liệu chuyển từ mẫu nội thất, dự án và dự toán.
- Validation.
- Bước kiểm tra thông tin.
- Chỉnh sửa trước khi xác nhận.
- Đồng ý xử lý thông tin.
- Trạng thái kết thúc phù hợp cho frontend demo.

Chỉ được thông báo đã chuẩn bị yêu cầu trên thiết bị hoặc đang ở chế độ minh họa.

Không hiển thị thông báo doanh nghiệp đã nhận yêu cầu.

Không tạo phiếu thật, không gửi email, không gọi API, không lưu thông tin cá nhân vào trình duyệt hoặc log.

## 15. Footer

Đối chiếu footer.jpg, expanded.jpg và các ảnh mobile.

Tham chiếu tỷ lệ header/footer gọn trong Design 2.1.

Tài liệu ghi nhận kích thước:

- Desktop trang chủ: header 84px, footer gọn 168px.
- Mobile trang chủ: header 70px, footer gọn 140px.
- Trang con: khoảng 85/170px desktop và 71/142px mobile.

Không ép chiều cao cố định nếu gây tràn chữ, mất nội dung hoặc giảm accessibility.

Hoàn thiện trạng thái footer gọn và mở rộng nếu phù hợp.

Kiểm tra đủ nhóm liên hệ:

- Hotline.
- Email.
- Zalo.
- Website.
- Facebook.
- Maps.

Chỉ sử dụng thông tin và URL đã được xác thực. Nếu chưa có URL chính xác, không tạo liên kết giả.

Đảm bảo footer đẹp, gọn và không mất nội dung khi phóng chữ.

## 16. Trang 404 và trạng thái lỗi

Hoàn thiện giao diện 404 đồng bộ thương hiệu theo 404.jpg.

Có hành động trở về trang chủ, tìm kiếm hoặc khám phá nội thất.

Bổ sung các trạng thái rỗng, lỗi dữ liệu, ảnh không tải được, form không hợp lệ và trường hợp người dùng mở URL không tồn tại.

Không để người dùng rơi vào trang trắng.

## 17. Quản lý tài nguyên và cấu trúc frontend

Tham khảo 13 ảnh WebP và các biến thể small trong ZIP.

Kiểm tra trùng lặp với assets hiện tại trước khi thêm.

Không sao chép toàn bộ thư mục Laravel vào HGP-ver2.

Có thể tái sử dụng HTML đã render, cấu trúc CSS, logic frontend và dữ liệu tham chiếu sau khi rà soát.

Không dùng Blade hoặc cú pháp PHP trong trang HTML tĩnh.

Duy trì nguồn dữ liệu tập trung cho mẫu nội thất, dịch vụ, dự án, bài viết và danh mục.

Điều chỉnh scripts/render_content.py và scripts/stamp_assets.py nếu cần.

Không hardcode dữ liệu trùng lặp trên nhiều trang.

Ưu tiên static HTML, CSS và JavaScript, không yêu cầu Node server trong production.

Nếu dùng script tạo trang, các file HTML đầu ra phải chạy độc lập sau khi build.

Không tạo hai hệ thống frontend song song.

Cân nhắc tự lưu font Lora và Inter phù hợp giấy phép trong ZIP để giảm phụ thuộc Google Fonts.

## 18. Hiệu năng và SEO frontend

Bộ QA của ZIP ghi nhận Lighthouse mobile Performance 77, SEO 69 và LCP 4,6 giây ở lần đo cuối. Đây là các điểm cần cải thiện, không phải chuẩn chấp nhận mặc định.

Thực hiện:

- Responsive images.
- WebP.
- srcset và sizes khi phù hợp.
- Intrinsic image dimensions.
- Lazy loading.
- Tối ưu ảnh hero.
- Font loading.
- Giảm CSS và JavaScript không sử dụng.
- Tối ưu layout stability.
- Title và meta description riêng từng trang.
- Semantic HTML.
- Heading hierarchy.
- Breadcrumb.
- Internal linking.
- Alt text.
- URL thân thiện.

Mục tiêu Lighthouse mobile từ 90 trở lên ở các nhóm phù hợp, LCP không quá 2,5 giây và CLS không quá 0,1 trong điều kiện đo phù hợp.

Báo cáo số đo thực tế và môi trường kiểm thử.

Không bỏ noindex của môi trường thử chỉ để tăng điểm SEO.

Không tuyên bố đã đạt nếu chưa đo.

## 19. Kiểm thử đầy đủ 134 khung giao diện khách hàng

Dùng FIGMA-MAPPING.md làm danh sách đối chiếu.

Kiểm tra chuẩn tham chiếu:

- Desktop 1280 × 800.
- Mobile 390 × 844.

Kiểm tra thêm:

- 320px.
- 360px.
- 375px.
- 414px.
- 430px.
- 768px.
- 820px.
- 1024px.
- 1366px.
- 1440px.
- 1920px.

Kiểm tra zoom 125% và 150%.

Kiểm thử bằng chuột, keyboard và touch emulation.

Kiểm thử hồi quy menu Thêm, carousel, lưu mẫu, tìm kiếm, form, album và điều hướng.

Bổ sung ca hồi quy REG-VP:

- Chọn Văn phòng.
- Chọn nhiều hạng mục.
- Quay lại chỉnh sửa.
- Mở dự toán.
- Chuyển sang tư vấn.
- Kiểm tra loại công trình và hạng mục không bị đổi sai.
- Không tự áp giá của nhóm khác.

Kiểm tra console, lỗi 404 assets và broken links.

Chạy các bài kiểm thử frontend hiện có và bổ sung bài kiểm thử mới.

Không dùng test Laravel để thay thế kiểm thử frontend HGP-ver2.

## 20. Nghiệm thu thị giác

Quy trình bắt buộc:

Audit → Gap Analysis → Implement → Browser Test → Screenshot → Visual Review → Refine → Retest.

Chụp screenshot từng trạng thái cần đối chiếu.

So sánh với ảnh Design 2.1 và phiên bản HGP-ver2 trước chỉnh sửa.

Kiểm tra trực quan:

- Logo.
- Header.
- Typography.
- Khoảng trắng.
- Tỷ lệ ảnh.
- Bố cục.
- Độ tương phản.
- CTA.
- Dropdown.
- Form.
- Footer.
- Responsive.

Không chỉ chạy test tự động rồi kết luận giao diện đẹp.

Nếu có khác biệt với thiết kế tham chiếu, ghi rõ lý do và lợi ích.

Không bắt buộc pixel-perfect nếu phương án mới có chất lượng thiết kế hoặc usability tốt hơn.

## 21. Những phần chưa được phép triển khai

- PHP.
- Laravel.
- MariaDB hoặc MySQL.
- Database migration.
- Backend API.
- Đăng nhập.
- Phân quyền.
- Admin dashboard.
- CMS.
- Quy trình duyệt nội dung phía máy chủ.
- Gửi email hoặc SMS.
- Tạo phiếu khách hàng thật.
- Chuyển DNS.
- Cấu hình hosting production.

Không truy cập, sửa hoặc kết nối website cũ.

Chỉ sử dụng ZIP fullstack làm tài liệu tham chiếu về thiết kế, dữ liệu mẫu và hành vi giao diện.

## 22. Báo cáo và bàn giao

Cập nhật:

- README.md.
- docs/FRONTEND-COVERAGE.md.
- docs/FRONTEND-QUALITY-REPORT.md.
- Danh sách tài nguyên tham chiếu và nội dung cần xác minh.

Báo cáo:

1. Commit bắt đầu.
2. Các màn hình và trạng thái đã có.
3. Các màn hình và trạng thái còn thiếu trước khi làm.
4. Các màn hình và trạng thái đã hoàn thiện.
5. File chỉnh sửa và file mới.
6. Screenshot desktop và mobile.
7. Kết quả kiểm thử.
8. Kết quả Lighthouse.
9. Những điểm cải tiến so với Design 2.1.
10. Các giới hạn và phần chưa kiểm thử.
11. Danh sách dữ liệu cần doanh nghiệp xác nhận.

Không tự tuyên bố hoàn thành đủ 134 khung nếu chưa có bảng đối chiếu và bằng chứng.

Chủ động thực hiện toàn bộ phần frontend trong khả năng của môi trường. Nếu có giới hạn, hoàn thiện tối đa và ghi chính xác phần còn thiếu để tiếp tục.

Sau khi kiểm thử thành công, commit và push lên main nếu có quyền, không có xung đột và phù hợp phạm vi đã được cho phép.

Không force push.

Commit message đề xuất:

feat(frontend): complete design 2.1 customer journeys and premium UI coverage

Hãy bắt đầu ngay. Ưu tiên chất lượng giao diện, độ đầy đủ của luồng khách hàng và tương tác thực tế. Không chuyển sang backend khi chưa có yêu cầu của tôi.