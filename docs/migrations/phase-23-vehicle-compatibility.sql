-- Giai đoạn 23: dữ liệu hãng xe, dòng xe, đời xe và phụ tùng tương thích.
-- Chạy một lần trên database MotoParts hiện tại sau khi sao lưu.
-- Migration không thêm dữ liệu mẫu và không sửa/xóa dữ liệu sản phẩm hiện có.

CREATE TABLE IF NOT EXISTS `vehicle_brands` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vehicle_brands_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `vehicle_models` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `brand_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vehicle_models_brand_name` (`brand_id`, `name`),
  KEY `idx_vehicle_models_brand` (`brand_id`),
  CONSTRAINT `fk_vehicle_models_brand`
    FOREIGN KEY (`brand_id`) REFERENCES `vehicle_brands` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `vehicle_years` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `model_id` int(11) NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vehicle_years_model_year` (`model_id`, `year`),
  KEY `idx_vehicle_years_model` (`model_id`),
  CONSTRAINT `fk_vehicle_years_model`
    FOREIGN KEY (`model_id`) REFERENCES `vehicle_models` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `product_vehicle_compatibility` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `vehicle_year_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_vehicle_year` (`product_id`, `vehicle_year_id`),
  KEY `idx_product_vehicle_year_vehicle` (`vehicle_year_id`),
  CONSTRAINT `fk_product_vehicle_compatibility_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_product_vehicle_compatibility_year`
    FOREIGN KEY (`vehicle_year_id`) REFERENCES `vehicle_years` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
