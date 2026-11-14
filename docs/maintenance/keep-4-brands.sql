-- Bảo trì dữ liệu: chỉ giữ 4 hãng xe Honda, Yamaha, Suzuki, SYM.
-- Xóa đúng 3 hãng Kawasaki, Kymco, Piaggio cùng dòng xe, đời xe và liên kết sản phẩm–xe đi kèm.
-- Không đổi cấu trúc bảng; không xóa sản phẩm, đơn hàng, giỏ hàng, yêu thích.
-- Sao lưu database trước khi chạy. Chạy một lần trên database đang dùng (ví dụ phutung_xemay).
-- Chốt an toàn: chỉ xóa khi đủ 4 hãng cần giữ; nếu thiếu, mọi lệnh DELETE xóa 0 dòng.
-- So khớp tên hãng theo collation utf8mb4_general_ci (không phân biệt hoa thường).
-- Chạy lại lần hai là an toàn: không còn gì để xóa, kết quả 0.

START TRANSACTION;

SET @keep_found := (
  SELECT COUNT(*) FROM vehicle_brands
  WHERE name IN ('Honda', 'Yamaha', 'Suzuki', 'SYM')
);
SET @ok := IF(@keep_found = 4, 1, 0);

SELECT @keep_found AS hang_giu_tim_thay, IF(@ok = 1, 'Đủ 4 hãng, tiến hành xóa', 'THIẾU hãng cần giữ, không xóa') AS trang_thai;

DELETE c
FROM product_vehicle_compatibility c
JOIN vehicle_years y ON y.id = c.vehicle_year_id
JOIN vehicle_models m ON m.id = y.model_id
JOIN vehicle_brands b ON b.id = m.brand_id
WHERE @ok = 1 AND b.name IN ('Kawasaki', 'Kymco', 'Piaggio');
SET @deleted_links := ROW_COUNT();

DELETE y
FROM vehicle_years y
JOIN vehicle_models m ON m.id = y.model_id
JOIN vehicle_brands b ON b.id = m.brand_id
WHERE @ok = 1 AND b.name IN ('Kawasaki', 'Kymco', 'Piaggio');
SET @deleted_years := ROW_COUNT();

DELETE m
FROM vehicle_models m
JOIN vehicle_brands b ON b.id = m.brand_id
WHERE @ok = 1 AND b.name IN ('Kawasaki', 'Kymco', 'Piaggio');
SET @deleted_models := ROW_COUNT();

DELETE FROM vehicle_brands
WHERE @ok = 1 AND name IN ('Kawasaki', 'Kymco', 'Piaggio');
SET @deleted_brands := ROW_COUNT();

COMMIT;

SELECT @deleted_links AS lien_ket_da_xoa,
       @deleted_years AS doi_xe_da_xoa,
       @deleted_models AS dong_xe_da_xoa,
       @deleted_brands AS hang_da_xoa;

SELECT b.name AS hang_con_lai,
       (SELECT COUNT(*) FROM vehicle_models m WHERE m.brand_id = b.id) AS so_dong_xe
FROM vehicle_brands b
ORDER BY b.name;
