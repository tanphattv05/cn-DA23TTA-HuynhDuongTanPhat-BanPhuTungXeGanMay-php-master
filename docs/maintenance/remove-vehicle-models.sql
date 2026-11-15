-- Bảo trì dữ liệu: xóa 3 dòng xe Suzuki Address, Suzuki Burgman, Yamaha FreeGo
-- cùng đời xe và liên kết sản phẩm–xe đi kèm. Khóa ngoại RESTRICT nên xóa theo thứ tự
-- liên kết → đời xe → dòng xe. Không xóa hãng, sản phẩm, đơn hàng; không đổi cấu trúc bảng.
-- Chỉ xóa theo đúng cặp (hãng, tên dòng); dòng cùng tên ở hãng khác không bị ảnh hưởng.
-- Sao lưu database trước khi chạy. Chạy lại lần hai là an toàn: kết quả 0.

START TRANSACTION;

SELECT b.name AS hang, m.name AS dong_xe_se_xoa
FROM vehicle_models m
JOIN vehicle_brands b ON b.id = m.brand_id
WHERE (b.name = 'Suzuki' AND m.name = 'Address')
   OR (b.name = 'Suzuki' AND m.name = 'Burgman')
   OR (b.name = 'Yamaha' AND m.name = 'FreeGo')
ORDER BY b.name, m.name;

DELETE c
FROM product_vehicle_compatibility c
JOIN vehicle_years y ON y.id = c.vehicle_year_id
JOIN vehicle_models m ON m.id = y.model_id
JOIN vehicle_brands b ON b.id = m.brand_id
WHERE (b.name = 'Suzuki' AND m.name = 'Address')
   OR (b.name = 'Suzuki' AND m.name = 'Burgman')
   OR (b.name = 'Yamaha' AND m.name = 'FreeGo');
SET @deleted_links := ROW_COUNT();

DELETE y
FROM vehicle_years y
JOIN vehicle_models m ON m.id = y.model_id
JOIN vehicle_brands b ON b.id = m.brand_id
WHERE (b.name = 'Suzuki' AND m.name = 'Address')
   OR (b.name = 'Suzuki' AND m.name = 'Burgman')
   OR (b.name = 'Yamaha' AND m.name = 'FreeGo');
SET @deleted_years := ROW_COUNT();

DELETE m
FROM vehicle_models m
JOIN vehicle_brands b ON b.id = m.brand_id
WHERE (b.name = 'Suzuki' AND m.name = 'Address')
   OR (b.name = 'Suzuki' AND m.name = 'Burgman')
   OR (b.name = 'Yamaha' AND m.name = 'FreeGo');
SET @deleted_models := ROW_COUNT();

COMMIT;

SELECT @deleted_links AS lien_ket_da_xoa,
       @deleted_years AS doi_xe_da_xoa,
       @deleted_models AS dong_xe_da_xoa;

SELECT b.name AS hang, GROUP_CONCAT(m.name ORDER BY m.name SEPARATOR ', ') AS dong_xe_con_lai
FROM vehicle_brands b
LEFT JOIN vehicle_models m ON m.brand_id = b.id
GROUP BY b.id
ORDER BY b.name;
