# Giai đoạn 48 — Biểu đồ thống kê trên trang Tổng quan (quản trị)

Trang quản trị **Tổng quan** có thêm ba biểu đồ. Bộ lọc Từ ngày / Đến ngày / Nhóm theo và nút "Xem báo cáo" giữ
nguyên.

| Biểu đồ | Kiểu | Nội dung |
|---|---|---|
| Doanh thu theo kỳ | cột, chiếm hết chiều ngang | Trục X là kỳ (dd/mm/yyyy, mm/yyyy hoặc yyyy theo cách nhóm). Trục Y là doanh thu rút gọn ("1,2 tr ₫"). Tooltip ghi kỳ, doanh thu "350.000 ₫" và số đơn hoàn thành |
| 10 sản phẩm bán chạy nhất | thanh ngang | Theo số lượng đã bán. Tên dài được cắt gọn trên trục (tối đa 22 ký tự + "…"). Tooltip ghi đủ tên, số lượng và doanh thu |
| Đơn hàng theo trạng thái | tròn (doughnut) | Đếm **mọi** đơn đặt trong khoảng ngày (theo ngày đặt), theo trạng thái hiện tại. Nhãn: Chờ xác nhận, Đã xác nhận, Đang giao hàng, Đã hoàn thành, Đã hủy. Giữa vòng ghi tổng số đơn |

**Bố cục:** biểu đồ doanh thu chiếm cả hàng. Biểu đồ bán chạy và biểu đồ trạng thái đứng cạnh nhau trên màn hình rộng
(`col-lg-6`) và xếp chồng trên điện thoại.

**Bảng số liệu:** dưới mỗi biểu đồ có mục thu gọn "Xem bảng số liệu" chứa bảng số chính xác, dùng được với trình đọc
màn hình. Bảng doanh thu bỏ cột "Biểu đồ tương đối" (thanh `<progress>`) vì đã có biểu đồ. Bảng trạng thái có dòng
"Tổng".

**Khi không có dữ liệu** trong khoảng ngày, mỗi biểu đồ được thay bằng câu "Chưa có dữ liệu trong khoảng thời gian
này.".

## Thư viện

**Chart.js 4.5.1** (giấy phép MIT), bản `dist/chart.umd.min.js`, lưu cục bộ:

- `scr/assets/vendor/chartjs/chart.umd.min.js`: 208.522 byte, sha384
  `jb8JQMbMoBUzgWatfe6COACi2ljcDdZQ2OxczGA3bGNeWe+6DChMTBJemed7ZnvJ`;
- `scr/assets/vendor/chartjs/LICENSE`: lấy từ `LICENSE.md` của gói.

**Nguồn:** gói npm `chart.js@4.5.1`, phát hành 13/10/2025. Mã sha512 của gói đã đối chiếu với npm registry. Chọn 4.5.1
thay cho 4.6.2 vì bản 4.6.2 mới ra 9 ngày.

**Cách nạp:** không dùng CDN. Chỉ trang Tổng quan nạp, bằng `<script defer>` theo thứ tự `money.js` → Chart.js →
`admin-dashboard-charts.js`; mỗi file kèm `?v=<sha256>`. `.gitattributes` đã giữ nguyên byte cho mọi file trong
`scr/assets/vendor/`.

## Luồng MVC và dữ liệu

`scr/admin/index.php` (không đổi) → `Admin\DashboardController::index()`:

1. **Model** `Dashboard::statusCounts($from, $to)` (mới) đếm đơn theo trạng thái:
   - câu lệnh `SELECT status, COUNT(*) … WHERE created_at >= ? AND created_at <= ? GROUP BY status`, prepared statement;
   - trả đủ 5 trạng thái theo thứ tự nhãn, trạng thái không có đơn thì là 0.

   Doanh thu theo kỳ (`revenueReport`) và top 10 (`bestSelling`) dùng các truy vấn đã có.
2. **Controller** `DashboardController::chartData()` (hàm tĩnh) dựng sẵn dữ liệu ba biểu đồ, cùng con số với các bảng:
   - nhãn kỳ dùng `DateFormat::period`, giống bảng;
   - tiền làm tròn 2 chữ số;
   - màu trạng thái lấy từ class nhãn trạng thái đang dùng ở trang đơn hàng (`bg-warning` → `warning`, …), nên hai
     trang luôn cùng màu.

   Lỗi riêng của truy vấn trạng thái hiện thông báo riêng, không làm hỏng các phần khác.
3. **View** `admin/dashboard/index.php`:
   - in dữ liệu bằng `<script type="application/json" id="chart-data-revenue|chart-data-best-selling|chart-data-status">`
     với `json_encode(JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | …)`;
   - **không** có script nội tuyến chạy mã;
   - `<canvas role="img" aria-label="…">` kèm chữ thay thế.
4. **JS** `scr/assets/js/admin-dashboard-charts.js`:
   - đọc JSON bằng `JSON.parse(node.textContent)` rồi vẽ;
   - không nối chuỗi HTML;
   - tên sản phẩm chỉ đưa vào Chart.js dưới dạng văn bản (vẽ trên canvas).

## Màu và giao diện tối / sáng

- Màu lấy từ biến Bootstrap của trang: cột doanh thu `--bs-info`, thanh bán chạy `--bs-success`, trạng thái
  `--bs-warning/primary/info/success/danger` (đúng màu nhãn), chữ `--bs-body-color`, lưới `--bs-border-color`.
- **Lỗi đã gặp và sửa:** AdminLTE đặt `data-bs-theme` lên `<html>` trong sự kiện `DOMContentLoaded`, tức sau khi các
  script `defer` đã chạy. Bản đầu vẽ ngay nên đọc phải bảng màu sáng: chữ tối trên nền tối, gần như không thấy. Có hai
  hệ quả:
  - Biểu đồ nay được vẽ **sau** `DOMContentLoaded`, mọi màu nằm sẵn trong cấu hình, plugin tự tô màu của Chart.js
    bị tắt.
  - Khi giao diện đổi sáng/tối lúc trang đang mở, biểu đồ được vẽ lại với màu mới.
- **Độ tương phản** chữ trên nền thẻ: 11,8 : 1 ở giao diện tối, 15,4 : 1 ở giao diện sáng (WCAG AA cần 4,5 : 1).

## Định dạng tiền: mở rộng `money.js`

Theo quy tắc giai đoạn 35, mọi định dạng tiền ở JS chỉ nằm trong `scr/assets/js/money.js`. Test `money-format` chặn
file JS khác dùng `Intl.NumberFormat` hoặc ký tự `₫`. Vì vậy `money.js` có thêm hai hàm; `format()` không đổi và vẫn
trùng từng ký tự với `Money::format` của PHP.

- **`short(amount)`:** "1,2 tr ₫", "350 nghìn ₫", "2,5 tỷ ₫" (tối đa 1 chữ số thập phân, khoảng trắng không ngắt).
  Dưới 1.000 thì dùng `format()`. Khi làm tròn chạm ngưỡng thì chuyển lên đơn vị lớn hơn: 999.950 → "1 tr ₫",
  999.940 → "999,9 nghìn ₫".
- **`integer(n)`:** số đếm "1.000" (không phải tiền).

## Ảnh

Trang Tổng quan ở 1440 px, giao diện tối, dữ liệu kiểm thử:

*(ảnh minh họa `48-tong-quan-1440.png` đã xóa)*

Ở 390 px, hai biểu đồ dưới xếp chồng:

*(ảnh minh họa `48-tong-quan-390.png` đã xóa)*

## File tạo / sửa

| File | Thay đổi |
|---|---|
| `scr/assets/vendor/chartjs/chart.umd.min.js`, `LICENSE` | Mới: Chart.js 4.5.1 cục bộ |
| `scr/assets/js/admin-dashboard-charts.js` | Mới: vẽ 3 biểu đồ từ JSON |
| `scr/assets/js/money.js` | Thêm `short()` và `integer()`; `format()` không đổi |
| `scr/backend/Models/Dashboard.php` | `statusCounts()` |
| `scr/backend/Controllers/Admin/DashboardController.php` | Lấy số đơn theo trạng thái; `chartData()` |
| `scr/frontend/Views/admin/dashboard/index.php` | Biểu đồ, khối JSON, "Xem bảng số liệu", bố cục 2 cột, bỏ cột "Biểu đồ tương đối", script `defer` |
| `tests/admin-dashboard-charts.php`, `tests/admin-dashboard-charts-browser.mjs` | Mới: suite giai đoạn 48 |
| `tests/money-format.php` | Thêm test `short()` / `integer()` |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng 3 file sửa + 2 file JS (`money.js` đổi, `admin-dashboard-charts.js` mới) |

## Kiểm thử

**Dữ liệu thử:** DB tạm `motoparts_test_<ngẫu nhiên>`, không ghi DB thật, gồm:

- 12 sản phẩm, trong đó một tên chứa `<img src=x onerror=…><script>…</script>` và một tên có `"`, `&`, `'`;
- 72 đơn trải từ 01/2025 đến 11/2026 với đủ 5 trạng thái;
- hai đơn nằm đúng ngày đầu và ngày cuối khoảng lọc.

### `tests/admin-dashboard-charts.php --isolated`: 31 check (mới)

- **Thư viện:** Chart.js 4.5.1 đúng mã sha384, có file LICENSE MIT.
- **Quyền:** khách 302, khách hàng 403.
- **Doanh thu:** dữ liệu biểu đồ = truy vấn SQL trực tiếp (17 tháng) = bảng số liệu; tổng = dòng "Tổng doanh thu".
- **Top 10:** dữ liệu biểu đồ = SQL (tên, số lượng, doanh thu) = bảng.
- **Trạng thái:** biểu đồ = SQL đếm theo từng trạng thái (9, 9, 9, 36, 9); tổng 72, tính cả hai ngày biên; màu bằng màu
  nhãn trạng thái; khớp bảng và dòng "Tổng". `Model::statusCounts` trả đủ 5 trạng thái, giá trị 0 khi không có đơn.
- **An toàn:**
  - tên sản phẩm chứa thẻ HTML chỉ có trong trang dưới dạng đã mã hóa, giải mã ra đúng tên gốc;
  - 3 khối JSON không có `<`, `>`, `&`, `'` thô;
  - không có script nội tuyến chạy mã;
  - file JS không dùng `innerHTML`/`eval`;
  - 3 script được nạp `defer`, đúng thứ tự, không CDN;
  - Chart.js không có ở các trang quản trị khác.
- **Nhóm theo:** ngày (dd/mm/yyyy, 36 ngày), tháng (mm/yyyy), năm (2025, 2026).
- **Khoảng ngày trống:** 3 câu "Chưa có dữ liệu trong khoảng thời gian này.", không có canvas, không có khối dữ liệu.
  Khoảng ngày sai thì báo lỗi bộ lọc.

### `--browser` (Edge headless): PHP 32, trình duyệt 29

| Check | Kết quả |
|---|---|
| 1440 và 390: đủ 3 biểu đồ đã vẽ, nằm gọn trong khung, không tràn ngang | đạt |
| 1440: hai biểu đồ dưới cạnh nhau; 390: xếp chồng, cùng chiều rộng | đạt |
| Độ tương phản chữ trên biểu đồ ≥ 4,5 (tối 11,8; sáng 15,4); đổi giao diện sáng/tối thì biểu đồ được vẽ lại | đạt |
| Doanh thu: nhãn kỳ và tiền = bảng; trục ghi "5 tr ₫", "6 tr ₫"; tooltip "Kỳ: 01/2025 / Doanh thu: 3.801.000 ₫ / Đơn hoàn thành: 4" | đạt |
| Top 10: thanh ngang, tên và số lượng = bảng; tên dài cắt gọn trên trục, tooltip đủ tên; "Đã bán", "Doanh thu" = bảng | đạt |
| Tên chứa `<img onerror>` / `<script>` không chạy (không có biến `window.__p48xss`, không có thẻ `img[src=x]`) | đạt |
| Trạng thái: doughnut, chú giải tiếng Việt, số = bảng, tổng 72 vẽ ở giữa vòng; màu **thực sự vẽ** = màu nhãn | đạt |
| Màu thực sự vẽ của cột doanh thu (info) và thanh bán chạy (success) | đạt |
| Đổi Nhóm theo ngày / năm / tháng: nhãn trục đổi đúng dạng, khớp bảng | đạt |
| Khoảng ngày trống ở 1440 và 390: câu thông báo ×3, không có biểu đồ, không tràn ngang | đạt |
| Không có hộp thoại trình duyệt; không có lỗi, cảnh báo hay exception ở console | đạt |

### `tests/money-format.php`: 68 → 87

Thêm 19 check cho `short()` (giá trị 0, 999, 1.000, 350.000, 1.250.000, 1.200.000, 6.000.000, âm, tỷ, 999.999,
999.950, 999.940, chuỗi "3801000.00") và `integer()`. `format()` vẫn trùng từng ký tự với PHP.

### Toàn bộ suite

| | Trước (47) | Sau (48) |
|---|---|---|
| money-format | 68/68 | **87/87** |
| admin-dashboard-charts | — | **31/31**; `--browser` **32 / 29** |
| architecture-finalization | 1856/1856 | **1856/1856** |
| final-handover | 573/573 | **578/578** (+5: file mới của giai đoạn 48) |
| Tổng các suite | 3352/3352 | **3407/3407** |

PHP lint 192/192, `node --check` 28/28, `git diff --check` đạt. Các test sẵn có của trang Tổng quan (`admin-revenue`,
`admin-best-selling`, `dashboard-mvc` trong architecture) vẫn đạt.

## Checklist XAMPP

1. Quản trị → Tổng quan: thấy biểu đồ cột "Doanh thu theo kỳ"; bên dưới là "10 sản phẩm bán chạy nhất" và
   "Đơn hàng theo trạng thái" đứng cạnh nhau.
2. Rê chuột lên một cột: tooltip ghi kỳ, doanh thu, số đơn hoàn thành.
3. Đổi "Nhóm theo" sang Năm → "Xem báo cáo": trục X ghi năm.
4. Bấm "Xem bảng số liệu": các con số trùng với biểu đồ.
5. Chọn khoảng ngày không có đơn: hiện "Chưa có dữ liệu trong khoảng thời gian này.".
6. Thu nhỏ cửa sổ cỡ điện thoại: hai biểu đồ dưới xếp chồng, không có thanh cuộn ngang.
7. Tắt mạng rồi tải lại trang: biểu đồ vẫn hiện (thư viện chạy cục bộ).
