# Design 2.1 — nguồn tài nguyên và nội dung cần duyệt

Nguồn chính: `Hoang-Gia-Phat-Gui-Dev-2026-12-16.zip`, được giải nén riêng vào `handover/design-2.1/`. Thư mục này nằm ngoài Git. Không cài đặt hoặc chạy source fullstack; không nhập dữ liệu database. Đã đọc tài liệu bàn giao, mapping, missing data, QA report, cấu hình nghiệp vụ và phần frontend để đối chiếu.

## Tài nguyên sử dụng

- 67 trạng thái khách hàng / 134 ảnh Desktop và Mobile. 27 trạng thái quản trị không thuộc phạm vi. ID và đường dẫn ảnh nguồn được giữ trong `design21-states.json` và bảng coverage.
- 13 WebP cùng các biến thể nhỏ, lưu tại `site/assets/images/design21/`. Ảnh gốc trong `reference/` không thay đổi.
- `hero-can-ho.webp` và `hero-can-ho-mobile.webp` được mã hóa lại từ `can-ho.webp`, không tạo cảnh mới. Biến thể mobile cắt giữa giống cách hiển thị `object-fit: cover`, tránh tải phần lớn ảnh nằm ngoài màn hình dọc. Script tái tạo: `scripts/optimize_hero.cjs`.
- 6 tệp WOFF2 Inter 400/600 và Lora 400, gồm Latin và tiếng Việt. Giấy phép OFL nằm cạnh font. Không còn gọi Google Fonts.
- Bootstrap 5 Reboot và tiện ích ẩn nội dung được trích từ bản CSS đã có vào `bootstrap-base.css`, giữ thông báo MIT. Không tải toàn bộ lưới và component Bootstrap không dùng.
- Nội dung mẫu, dịch vụ, album, bài viết, vật liệu và nhóm nội thất được tập trung trong `site/assets/data/design21.json`; các chính sách được chuẩn hóa trong builder theo hành vi frontend thật.

## Nội dung chờ doanh nghiệp xác nhận

| Nhóm | Cách xử lý trong bản trải nghiệm |
|---|---|
| Hotline, email, địa chỉ và tên pháp nhân đã có trong HGP-ver2 | Giữ nguyên, không tự thay đổi; cần doanh nghiệp xác nhận lại trước phát hành công khai. |
| Facebook, Zalo, website trong ZIP | Chưa coi là URL đã xác thực; không xuất bản liên kết mới. |
| Maps | Giữ liên kết tìm kiếm địa chỉ đã có, không tuyên bố là hồ sơ Google Business đã xác minh. |
| Giá và đơn giá thử nghiệm | Không đưa vào dataset frontend, không tính giá, không hiển thị số tiền. |
| Dự án và hình ảnh | Luôn ghi minh họa/tham khảo; không tuyên bố là công trình thực tế đã bàn giao. |
| Năng lực, khu vực phục vụ, mô tả dịch vụ | Sử dụng nội dung bàn giao để duyệt; không thêm thành tích, chứng nhận, số năm, khách hàng hay cam kết. |
| Bảo hành, bảo mật, điều khoản | Có nhãn dự thảo chờ duyệt; không tạo thời hạn hoặc nghĩa vụ bảo hành. Nội dung bảo mật được sửa để mô tả đúng việc không lưu/gửi thông tin cá nhân. |
| Nội dung xác nhận tư vấn | Chỉ báo đã chuẩn bị trên thiết bị. Không có phiếu, email, SMS hay thông báo doanh nghiệp đã nhận. |

Thông tin dùng để chụp bước xác nhận là dữ liệu kiểm thử tổng hợp, không phải yêu cầu thật. Không có thông tin khách hàng được ghi vào báo cáo hoặc log.
