"""Write delivery facts from the committed browser/Lighthouse evidence."""
from pathlib import Path
import json, shutil
root=Path(__file__).resolve().parents[1]
out=root/'tests/phase3'
def read(name):return json.loads((out/name).read_text(encoding='utf-8'))
suites={name:read(name+'-results.json') for name in ['functional','header','keyboard','edge']}
assert all(all(c['passed'] for c in r['checks']) for r in suites.values())
coverage=read('coverage-results.json')
assert len(coverage['results'])==134 and not coverage['errors']
home_runs=[(f'lighthouse-home-mobile-run{i}.json',read(f'lighthouse-home-mobile-run{i}.json')) for i in range(1,4)]
median_file,median_report=sorted(home_runs,key=lambda pair:pair[1]['categories']['performance']['score'])[1]
shutil.copyfile(out/median_file,out/'lighthouse-home-mobile-final.json')
run_rows='\n'.join(f"| {i} | {round(r['categories']['performance']['score']*100)} | {r['audits']['largest-contentful-paint']['numericValue']/1000:.3f}s | {r['audits']['total-blocking-time']['numericValue']:.0f}ms | [JSON](../tests/phase3/{file}) |" for i,(file,r) in enumerate(home_runs,1))
reports=[('Trang chủ','lighthouse-home-mobile-final.json'),('Danh mục','lighthouse-catalog-mobile.json'),('Chi tiết mẫu','lighthouse-product-mobile.json')]
metrics=[]
for title,file in reports:
 r=read(file);c=r['categories'];a=r['audits']
 metrics.append(f"| {title} | {round(c['performance']['score']*100)} | {round(c['accessibility']['score']*100)} | {round(c['best-practices']['score']*100)} | {round(c['seo']['score']*100)} | {a['largest-contentful-paint']['numericValue']/1000:.2f}s | {a['cumulative-layout-shift']['numericValue']:.3f} | [JSON](../tests/phase3/{file}) |")
lh=read(reports[0][1]);counts=' / '.join(name+': '+str(len(r['checks'])) for name,r in suites.items())
text='''# Frontend Quality Report — Design 2.1

## Phạm vi và đầu vào

Bắt đầu từ `4858d1c89030972d0453d8274de7978736be3416` trên main; local và origin/main được kiểm tra cùng commit trước khi làm và trước khi chuẩn bị commit. Có checkpoint `checkpoint/before-phase3`.

Đã đọc ZIP bàn giao, mapping, handover, missing-data, QA report, các cấu hình nghiệp vụ, dữ liệu seed và phần frontend; đã mở preview index bằng Chrome và đối chiếu ảnh xuất Desktop/Mobile. Source fullstack chỉ làm tài liệu tham khảo, không được cài đặt/chạy/đưa vào Git. Không sửa thư mục `reference/`.

Trước Phase 3, HGP-ver2 có trang chủ premium và một số modal minh họa với 3 mẫu. Chưa có hệ thống URL độc lập cho toàn bộ 12 mẫu, 5 dịch vụ, album dự án, trang thông tin và hành trình nhiều bước. [Coverage](FRONTEND-COVERAGE.md) ghi riêng baseline Partial/Missing cho từng trạng thái.

## Kết quả frontend

- 43 HTML tĩnh, dùng chung builder, layout và nguồn dữ liệu; tương ứng 67 trạng thái khách hàng / 134 khung desktop/mobile. 27 trạng thái quản trị nằm ngoài phạm vi.
- 12 trang mẫu và trình xem ảnh, danh mục với bộ lọc kép, số kết quả, clear/empty, tìm kiếm có/không dấu và bộ sưu tập đã lưu. Giữ ID bookmark cũ.
- Danh sách và 5 trang dịch vụ; 2 dự án minh họa, mỗi album 3 ảnh, previous/next, bộ đếm, keyboard, zoom/pan và swipe; liên kết mẫu liên quan theo ảnh.
- Các trang giới thiệu, vật liệu, quy trình, FAQ, chính sách, bài viết. Dự thảo chính sách được ghi rõ, không tạo cam kết chưa duyệt.
- Nhu cầu gồm loại công trình/phạm vi/dịch vụ, 7 khu vực, 5 nhóm đồ riêng lẻ, sửa lựa chọn, ghi chú và tải thật bản tóm tắt UTF-8. Loại Văn phòng được tách khỏi hạng mục và giữ xuyên suốt REG-VP.
- Dự toán nhập số đo và đơn vị theo hạng mục, diện tích công trình nếu có, vật liệu và mức hoàn thiện; có validation/edit/tóm tắt, không dùng giá thử nghiệm.
- Tư vấn có kiểm tra dữ liệu, bước xem lại, sửa và xác nhận. Kết thúc chỉ báo đã chuẩn bị trên thiết bị, chưa gửi. Ghi chú/họ tên/điện thoại/nội dung không được ghi vào storage, URL hoặc log. Mẫu đã lưu và lựa chọn nội thất được kiểm soát bằng allowlist.
- Menu Thêm giữ bản sửa pointer/focus; header trang con sáng, active navigation, drawer, breadcrumb, Back/Forward và URL trực tiếp. Footer gọn/mở rộng giữ nội dung doanh nghiệp và credit.
- 404 tĩnh có thương hiệu, empty states, ảnh lỗi có retry, storage bị chặn có fallback. Điều hướng nội bộ tới trang thiếu dùng trang 404 có thương hiệu.

## Thay đổi cấu trúc và tài nguyên

Nguồn nội dung: `site/assets/data/design21.json`. Layout dùng chung: `templates/home.html`. Builder: `scripts/build_frontend.py`; danh sách đầu ra: [frontend-routes.json](frontend-routes.json). Các lệnh render/stamp cũ gọi builder chung. HTML đầu ra chạy bằng static server, không cần Node trong production.

`main.js` chỉ giữ controller dùng chung; `pages.js` quản lý các trang/hành trình và viewer. Luồng modal cũ đã được bỏ, không có hai ứng dụng frontend song song. Fetch chỉ tải HTML tĩnh. Các liên kết tài nguyên có content hash. Builder ghi file nguyên tử và bỏ qua nội dung không đổi để tránh lưu lại trang rỗng khi trình duyệt hoặc Git đọc trong lúc build.

Font Inter/Lora tự lưu cùng OFL; dùng WebP/ảnh nhỏ từ bàn giao và biến thể hero tối ưu, ưu tiên tải hero, ảnh dưới fold lazy load. Bootstrap chỉ tải phần Reboot/utility cần dùng; CSS nguồn được gộp vào bundle. Logo và bảng màu vẫn giữ theo thương hiệu. [Danh sách nguồn và nội dung chờ xác minh](FRONTEND-DATA-REVIEW.md).

## Kiểm thử thực tế

Chrome headless qua CDP trên Windows; Node 24.22.1; Python static server tại localhost:8080. Suite chạy tuần tự vì dùng chung cổng debug. Input tư vấn trong QA là dữ liệu tổng hợp, không phải thông tin khách hàng.

- Audit 43 trang: một h1, ID duy nhất, alt, tài nguyên/liên kết local, JSON hợp lệ và noindex; JS syntax checks pass.
- 43 route ở 13 độ rộng 320, 360, 375, 390, 414, 430, 768, 820, 1024, 1280, 1366, 1440, 1920px: không tràn ngang, ảnh hiển thị tải được, một h1. Thêm 86 lượt route/viewport tương đương zoom 125%/150%.
- Chuột thật qua CDP, touch emulation và keyboard: menu nhấn vùng đệm nhiều lần, hàng liên kết, Arrow/Home/End/Escape, Tab/Shift-Tab, drawer, carousel, swipe, focus return và reduced motion.
- REG-VP: chọn Văn phòng, nhiều khu vực, sửa/quay lại, tải file, dự toán, tư vấn; loại công trình không đổi. Kiểm tra số đo theo đơn vị mà không áp đơn giá nhóm khác.
- Kiểm tra tìm kiếm có/không dấu, chuỗi giống HTML, suggestions/clear/empty, saved IDs mới/cũ, JSON storage lỗi và storage bị chặn.
- Tải được tệp thật; tư vấn có validation và consent; refresh không giữ dữ liệu liên hệ; không có network write trong luồng chuẩn bị; clipboard phản hồi theo kết quả trình duyệt thật.
- Lỗi ảnh được chủ động chặn rồi tải lại; URL nội bộ không tồn tại trả màn hình thương hiệu. Một HTTP 404 dự kiến được ghi trong edge-results, không phải lỗi bị bỏ qua.

Số nhóm assertion đã qua: **COUNTS**. [Functional](../tests/phase3/functional-results.json), [header](../tests/phase3/header-results.json), [keyboard](../tests/phase3/keyboard-results.json), [edge cases](../tests/phase3/edge-results.json). Không có lỗi JS/assets bất ngờ trong các suite.

## Screenshot và visual review

Đủ 134 screenshot viewport tại 1280 × 800 / 390 × 844, mỗi trạng thái có kiểm tra và liên kết trong coverage. [Kết quả từng khung](../tests/phase3/coverage-results.json). Có thêm ảnh full page của trang chủ, danh mục, dự án, tư vấn và dự toán ở desktop/mobile (`tests/phase3/full-*.jpg`).

Đã rà soát 24 contact sheet tham chiếu/triển khai ban đầu, gồm đủ 67 cặp trạng thái ở hai thiết bị, và mở ảnh toàn trang để kiểm tra bố cục. Sau review đã đưa form tư vấn lên trước tóm tắt ở mobile, bỏ tóm tắt lặp trong xác nhận, làm gọn trang chính sách, chuẩn hóa breadcrumb và chụp/kiểm tra lại. Các sheet `review/current-*-4.jpg`, `review/current-*-6.jpg` phản ánh vòng tinh chỉnh này.

Các khác biệt có chủ đích với Design 2.1:

| Khác biệt | Lý do |
|---|---|
| Hero editorial phủ ảnh, chữ trái, khoảng trắng theo HGP-ver2 premium | Giữ hướng đã được người dùng cho phép và tạo bản sắc nhất quán, thay vì quay về bố cục template. |
| Thêm dạng disclosure/accordion, không dùng menu modal thứ hai | Giữ bản sửa pointer/focus đã kiểm chứng; liên kết có mô tả và hỗ trợ keyboard. |
| Chi tiết/album dùng template và grid rộng hơn; ảnh được ưu tiên | Đọc nội dung dễ hơn và khám phá được ảnh/mẫu liên quan trên nhiều kích thước. |
| Tóm tắt bên cạnh form desktop, dưới form mobile | Giữ thông tin chọn sẵn mà không đẩy việc nhập tư vấn ra ngoài màn hình đầu. |
| Viewer native modal có điều khiển 44px, zoom/pan và swipe | Giữ focus, thao tác mobile rõ ràng và xem ảnh thật thay vì chỉ phóng CSS của card. |
| Giá và trạng thái “đã nhận yêu cầu” trong bản tham chiếu được thay bằng thông số/local prepared | Phù hợp frontend-only và tránh khẳng định giao dịch chưa xảy ra. |
| Footer mở rộng; không thêm URL Zalo/Facebook chưa duyệt | Gọn ở trạng thái đầu nhưng vẫn giữ nội dung thật và credit. |

Đây là đối chiếu thị giác và kiểm thử trạng thái, không phải chứng nhận pixel-perfect hoặc duyệt nội dung doanh nghiệp.

## Lighthouse mobile

Đo bằng Lighthouse **LH_VERSION**, **CHROME**, cấu hình mobile mặc định, simulated Slow 4G (RTT 150ms, throughput 1638.4Kbps), CPU slowdown 4×, local HTTP. Noindex được giữ nguyên. Tệp JSON ghi đầy đủ môi trường và thời điểm đo; điểm có thể dao động theo máy chạy.

Lần đầu trên homepage: Performance 75, LCP 5.20s, CLS khoảng 0.0004. Sau tối ưu:

| Trang | Performance | Accessibility | Best Practices | SEO | LCP | CLS | Bằng chứng |
|---|---:|---:|---:|---:|---:|---:|---|
METRICS

Trang chủ được đo ba lượt liên tiếp trên cùng phiên bản source vì có dao động thời gian chặn luồng chính. Bảng trên dùng lượt trung vị theo Performance (**MEDIAN_FILE**), không chọn lượt tốt nhất. Kết quả từng lượt:

| Lượt | Performance | LCP | Total Blocking Time | Bằng chứng |
|---|---:|---:|---:|---|
RUN_ROWS

Không bỏ noindex để tăng SEO. Điểm SEO bị giới hạn chủ yếu do bản thử không cho index. Chỉ số nào chưa đạt mục tiêu LCP ≤2.5s vẫn được báo nguyên số đo; không coi Performance ≥90 là chứng minh mọi chỉ số đều đạt. Không thay đổi cache/gzip hoặc cấu hình host để cải thiện điểm local.

## Giới hạn và phần chờ duyệt

- Ánh xạ **lần truy cập trực tiếp đầu tiên** tới URL bất kỳ không tồn tại sang `404.html` cần error-document phía host; chưa làm vì không được phép đổi hosting. Điều hướng nội bộ và trang 404 riêng đã kiểm tra.
- Zoom dùng viewport/device scale tương đương; chưa thao tác toolbar zoom. Chưa kiểm tra thiết bị vật lý, screen reader, Safari/iOS hay nhiều phiên bản trình duyệt.
- Lighthouse là đo local có throttling mô phỏng, không phải số đo production hoặc field data. LCP có thể còn cao hơn mục tiêu ở một số trang; cần theo dõi lại trên môi trường frontend thực tế được phép dùng.
- Doanh nghiệp cần xác nhận giá, chính sách, quyền sử dụng ảnh, khu vực/nội dung dịch vụ và thông tin liên hệ/mạng xã hội trước phát hành công khai.
- Không triển khai PHP, Laravel, database, API, CMS, admin, authentication, gửi email/SMS, kết nối website cũ, DNS hay production hosting. Backend chỉ bắt đầu khi người dùng cho phép sau duyệt giao diện.
'''
text=text.replace('COUNTS',counts).replace('LH_VERSION',lh['lighthouseVersion']).replace('CHROME',lh['environment']['hostUserAgent'].split('HeadlessChrome/')[1].split(' ')[0]+' Chrome headless').replace('METRICS','\n'.join(metrics)).replace('MEDIAN_FILE',median_file).replace('RUN_ROWS',run_rows)
(root/'docs/FRONTEND-QUALITY-REPORT.md').write_text(text,encoding='utf-8')
print('Quality report written from recorded browser checks and Lighthouse metrics.')
