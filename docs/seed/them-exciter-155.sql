-- Thêm dòng xe Exciter 155 VVA (2021–2026) của hãng Yamaha
-- và gán 7 sản phẩm dùng chung: 6 loại nhớt + sên DID 428HD.
-- Chạy trong phpMyAdmin, database phutung_xemay, SAU KHI SAO LƯU.
-- Chạy lặp lại không tạo bản ghi trùng.

SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO dong_xe (brand_id, name, is_hidden)
SELECT h.id, 'Exciter 155 VVA (2021–2026)', 0
FROM hang_xe h
WHERE h.name = 'Yamaha'
  AND NOT EXISTS (SELECT 1 FROM dong_xe d WHERE d.brand_id = h.id AND d.name = 'Exciter 155 VVA (2021–2026)');

INSERT INTO xe_tuong_thich (product_id, vehicle_model_id)
SELECT p.id, d.id
FROM san_pham p
JOIN dong_xe d ON d.name = 'Exciter 155 VVA (2021–2026)'
JOIN hang_xe h ON h.id = d.brand_id AND h.name = 'Yamaha'
WHERE p.id IN (2, 10, 110, 115, 118, 119, 122)
  AND NOT EXISTS (SELECT 1 FROM xe_tuong_thich x WHERE x.product_id = p.id AND x.vehicle_model_id = d.id);

COMMIT;

-- Kiểm tra:
SELECT d.name AS dong_xe, p.id, p.name AS san_pham
FROM xe_tuong_thich x
JOIN dong_xe d ON d.id = x.vehicle_model_id
JOIN san_pham p ON p.id = x.product_id
WHERE d.name = 'Exciter 155 VVA (2021–2026)'
ORDER BY p.name;
