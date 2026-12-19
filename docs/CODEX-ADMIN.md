# Nhiệm vụ riêng cho Codex trong VS Code

Làm trực tiếp trong workspace HGP-ver2, chỉ local. Người dùng đã cho phép xây dựng backend và admin cục bộ. Backend PHP và MariaDB do phiên khác phụ trách. Chỉ chỉnh backend/admin-polish.css và tests/admin_visual.cjs. Không sửa file khác, không chạy lại migration, không đổi cấu hình, không truy cập hosting, không push hay deploy. Không ghi đè thay đổi của người khác.

Khi có backend/admin.php và trang http://127.0.0.1:8182/admin/ hoạt động, đọc markup và backend/admin.css. File admin-polish.css được nạp ngay sau CSS nền. Nếu server chưa chạy thì dừng và báo chờ, không tạo server khác.

Hoàn thiện giao diện admin tiếng Việt cho đăng nhập, tổng quan, yêu cầu tư vấn và dự toán, biên tập nội dung và nhật ký. Dùng Inter/Lora local, nâu #342117, kem #FBF8F3, tương phản rõ, sidebar gọn, focus rõ, touch target >=44px. Kiểm tra bảng dài, trạng thái rỗng, lỗi, 360/768/1440px bằng Playwright có sẵn tại .browser-check/qa/node_modules/playwright. Chỉ đọc trang, không gửi form khách hàng hay sửa dữ liệu. Đăng nhập thử bằng tài khoản local trong .browser-check/.env.admin qua test đọc file lúc chạy, không in mật khẩu hoặc lưu cookie. Chỉ chụp ảnh không chứa thông tin riêng tư, lưu dưới .browser-check/admin-review/. Báo các lỗi logic để phiên backend sửa.
