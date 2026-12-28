-- Hoàn tác: xóa dòng xe Exciter 155 VVA (2021–2026) và các liên kết xe tương thích của nó.
-- Chỉ chạy khi muốn bỏ dòng xe này. Không ảnh hưởng dòng Exciter 150 và sản phẩm.

SET NAMES utf8mb4;
START TRANSACTION;

DELETE x FROM xe_tuong_thich x
JOIN dong_xe d ON d.id = x.vehicle_model_id
WHERE d.name = 'Exciter 155 VVA (2021–2026)';

DELETE FROM dong_xe WHERE name = 'Exciter 155 VVA (2021–2026)';

COMMIT;
