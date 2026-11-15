-- Giai đoạn 26: bỏ đời xe. Tương thích sản phẩm tính theo DÒNG XE.
-- product_vehicle_compatibility: (product_id, vehicle_year_id) -> (product_id, vehicle_model_id).
-- Mỗi cặp (sản phẩm, dòng xe) có ít nhất 1 đời đang gán -> đúng 1 liên kết theo dòng (DISTINCT).
-- Sau đó xóa bảng liên kết theo đời và bảng vehicle_years.
--
-- Sao lưu database trước khi chạy. Chạy bằng MySQL client của XAMPP (cần DELIMITER):
--   D:\xampp\mysql\bin\mysql.exe -uroot phutung_xemay < docs\migrations\phase-26-remove-vehicle-years.sql
-- Tạm ngừng sửa sản phẩm/xe trong Admin khi đang chạy.
--
-- MariaDB tự commit trước mỗi lệnh DDL nên cả file không thể nằm trong một transaction. Thứ tự
-- được sắp để dừng ở bất kỳ bước nào trước RENAME TABLE thì dữ liệu cũ vẫn nguyên vẹn:
--   1. Chốt an toàn: dừng nếu đã chạy rồi, cấu trúc không đúng như mong đợi hoặc còn bảng tạm.
--   2. Tạo bảng mới tạm, chép dữ liệu trong transaction, đối chiếu số liệu; sai thì rollback,
--      xóa bảng tạm, dừng.
--   3. RENAME TABLE đổi hai bảng cùng lúc, rồi mới DROP bảng cũ và vehicle_years.
-- Chạy lại lần hai: dừng ở bước 1 với thông báo, không thay đổi gì.

DELIMITER $$

-- 1. Chốt an toàn.
BEGIN NOT ATOMIC
    IF NOT EXISTS (SELECT 1 FROM information_schema.TABLES
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehicle_years') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phase 26: vehicle_years khong ton tai (da migrate?). Dung, khong thay doi gi.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS
                   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'product_vehicle_compatibility'
                     AND COLUMN_NAME = 'vehicle_year_id') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phase 26: product_vehicle_compatibility khong co cot vehicle_year_id. Dung.';
    END IF;
    IF EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME IN ('product_vehicle_compatibility_v26', 'product_vehicle_compatibility_old_years')) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phase 26: con bang tam _v26/_old_years tu lan chay truoc. Kiem tra roi xoa tay. Dung.';
    END IF;
    -- Chỉ hai khóa ngoại đã biết được trỏ tới vehicle_years / bảng tương thích.
    IF (SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()
          AND REFERENCED_TABLE_NAME IN ('vehicle_years', 'product_vehicle_compatibility')
          AND NOT (TABLE_NAME = 'product_vehicle_compatibility' AND CONSTRAINT_NAME = 'fk_product_vehicle_compatibility_year')) > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phase 26: co khoa ngoai khac tro toi vehicle_years. Dung.';
    END IF;
END$$

DELIMITER ;

-- Số liệu TRƯỚC.
SELECT COUNT(*) INTO @before_links FROM product_vehicle_compatibility;
SELECT COUNT(*) INTO @before_pairs FROM (
    SELECT c.product_id, y.model_id
    FROM product_vehicle_compatibility c
    JOIN vehicle_years y ON y.id = c.vehicle_year_id
    GROUP BY c.product_id, y.model_id) t;
SELECT COUNT(DISTINCT product_id) INTO @before_products FROM product_vehicle_compatibility;
SELECT COUNT(*) INTO @before_years FROM vehicle_years;
SELECT @before_links AS truoc_lien_ket_theo_doi,
       @before_pairs AS truoc_cap_san_pham_dong,
       @before_products AS truoc_san_pham_co_xe,
       @before_years AS truoc_doi_xe;

-- 2. Bảng mới (tên tạm). Tên khóa ngoại mới vì tên ràng buộc là duy nhất trong database.
CREATE TABLE `product_vehicle_compatibility_v26` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `vehicle_model_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_vehicle_model` (`product_id`,`vehicle_model_id`),
  KEY `idx_product_vehicle_model_model` (`vehicle_model_id`),
  CONSTRAINT `fk_pvc_model_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pvc_model_vehicle_model` FOREIGN KEY (`vehicle_model_id`) REFERENCES `vehicle_models` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DELIMITER $$

BEGIN NOT ATOMIC
    DECLARE copied INT DEFAULT 0;
    DECLARE products_after INT DEFAULT 0;
    DECLARE lost_products INT DEFAULT 0;
    START TRANSACTION;
    -- InnoDB đặt khóa chia sẻ trên các dòng nguồn của INSERT ... SELECT.
    INSERT INTO product_vehicle_compatibility_v26 (product_id, vehicle_model_id, created_at)
    SELECT c.product_id, y.model_id, MIN(c.created_at)
    FROM product_vehicle_compatibility c
    JOIN vehicle_years y ON y.id = c.vehicle_year_id
    GROUP BY c.product_id, y.model_id
    ORDER BY c.product_id, y.model_id;
    SET copied = ROW_COUNT();
    SELECT COUNT(DISTINCT product_id) INTO products_after FROM product_vehicle_compatibility_v26;
    -- Sản phẩm trước đây có xe nhưng không còn liên kết nào theo dòng.
    SELECT COUNT(*) INTO lost_products FROM (
        SELECT DISTINCT c.product_id FROM product_vehicle_compatibility c
        WHERE NOT EXISTS (SELECT 1 FROM product_vehicle_compatibility_v26 n WHERE n.product_id = c.product_id)) t;
    IF copied <> @before_pairs OR products_after <> @before_products OR lost_products <> 0 THEN
        ROLLBACK;
        DROP TABLE product_vehicle_compatibility_v26;
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phase 26: doi chieu so lieu sai, da rollback va xoa bang tam. Du lieu cu nguyen ven.';
    END IF;
    COMMIT;
    SET @copied_links = copied;
END$$

DELIMITER ;

-- 3. Đổi bảng cùng lúc (không có lúc nào thiếu product_vehicle_compatibility), rồi xóa bảng cũ.
RENAME TABLE product_vehicle_compatibility TO product_vehicle_compatibility_old_years,
             product_vehicle_compatibility_v26 TO product_vehicle_compatibility;
DROP TABLE product_vehicle_compatibility_old_years;
DROP TABLE vehicle_years;

-- Số liệu SAU.
SELECT COUNT(*) INTO @after_links FROM product_vehicle_compatibility;
SELECT COUNT(DISTINCT product_id) INTO @after_products FROM product_vehicle_compatibility;
SELECT @before_links AS truoc_lien_ket_theo_doi,
       @after_links AS sau_lien_ket_theo_dong,
       @before_products AS truoc_san_pham_co_xe,
       @after_products AS sau_san_pham_co_xe,
       @before_years AS doi_xe_da_xoa,
       (SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehicle_years') AS con_bang_vehicle_years;
