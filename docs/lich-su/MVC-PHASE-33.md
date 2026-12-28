# Giai đoạn 33 — Tìm kiếm sản phẩm gần đúng

Ô tìm kiếm (`q` ở `products.php`) trước đây chỉ so khớp nguyên cụm, nên "bu gi", "buri", "bu ri" ra 0 kết quả
dù có sản phẩm "Bugi …". Giai đoạn này thêm tìm gần đúng, đơn giản: không từ điển đồng nghĩa, không câu gợi ý
"Có phải bạn muốn tìm…", không FULLTEXT, không thư viện mới. Không đổi schema/collation; DB thật chỉ được đọc
(SELECT) để thử.

## Trước khi sửa

Hàm lọc cũ (`StorefrontProduct::conditions()`) tìm cụm `q` đã trim trên tên và thương hiệu, escape `!`, `%`,
`_` bằng `ESCAPE '!'`:

```sql
(p.name LIKE ? ESCAPE '!' OR p.brand LIKE ? ESCAPE '!')      -- ? = '%<q đã escape>%'
```

Collation (`SHOW FULL COLUMNS`, MariaDB 10.4.32, kết nối `utf8mb4`):

| Cột | Kiểu | Collation |
|---|---|---|
| `products.name` | varchar(255) | utf8mb4_general_ci |
| `products.brand` | varchar(100) | utf8mb4_general_ci |
| `categories.name` | varchar(100) | utf8mb4_general_ci |

Thử bằng SELECT trên DB thật: `utf8mb4_general_ci` đã bỏ qua hoa/thường và dấu tiếng Việt (`nhot` khớp
"Nhớt", `ac quy` khớp "ắc quy", `BUGI` khớp "Bugi") nhưng **không coi đ/Đ là d**: `den` chỉ khớp "Denso", không
khớp "Bóng đèn"/"Đèn xe"; `đen` thì khớp. Vì vậy cả hai phía đều đổi đ → d: PHP đổi trong từ khóa, SQL dùng
`REPLACE(LOWER(cột), 'đ', 'd')` (không đổi collation).

## Cách tìm mới

Chuẩn hóa từ khóa ở PHP (Model): trim, chữ thường, gộp nhiều dấu cách, đ → d, tách từ. Giới hạn 100 ký tự giữ
nguyên (Controller).

**Bước 1** — sản phẩm khớp khi thỏa MỘT trong:

- (a) cụm gốc như cũ trên tên/thương hiệu (giữ nguyên hành vi cũ);
- (b) bỏ dấu cách: `REPLACE(cột, ' ', '')` chứa từ khóa đã bỏ dấu cách ("bu gi" → "bugi"), trên tên, thương hiệu,
  tên danh mục;
- (c) MỌI từ ≥ 2 ký tự đều xuất hiện trong tên HOẶC thương hiệu HOẶC tên danh mục ("ngk bugi").

**Bước 2** — chỉ chạy khi bước 1 ra 0: mỗi từ lấy 2 ký tự đầu làm tiền tố; sản phẩm khớp khi MỌI tiền tố là
phần đầu của một từ trong tên/thương hiệu/danh mục (`cột LIKE 'bu%' OR cột LIKE '% bu%'`). Các mẩu rất ngắn
(≤ 2 ký tự) đứng liền nhau được ghép trước khi lấy tiền tố ("bu ri" → "buri" → "bu"); nếu không ghép, "ri" phải
mở đầu một từ và "bu ri" sẽ không tìm ra "Bugi". Kết quả hiển thị y như tìm thường, không thêm dòng thông báo.

- Phần gần đúng (b, c, bước 2) chỉ dùng khi từ khóa (bỏ dấu cách) dài ≥ 2 ký tự. Từ khóa 1 ký tự giữ đúng hành
  vi cũ (a).
- Tất cả kết hợp AND với danh mục, giá, tồn kho, xe; sắp xếp và phân trang giữ nguyên. Mọi giá trị đi qua
  prepared statement, `%` `_` `!` được escape (`ESCAPE '!'`).
- Số truy vấn: bước 1 có kết quả → 2 truy vấn như cũ (đếm + trang). Bước 1 ra 0 → thêm 1 truy vấn đếm bước 2;
  truy vấn trang dùng điều kiện bước 2 (tổng 3). `count()` ghi nhớ bước đã dùng cho đúng bộ lọc đó để `page()`
  dùng cùng điều kiện.

Ví dụ điều kiện sinh ra cho `q = "bu gi"` (bước 1; `N(x)` = `REPLACE(LOWER(x), 'đ', 'd')`):

```sql
(  p.name LIKE '%bu gi%' ESCAPE '!' OR p.brand LIKE '%bu gi%' ESCAPE '!'                       -- (a)
OR (REPLACE(N(p.name),' ','') LIKE '%bugi%' OR REPLACE(N(p.brand),' ','') LIKE '%bugi%'
    OR REPLACE(N(c.name),' ','') LIKE '%bugi%')                                               -- (b)
OR ((N(p.name) LIKE '%bu%' OR N(p.brand) LIKE '%bu%' OR N(c.name) LIKE '%bu%')
    AND (N(p.name) LIKE '%gi%' OR N(p.brand) LIKE '%gi%' OR N(c.name) LIKE '%gi%')) )          -- (c)
```

Bước 2 cho `q = "buri"`:

```sql
((N(p.name) LIKE 'bu%' OR N(p.name) LIKE '% bu%' OR N(p.brand) LIKE 'bu%' OR N(p.brand) LIKE '% bu%'
  OR N(c.name) LIKE 'bu%' OR N(c.name) LIKE '% bu%'))
```

(Giá trị thật được bind bằng `?`; ở đây viết ra để dễ đọc.)

## Kết quả trên DB thật (chỉ đọc, 21 sản phẩm)

Chạy `StorefrontProduct::count()` + `page()` trên `phutung_xemay`; cột "Trước" là truy vấn cũ.

| Từ khóa | Trước (cụm nguyên văn) | Sau | Bước (1 → 2: bước 1 ra 0, đã chạy bước 2) | Sản phẩm (tối đa 4) |
|---|---|---|---|---|
| `bugi` | 3 | 3 | 1 | Bugi NGK Iridium CPR8EAIX-9, Bugi Denso U22FS-U, Bugi NGK |
| `BUGI` | 3 | 3 | 1 | Bugi NGK Iridium CPR8EAIX-9, Bugi Denso U22FS-U, Bugi NGK |
| `bu gi` | 0 | 3 | 1 | Bugi NGK Iridium CPR8EAIX-9, Bugi Denso U22FS-U, Bugi NGK |
| `bugi ngk` | 2 | 2 | 1 | Bugi NGK Iridium CPR8EAIX-9, Bugi NGK |
| `ngk bugi` | 0 | 2 | 1 | Bugi NGK Iridium CPR8EAIX-9, Bugi NGK |
| `nhot` | 4 | 4 | 1 | Nhớt Motul 3100 Gold, Nhớt Shell Advance AX7, Nhớt Motul Scooter Expert LE, Nhớt Castrol Power1 |
| `den` | 1 | 2 | 1 | Bóng đèn LED chân M5, Bugi Denso U22FS-U |
| `ac quy` | 3 | 3 | 1 | Ắc quy Yuasa YTZ5S, Ắc quy GS GTZ5S, Bình ắc quy GS |
| `buri` | 0 | 3 | 2 | Bugi NGK Iridium CPR8EAIX-9, Bugi Denso U22FS-U, Bugi NGK |
| `bu ri` | 0 | 1 | 1 | Bugi NGK Iridium CPR8EAIX-9 |
| `buzi` | 0 | 3 | 2 | Bugi NGK Iridium CPR8EAIX-9, Bugi Denso U22FS-U, Bugi NGK |
| `bugj` | 0 | 3 | 2 | Bugi NGK Iridium CPR8EAIX-9, Bugi Denso U22FS-U, Bugi NGK |
| `nhớ xe` | 0 | 4 | 1 | Nhớt Motul 3100 Gold, Nhớt Shell Advance AX7, Nhớt Motul Scooter Expert LE, Nhớt Castrol Power1 |
| `lop` | 3 | 3 | 1 | Lốp xe Michelin Pilot Street 2, Lốp xe IRC NR series, Lốp Michelin City Extra |
| `nhot motul` | 2 | 2 | 1 | Nhớt Motul 3100 Gold, Nhớt Motul Scooter Expert LE |
| `zzzz` | 0 | 0 | 1 → 2 |  |
| `q` | 3 | 3 | 1 | Ắc quy Yuasa YTZ5S, Ắc quy GS GTZ5S, Bình ắc quy GS |
| `%` | 0 | 0 | 1 |  |
| `_` | 0 | 0 | 1 |  |
| `'` | 0 | 0 | 1 |  |
| `<script>` | 0 | 0 | 1 → 2 |  |

Ba điểm khác với dự kiến trong yêu cầu, đều là hệ quả đúng của các quy tắc trên (không thêm luật riêng):

- **`bu ri`** ra 1 sản phẩm ở bước 1: quy tắc (c) thấy "bu" và "ri" đều là chuỗi con của "Bugi NGK **Iri**dium",
  nên bước 2 không chạy. Trong DB test (không có "Iridium") "bu ri" ra cả hai bugi ở bước 2.
- **`nhớ xe`** ra 4 sản phẩm Nhớt ở bước 1: "nhớ" là chuỗi con của "Nhớt", "xe" có trong danh mục "Nhớt xe".
- **`q`** (1 ký tự) ra 3 sản phẩm như trước (khớp "quy"): quy tắc (a) được giữ cho mọi từ khóa vì test cũ yêu cầu
  `%`, `_`, `!`, `\` tìm đúng nguyên văn. Từ khóa 1 ký tự không bao giờ vào phần gần đúng. Một ký tự không có trong
  tên/thương hiệu nào (ví dụ "j" trong DB test) ra 0.
- `den` ra thêm "Bugi Denso" (cụm cũ cũng đã khớp "Denso").

## File

| File | Thay đổi |
|---|---|
| `scr/backend/Models/StorefrontProduct.php` | Thêm `searchTerms()`, `searchCondition()`, `searchColumn()`, `like()`; `conditions()` dùng điều kiện tìm mới; `count()` chạy bước 2 khi bước 1 ra 0 và nhớ cho `page()`. Controller và View không đổi. |
| `tests/storefront-search.php` | Suite mới, DB test cô lập riêng (39 kiểm tra). |
| `tests/storefront-product-catalog.php` | Kiểm tra "Catalog partial name" đổi kỳ vọng (xem dưới). |
| `tests/fixtures/storefront-ui-protected.json` | Tạo lại; khác đúng `StorefrontProduct.php`. |
| `docs/lich-su/MVC-PHASE-33.md`, `docs/lich-su/README.md`, `docs/TESTING.md` | Báo cáo, mục lục, baseline. |

## Kiểm thử

Mỗi lệnh chạy một lần. PHP lint **172/172** (thêm file test), `node --check` 10/10, `git diff --check` đạt.

| Kiểm thử | 32.1 | 33 |
|---|---|---|
| storefront-search.php `--isolated` (mới) | — | **39/39** |
| architecture-finalization.php `--isolated` | 1748/1748 | 1748/1748 |
| final-handover.php `--isolated` | 438/438 | **440/440** |
| Các suite `--isolated` khác | không đổi | không đổi |
| **Tổng các suite `--isolated`** | 2655/2655 | **2696/2696** |
| `--navbar-browser`, `--favorites-browser`, `--browser` bộ chọn xe, `--chat-browser` | 390, 408, 94/70, 27 | 390, 408, 94/70, 27 |

**storefront-search (39), DB test cô lập** với tên sản phẩm giống DB thật (Bugi NGK, Bugi Denso, Nhớt Motul,
Bóng đèn, Ắc quy GS, Lốp Michelin, "Phụ kiện 100% chính hãng_x" của "O'Neil"), mỗi trường hợp kiểm tra cả trang
HTTP lẫn Model (bước nào, số truy vấn):

- Bước 1 (2 truy vấn, không chạy bước 2): `bugi`, `BUGI`, `bu gi`, `  Bu   Gi  `, `bugi ngk`, `ngk bugi`, `nhot`,
  `NHOT motul`, `den`, `đèn`, `ac quy`, `binh ac quy`, `lop xe`.
- Bước 2 (đúng 1 truy vấn thêm, không có "Có phải bạn muốn tìm"): `buri`, `bu ri`, `buzi`, `bugj`, `BUZI`,
  `nhoot`, `mishelin`.
- `nhớ xe` → Nhớt xe (bước 1, như giải thích ở trên).
- `zzzz`, `xyz qwv` → 0, khung "Chưa có sản phẩm nào!", không lỗi; `q` → khớp nguyên văn như cũ, không vào bước 2;
  `j` → 0.
- `%`, `_`, `100%`, `%_`, `'`, `o'neil`, `<script>`, `%' OR 1=1 --`, `\`, `!`: không lỗi SQL, không khớp tất cả, được
  hiện lại đã escape trong ô tìm.
- Kết hợp: tìm + xe (+ danh mục), bước 2 + xe, tìm + tồn kho / giá / danh mục (cả bước 2); 15 kết quả bước 2 giữ
  sắp xếp `price_asc` và phân trang (trang 2 có 3, link phân trang giữ `q` và `sort`).
- Logic tìm chỉ ở Model; view không truy cập DB; Controller không có `LIKE`.

**Kiểm tra cũ đổi kỳ vọng — "Catalog partial name"** (`storefront-product-catalog.php`, chạy trong
architecture-finalization và 2 chế độ trình duyệt): `q = "Catalog17 Part 0"` trước ra 9 (Part 01–09). Theo quy
tắc (c), từ "0" chỉ 1 ký tự nên bị bỏ, "catalog17" + "part" khớp cả 29 sản phẩm của fixture. Kiểm tra vẫn giữ ý
cũ: 9 sản phẩm khớp cụm nằm trong kết quả, `Catalog17 Part 01` vẫn ra đúng 1; thêm `Catalog17 Part 2` → 29. Số
kiểm tra không đổi. Các kiểm tra cũ khác về tìm kiếm (nguyên văn, hoa/thường, trim, `%` `_` `!` `\`, injection,
`<script>`, "NoSuchCatalog17", thương hiệu) đều giữ nguyên và đạt.

## Hạn chế

- Bước 2 rộng (2 ký tự đầu): "buzi" ra mọi sản phẩm có từ bắt đầu bằng "bu"; với kho hàng lớn có thể ra nhiều
  kết quả không liên quan.
- Quy tắc (c) dùng chuỗi con nên đôi khi khớp ngoài ý (ví dụ "bu ri" khớp "Iridium").
- `LIKE '%…%'` trên biểu thức `REPLACE(LOWER(…))` không dùng được index; với 21 sản phẩm không đáng kể, kho lớn
  hơn nên cân nhắc cột chuẩn hóa sẵn (cần migration).
- Chỉ đ/Đ được đổi tay; các dấu khác dựa vào `utf8mb4_general_ci`. Nếu sau này đổi collation thì cần xem lại.

## Checklist XAMPP

- Không cần migration; schema và dữ liệu không đổi.
- Thử ô tìm kiếm: "bu gi", "ngk bugi", "nhot", "den", "buzi" đều ra sản phẩm; "zzzz" ra "Chưa có sản phẩm nào!".
