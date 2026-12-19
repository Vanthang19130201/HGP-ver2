# Chuẩn bị web.noithathoanggiaphat.com

Bản này mặc định tắt web, gửi thư và lập chỉ mục. Chỉ thực hiện các bước trên hosting sau khi chủ website cho phép triển khai.

## Bố trí thư mục dự kiến

- Dùng thư mục web riêng cho subdomain. Chỉ đặt hai tệp trong `hosting/public/` vào đó, gồm cả `.htaccess`. Mẫu dành cho Apache 2.4 có rewrite và quyền dùng Options. Nếu dùng Nginx, cần chuyển mọi URL tới index.php và giữ nguyên REQUEST_URI.
- Đặt `hgp-app/` ngang cấp thư mục web và ngoài mọi document root, kể cả web cũ. Nếu đường dẫn thực tế khác, chỉnh đường dẫn nạp runtime trong index.php trước khi chạy. Không đưa cả repo, bản sao lưu hay thư mục .browser-check lên vùng công khai.
- Trong hgp-app giữ `site/`, `backend/`, `hosting/`, `docs/frontend-routes.json`. Không cần các script *-local.php, *.ps1. Tạo private/ và private/hgp-media/ chỉ cho tài khoản PHP đọc ghi. Tạo private/config.php từ hosting/config.example.php, quyền 0600. Dùng khóa ứng dụng riêng sinh từ 32 byte ngẫu nhiên dạng hex và lưu khóa an toàn để xác thực bản sao nội dung.
- PHP 8.2, PDO MySQL, GD WebP, DOM, mbstring, session, fileinfo. Dự kiến upload_max_filesize 32M và post_max_size 36M. Kiểm tra SSL, HTTPS=on, HTTP_HOST, open_basedir, quyền ghi và giới hạn máy chủ. Chuyển HTTP sang HTTPS tại máy chủ. Không bật cache HTML hoặc Admin.

## Database dùng chung

1. Sao lưu và xác minh toàn bộ database và file web cũ trước khi ghi. Bản sao local không thay thế bước này.
2. Điền thông tin database trong private/config.php. Tại hgp-app chạy `php hosting/install.php --dry-run`. Tài khoản cài cần nhìn thấy tên bảng hiện có. Dừng nếu trùng bất kỳ bảng đích nào.
3. Chỉ khi được duyệt, truyền mật khẩu chủ quản mới qua stdin riêng cho `php hosting/install.php --apply DB_NAME OWNER_LOGIN --backup-verified`. Không ghi mật khẩu trong tham số lệnh. Cài mới tạo 9 bảng new_, 60 nội dung gốc, 10 thiết lập và 1 chủ quản. Không nhập tài khoản, yêu cầu thử, media hay chỉnh sửa database local. Nếu DDL dừng giữa chừng, rà soát thủ công trước khi tiếp tục.
4. Đổi sang tài khoản ứng dụng chỉ có quyền cần thiết trên 9 bảng mới. Điền mail_from và mail_to đã xác nhận. Chạy `php hosting/check.php` để kiểm tra chỉ đọc. Xác minh cấu hình PHP web riêng vì có thể khác CLI.

## Vận hành sau khi được duyệt

- Đặt web_enabled=true khi sẵn sàng cho truy cập. Giữ allow_indexing=false đến khi chốt tên miền công khai, tránh trùng web cũ. noindex không chặn truy cập. Nếu cần xem riêng, giới hạn truy cập tại máy chủ.
- Kiểm tra đăng nhập, gửi tư vấn, ảnh đính kèm, nhận email và xử lý tại Admin với dữ liệu thử. Kiểm tra thêm trên iPhone và Android thật.
- Cron mẫu theo giờ máy chủ, thay đường dẫn PHP và APP bằng đường dẫn tuyệt đối.

```cron
*/5 * * * * /path/php /APP/backend/notifications.php
15 2 * * * /path/php /APP/hosting/backup.php
```

Bảo quản riêng app_key qua mọi lần cập nhật vì khóa này cũng dùng cho xác thực hai bước. Tạo mã khôi phục trong mục bảo mật tài khoản. Với ba ảnh đính kèm cần max_allowed_packet tối thiểu 16 MiB, nên thử khôi phục với 32 MiB trở lên. Chỉ chủ quản được cấu hình email nhận thông báo và lịch rà soát hồ sơ. Mục Cấu hình hiển thị số yêu cầu còn chờ gửi.

Tùy chọn search_console chỉ nhận mã xác minh. legacy_paths chỉ nhận cặp đường dẫn nội bộ đã đối chiếu. Bật metrics sau khi duyệt nội dung bảo mật để đếm lượt xem và thao tác gọi điện, Zalo, xem dự án. Thử chuyển hướng trên bản sao web trước khi áp dụng, không thay đổi website cũ.

Email dùng PHP mail, chỉ gửi số lượng và đường dẫn Admin. Kiểm tra hộp thư thật và cấu hình gửi của nhà cung cấp. Thư bị từ chối ở bước gửi được giữ trong hàng đợi. Sao lưu hằng ngày gồm 9 bảng và media tham chiếu, trong private/backups. Theo dõi dung lượng vì không tự xóa. Giữ bản sao riêng ngoài hosting. Chỉ thử khôi phục database.sql vào schema trống, kiểm tra manifest và media trước khi sử dụng.

Khi cần tạm dừng, đặt web_enabled=false và tạm ngưng cron của subdomain. Không ghi đè database chung hay thay đổi web cũ.
