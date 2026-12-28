-- MotoParts – dữ liệu mẫu (demo) cho database phutung_xemay
-- Dùng để chạy thử website giống các hình trong báo cáo đồ án.
-- Thông tin khách hàng đã được thay bằng dữ liệu giả (email @example.com, số điện thoại 0900000xxx).
-- Mọi tài khoản dùng mật khẩu 123456. Quản trị: admin@gmail.com; khách hàng: user@gmail.com.
-- Cách dùng: tạo database phutung_xemay (utf8mb4_general_ci) rỗng, rồi Import file này.
--
-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 28, 2026 lúc 04:21 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `phutung_xemay`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_don_hang`
--

CREATE TABLE `chi_tiet_don_hang` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `chi_tiet_don_hang`
--

INSERT INTO `chi_tiet_don_hang` (`id`, `order_id`, `product_id`, `quantity`, `price`) VALUES
(1, 1, 4, 2, 80000.00),
(2, 2, 1, 2, 450000.00),
(3, 3, 3, 1, 350000.00),
(4, 4, 4, 2, 80000.00),
(5, 6, 1, 1, 450000.00),
(8, 8, 3, 1, 350000.00),
(14, 14, 4, 1, 80000.00),
(15, 15, 1, 1, 450000.00),
(16, 16, 3, 1, 350000.00),
(17, 17, 3, 1, 350000.00),
(18, 20, 8, 1, 520000.00),
(19, 21, 10, 1, 145000.00),
(20, 21, 11, 1, 165000.00),
(21, 19, 12, 1, 390000.00),
(22, 18, 15, 1, 185000.00),
(23, 22, 13, 2, 420000.00),
(24, 23, 9, 1, 185000.00),
(25, 24, 2, 1, 150000.00),
(26, 25, 23, 1, 530000.00),
(27, 26, 4, 1, 80000.00),
(28, 27, 121, 1, 95000.00),
(117, 76, 115, 2, 105000.00),
(118, 76, 12, 1, 390000.00),
(119, 77, 111, 1, 120000.00),
(120, 77, 17, 1, 125000.00),
(121, 78, 7, 1, 390000.00),
(122, 79, 117, 2, 125000.00),
(123, 79, 113, 1, 45000.00),
(124, 80, 16, 1, 95000.00),
(125, 80, 19, 1, 430000.00),
(126, 81, 119, 1, 85000.00),
(127, 81, 13, 1, 420000.00),
(128, 82, 120, 1, 110000.00),
(129, 82, 122, 1, 280000.00),
(130, 82, 123, 1, 90000.00),
(131, 83, 116, 1, 130000.00),
(132, 83, 117, 1, 125000.00),
(133, 84, 120, 1, 110000.00),
(134, 84, 121, 1, 95000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `cuoc_tro_chuyen`
--

CREATE TABLE `cuoc_tro_chuyen` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `customer_last_read_id` int(11) NOT NULL DEFAULT 0,
  `admin_last_read_id` int(11) NOT NULL DEFAULT 0,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `cuoc_tro_chuyen`
--

INSERT INTO `cuoc_tro_chuyen` (`id`, `user_id`, `customer_last_read_id`, `admin_last_read_id`, `last_message_at`, `created_at`) VALUES
(1, 1, 7, 7, '2026-12-01 08:25:46', '2026-11-14 00:33:32'),
(2, 2, 0, 3, '2026-11-14 15:10:18', '2026-11-14 15:10:18'),
(13, 6, 52, 52, '2026-12-19 01:30:00', '2026-12-18 13:05:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danh_gia_san_pham`
--

CREATE TABLE `danh_gia_san_pham` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` varchar(1000) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Đang đổ dữ liệu cho bảng `danh_gia_san_pham`
--

INSERT INTO `danh_gia_san_pham` (`id`, `user_id`, `product_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(1, 1, 4, 5, 'bugi sài ngon lắm nha bà con', '2026-10-14 01:13:04', '2026-10-14 01:13:54'),
(7, 1, 8, 5, 'Sản phẩm đúng mô tả, đóng gói cẩn thận.', '2026-11-09 12:06:52', '2026-11-09 12:06:52'),
(8, 2, 11, 4, 'Sản phẩm dễ sử dụng, giao hàng đúng hẹn.', '2026-11-09 12:06:52', '2026-11-09 12:06:52'),
(9, 1, 12, 4, 'Thông tin sản phẩm rõ ràng, cần chọn đúng thông số xe.', '2026-11-09 12:06:52', '2026-11-09 12:06:52'),
(10, 6, 15, 5, 'Sản phẩm hoạt động ổn định.', '2026-11-09 12:06:52', '2026-11-09 12:06:52'),
(12, 1, 3, 3, '', '2026-11-25 03:37:27', '2026-11-25 03:37:27'),
(93, 1, 115, 5, 'Nhớt chính hãng, xe chạy êm và mát máy hơn hẳn.', '2026-10-08 02:15:00', '2026-10-08 02:15:00'),
(94, 2, 111, 5, 'Dùng cho Vision rất ổn, tăng tốc mượt.', '2026-10-25 07:40:00', '2026-10-25 07:40:00'),
(95, 2, 17, 4, 'Phanh ăn, không kêu. Giá hợp lý.', '2026-10-25 07:40:00', '2026-10-25 07:40:00'),
(96, 6, 7, 5, 'Lốp bám đường tốt, đi mưa yên tâm. Shop tư vấn đúng size.', '2026-11-11 03:05:00', '2026-11-11 03:05:00'),
(97, 1, 117, 4, 'Nhớt tốt, đóng gói cẩn thận.', '2026-11-23 09:30:00', '2026-12-28 03:16:27'),
(98, 1, 113, 5, 'Thay xong hết tiếng hú ở láp, rất đáng tiền.', '2026-11-23 09:30:00', '2026-11-23 09:30:00'),
(99, 2, 16, 4, 'Hàng đúng mô tả, lắp vừa Sirius.', '2026-12-06 01:50:00', '2026-12-06 01:50:00'),
(100, 2, 19, 3, 'Dùng ổn nhưng sên hơi kêu lúc đầu, chạy một tuần thì êm.', '2026-12-06 01:50:00', '2026-12-06 01:50:00'),
(101, 6, 119, 5, 'Nhớt chính hãng Yamaha, giá tốt hơn ngoài tiệm.', '2026-12-15 12:20:00', '2026-12-15 12:20:00'),
(102, 6, 13, 5, 'Bình khỏe, xe để lâu vẫn đề nổ ngay.', '2026-12-15 12:20:00', '2026-12-15 12:20:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `danh_muc`
--

CREATE TABLE `danh_muc` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `danh_muc`
--

INSERT INTO `danh_muc` (`id`, `name`, `description`, `is_hidden`, `created_at`) VALUES
(1, 'Lốp xe', 'Các loại lốp xe gắn máy', 0, '2026-09-11 09:01:08'),
(2, 'Nhớt xe', 'Các loại dầu nhớt dành cho xe máy', 0, '2026-09-11 09:01:08'),
(3, 'Bình ắc quy', 'Bình ắc quy cho xe gắn máy', 0, '2026-09-11 09:01:08'),
(4, 'Bugi', 'Các loại bugi xe máy', 0, '2026-09-11 09:01:08'),
(5, 'Hệ thống phanh', 'Má phanh và phụ tùng phanh', 0, '2026-09-11 09:01:08'),
(6, 'Đèn xe', 'Đèn pha và các loại đèn xe', 0, '2026-09-11 09:01:08'),
(9, 'Phụ tùng truyền động', 'Nhông, sên, dĩa và các chi tiết truyền động xe máy', 0, '2026-11-09 12:06:51'),
(10, 'Phụ kiện xe máy', 'Các phụ kiện tiện ích và trang trí dành cho xe máy', 0, '2026-11-09 12:06:51'),
(11, 'Lọc gió', 'Lọc gió động cơ dành cho nhiều dòng xe máy', 0, '2026-11-09 12:06:51'),
(12, 'Dây curoa', 'Dây curoa truyền động cho xe tay ga', 0, '2026-11-09 12:06:51');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dia_chi_giao_hang`
--

CREATE TABLE `dia_chi_giao_hang` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` varchar(500) NOT NULL,
  `is_default` tinyint(4) NOT NULL DEFAULT 0,
  `default_slot` tinyint(4) GENERATED ALWAYS AS (case when `is_default` = 1 then 1 else NULL end) STORED,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Đang đổ dữ liệu cho bảng `dia_chi_giao_hang`
--

INSERT INTO `dia_chi_giao_hang` (`id`, `user_id`, `fullname`, `phone`, `address`, `is_default`, `created_at`) VALUES
(1, 1, 'Phát', '0900000001', 'Phường 1, thành phố Trà Vinh, tỉnh Trà Vinh', 0, '2026-10-19 18:08:11'),
(2, 1, 'Phát', '0900000006', 'Phường 3, thành phố Trà Vinh, tỉnh Trà Vinh', 0, '2026-10-19 18:08:44'),
(3, 6, 'Khôi', '0900000006', 'Phường 2, thành phố Trà Vinh, tỉnh Trà Vinh', 1, '2026-11-09 12:06:52'),
(4, 1, 'Phát', '0900000001', 'Phường 4, thành phố Trà Vinh, tỉnh Trà Vinh', 1, '2026-11-09 12:06:52'),
(5, 2, 'Tấn', '0900000002', 'Phường 1, thành phố Trà Vinh, tỉnh Trà Vinh', 1, '2026-11-09 12:06:52'),
(6, 8, 'Oanh', '0900000006', 'Phường 5, thành phố Trà Vinh, tỉnh Trà Vinh', 1, '2026-11-24 09:59:31'),
(7, 8, 'Oanh Trần', '0900000006', 'Phường 2, thành phố Trà Vinh, tỉnh Trà Vinh', 0, '2026-11-24 10:00:06');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dong_xe`
--

CREATE TABLE `dong_xe` (
  `id` int(11) NOT NULL,
  `brand_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `dong_xe`
--

INSERT INTO `dong_xe` (`id`, `brand_id`, `name`, `is_hidden`, `created_at`) VALUES
(1, 1, 'SH Mode 125 (2013–2026)', 0, '2026-11-02 16:51:51'),
(2, 1, 'Wave Alpha 110 (2017–2026)', 0, '2026-11-03 16:29:30'),
(3, 1, 'Wave RSX FI 110 (2014–2026)', 0, '2026-11-03 16:30:58'),
(4, 1, 'Vision 110 (2014–2026)', 0, '2026-11-03 16:31:06'),
(5, 1, 'Air Blade 125 (2013–2026)', 0, '2026-11-03 16:31:14'),
(6, 1, 'Future 125 FI (2012–2026)', 0, '2026-11-03 16:31:22'),
(7, 1, 'Winner X (2019–2026)', 0, '2026-11-03 16:31:29'),
(8, 2, 'Exciter 150 (2015–2020)', 0, '2026-11-03 16:31:39'),
(9, 2, 'Sirius 110 (2010–2026)', 0, '2026-11-03 16:31:46'),
(10, 2, 'Janus 125 (2016–2026)', 0, '2026-11-03 16:31:59'),
(11, 2, 'Grande 125 (2017–2026)', 0, '2026-11-03 16:32:09'),
(12, 3, 'Raider R150 FI (2016–2026)', 0, '2026-11-03 16:32:19'),
(13, 3, 'Satria F150 FI (2016–2026)', 0, '2026-11-03 16:32:26'),
(18, 1, 'Winner 150 (2016–2018)', 0, '2026-11-09 12:06:51'),
(19, 1, 'Vario 150 (2018–2022)', 0, '2026-11-09 12:06:51'),
(20, 1, 'Lead 125 (2013–2026)', 0, '2026-11-09 12:06:51'),
(21, 1, 'SH 125i/150i (2012–2026)', 0, '2026-11-09 12:06:51'),
(29, 2, 'PG-1 (2023–2026)', 0, '2026-11-09 12:06:51'),
(31, 2, 'NVX 155 (2017–2026)', 0, '2026-11-09 12:06:51'),
(34, 2, 'Exciter 155 VVA (2021–2026)', 0, '2026-12-25 01:28:43');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `don_hang`
--

CREATE TABLE `don_hang` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `fullname` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `note` varchar(500) DEFAULT NULL,
  `total` decimal(12,2) NOT NULL,
  `status` enum('pending','confirmed','shipping','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `don_hang`
--

INSERT INTO `don_hang` (`id`, `user_id`, `fullname`, `phone`, `address`, `note`, `total`, `status`, `created_at`) VALUES
(1, NULL, 'Phát', '0900000001', 'Phường 3, thành phố Trà Vinh, tỉnh Trà Vinh', '', 160000.00, 'cancelled', '2026-09-16 00:38:29'),
(2, NULL, 'Phát', '0900000001', 'Phường 3, thành phố Trà Vinh, tỉnh Trà Vinh', '', 900000.00, 'completed', '2026-09-16 00:42:00'),
(3, 1, 'Phát', '0900000001', 'Phường 3, thành phố Trà Vinh, tỉnh Trà Vinh', '', 350000.00, 'completed', '2026-09-16 00:58:30'),
(4, 1, 'Phát', '0900000001', 'Phường 3, thành phố Trà Vinh, tỉnh Trà Vinh', '', 160000.00, 'cancelled', '2026-09-16 01:08:52'),
(6, 1, 'Phát', '0900000001', 'Phường 6, thành phố Trà Vinh, tỉnh Trà Vinh', 'Đóng gói cẩn thận', 450000.00, 'confirmed', '2026-09-21 00:28:17'),
(8, 3, 'Phường 9, thành phố Trà Vinh, tỉnh Trà Vinh', '0900000003', 'Phường 9, thành phố Trà Vinh, tỉnh Trà Vinh', '', 350000.00, 'pending', '2026-09-22 08:05:02'),
(14, 1, 'Phát', '0900000001', 'Phường 7, thành phố Trà Vinh, tỉnh Trà Vinh', '', 80000.00, 'completed', '2026-10-14 01:03:40'),
(15, NULL, 'chau', '0900000003', 'Phường 8, thành phố Trà Vinh, tỉnh Trà Vinh', '', 450000.00, 'pending', '2026-10-14 08:48:45'),
(16, 1, 'Phát', '0900000001', 'Phường 1, thành phố Trà Vinh, tỉnh Trà Vinh', '', 350000.00, 'pending', '2026-10-19 18:09:15'),
(17, 1, 'Phát', '0900000001', 'Phường 1, thành phố Trà Vinh, tỉnh Trà Vinh', '', 350000.00, 'confirmed', '2026-10-20 03:23:18'),
(18, 6, 'Khôi', '0900000006', 'Phường 2, thành phố Trà Vinh, tỉnh Trà Vinh', 'Giao giờ hành chính giúp em, gọi trước khi tới.', 185000.00, 'completed', '2026-11-03 07:15:00'),
(19, 1, 'Phát', '0900000001', 'Phường 4, thành phố Trà Vinh, tỉnh Trà Vinh', 'Kiểm tra giúp em ắc quy còn mới, ngày sản xuất gần nhất.', 390000.00, 'confirmed', '2026-11-02 01:20:00'),
(20, 1, 'Phát', '0900000001', 'Phường 4, thành phố Trà Vinh, tỉnh Trà Vinh', 'Lốp lắp cho bánh sau xe Exciter, shop xem giúp đúng size.', 520000.00, 'pending', '2026-11-05 02:00:00'),
(21, 2, 'Tấn', '0900000002', 'Phường 1, thành phố Trà Vinh, tỉnh Trà Vinh', 'Giao sau 17h, ban ngày em đi làm không có ở nhà.', 310000.00, 'shipping', '2026-11-04 03:30:00'),
(22, 1, 'Phát', '0900000001', 'Phường 1, thành phố Trà Vinh, tỉnh Trà Vinh', '', 840000.00, 'pending', '2026-11-21 15:05:18'),
(23, 1, 'Phát', '0900000001', 'Phường 1, thành phố Trà Vinh, tỉnh Trà Vinh', '', 185000.00, 'pending', '2026-11-22 11:20:02'),
(24, 8, 'Trần Hoàng Oanh', '0900000001', 'Phường 5, thành phố Trà Vinh, tỉnh Trà Vinh', '', 150000.00, 'pending', '2026-11-24 09:53:02'),
(25, 8, 'Trần Hoàng Oanh', '0900000001', 'Phường 5, thành phố Trà Vinh, tỉnh Trà Vinh', '', 530000.00, 'shipping', '2026-11-24 09:56:06'),
(26, 1, 'Phát', '0900000001', 'Phường 4, thành phố Trà Vinh, tỉnh Trà Vinh', '', 80000.00, 'cancelled', '2026-12-01 08:26:36'),
(27, 1, 'Phát', '0900000001', 'Phường 4, thành phố Trà Vinh, tỉnh Trà Vinh', '', 95000.00, 'confirmed', '2026-12-16 11:44:46'),
(76, 1, 'Phát', '0900000001', 'Phường 1, TP. Trà Vinh, tỉnh Trà Vinh', 'Gọi điện trước khi giao 15 phút.', 600000.00, 'completed', '2026-10-05 02:15:00'),
(77, 2, 'Tấn', '0900000002', 'Phường 1, TP. Trà Vinh, tỉnh Trà Vinh', 'Má phanh cho xe Vision, shop kiểm tra giúp đúng loại.', 245000.00, 'completed', '2026-10-22 07:40:00'),
(78, 6, 'Khôi', '0900000006', 'Phường 1, TP. Trà Vinh, tỉnh Trà Vinh', 'Giao buổi sáng, để hàng ở tiệm sửa xe đầu hẻm nếu em không nghe máy.', 390000.00, 'completed', '2026-11-08 03:05:00'),
(79, 1, 'Phát', '0900000001', 'Phường 1, TP. Trà Vinh, tỉnh Trà Vinh', 'Xe Air Blade, cần thay nhớt máy và nhớt hộp số.', 295000.00, 'completed', '2026-11-20 09:30:00'),
(80, 2, 'Tấn', '0900000002', 'Phường 1, TP. Trà Vinh, tỉnh Trà Vinh', 'Nhông sên dĩa cho xe Wave Alpha, shop đóng gói kỹ giúp em.', 525000.00, 'completed', '2026-12-03 01:50:00'),
(81, 6, 'Khôi', '0900000006', 'Phường 1, TP. Trà Vinh, tỉnh Trà Vinh', 'Có hóa đơn kèm theo giúp em.', 505000.00, 'completed', '2026-12-12 12:20:00'),
(82, 1, 'Phát', '0900000001', 'Phường 4, thành phố Trà Vinh, tỉnh Trà Vinh', '', 480000.00, 'pending', '2026-12-21 09:34:00'),
(83, 1, 'Phát', '0900000001', 'Phường 4, thành phố Trà Vinh, tỉnh Trà Vinh', '', 255000.00, 'pending', '2026-12-28 03:40:27'),
(84, 6, 'Khôi', '0900000006', 'Phường 2, thành phố Trà Vinh, tỉnh Trà Vinh', '', 205000.00, 'pending', '2026-12-28 05:14:28');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `hang_xe`
--

CREATE TABLE `hang_xe` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `hang_xe`
--

INSERT INTO `hang_xe` (`id`, `name`, `is_hidden`, `created_at`) VALUES
(1, 'Honda', 0, '2026-11-02 16:48:29'),
(2, 'Yamaha', 0, '2026-11-03 16:25:38'),
(3, 'Suzuki', 0, '2026-11-03 16:25:44');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nguoi_dung`
--

CREATE TABLE `nguoi_dung` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('customer','admin') DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `nguoi_dung`
--

INSERT INTO `nguoi_dung` (`id`, `fullname`, `email`, `password`, `phone`, `role`, `created_at`) VALUES
(1, 'Phát', 'phat@example.com', '$2y$10$7Vwx/ITtAxicMjJLgrZrS./pcYK0JV14kVvaehz/KfVMG1273vBUG', '0900000001', 'customer', '2026-09-16 00:54:49'),
(2, 'Tấn', 'tan@example.com', '$2y$10$7Vwx/ITtAxicMjJLgrZrS./pcYK0JV14kVvaehz/KfVMG1273vBUG', '0900000002', 'customer', '2026-09-16 06:55:47'),
(3, 'admin', 'admin@gmail.com', '$2y$10$7Vwx/ITtAxicMjJLgrZrS./pcYK0JV14kVvaehz/KfVMG1273vBUG', '0900000003', 'admin', '2026-09-16 18:11:53'),
(6, 'Khôi', 'khoi@example.com', '$2y$10$7Vwx/ITtAxicMjJLgrZrS./pcYK0JV14kVvaehz/KfVMG1273vBUG', '0900000006', 'customer', '2026-10-19 11:34:11'),
(7, 'Duy', 'duy@example.com', '$2y$10$7Vwx/ITtAxicMjJLgrZrS./pcYK0JV14kVvaehz/KfVMG1273vBUG', '0900000006', 'customer', '2026-11-23 07:55:18'),
(8, 'Trần Hoàng Oanh', 'oanh@example.com', '$2y$10$7Vwx/ITtAxicMjJLgrZrS./pcYK0JV14kVvaehz/KfVMG1273vBUG', NULL, 'customer', '2026-11-24 09:50:53'),
(9, 'Khoa', 'khoa@example.com', '$2y$10$7Vwx/ITtAxicMjJLgrZrS./pcYK0JV14kVvaehz/KfVMG1273vBUG', NULL, 'customer', '2026-11-24 10:23:52'),
(10, 'user', 'user@gmail.com', '$2y$10$7Vwx/ITtAxicMjJLgrZrS./pcYK0JV14kVvaehz/KfVMG1273vBUG', NULL, 'customer', '2026-12-20 19:07:44');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `san_pham`
--

CREATE TABLE `san_pham` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `san_pham`
--

INSERT INTO `san_pham` (`id`, `category_id`, `name`, `price`, `image`, `brand`, `stock`, `description`, `is_hidden`, `created_at`) VALUES
(1, 1, 'Lốp Michelin City Extra', 450000.00, 'michelin-city-extra.jpg', 'Michelin', 15, 'Lốp xe máy có độ bám đường tốt và độ bền cao.', 0, '2026-09-11 09:01:44'),
(2, 2, 'Nhớt Castrol Power1', 150000.00, 'castrol-power1.jpg', 'Castrol', 49, 'Dầu nhớt giúp bảo vệ động cơ xe máy.', 0, '2026-09-11 09:01:44'),
(3, 3, 'Bình ắc quy GS', 350000.00, 'acquy-gs.jpg', 'GS', 11, 'Bình ắc quy chất lượng cao dành cho xe máy.', 0, '2026-09-11 09:01:44'),
(4, 4, 'Bugi NGK', 80000.00, 'bugi-ngk.jpg', 'NGK', 95, 'Bugi giúp động cơ hoạt động ổn định.', 0, '2026-09-11 09:01:44'),
(7, 1, 'Lốp xe IRC NR series', 390000.00, 'dc71f6ba46030d3639f9802973a66ea8215a9e3756dbe68c.jpg', 'IRC', 21, 'Lốp xe máy IRC dành cho một số dòng xe phổ biến.', 0, '2026-11-09 12:06:51'),
(8, 1, 'Lốp xe Michelin Pilot Street 2', 520000.00, 'a14fbc946a730a59fdb08efef5448dab5af070105a2be488.jpg', 'Michelin', 18, 'Lốp xe máy có thiết kế gai bám đường, phù hợp nhu cầu di chuyển hằng ngày.', 0, '2026-11-09 12:06:51'),
(9, 2, 'Nhớt Motul Scooter Expert LE', 185000.00, 'c412a63cd2971d5e908d5b363842c2f8833442be99827153.jpg', 'Motul', 15, 'Dầu nhớt dành cho xe tay ga.', 0, '2026-11-09 12:06:51'),
(10, 2, 'Nhớt Shell Advance AX7', 145000.00, 'aaa60a612df4b081523d2d581254c84e892d31ec63e9da15.jpg', 'Shell', 35, 'Dầu nhớt hỗ trợ bôi trơn và bảo vệ động cơ.', 0, '2026-11-09 12:06:51'),
(11, 2, 'Nhớt Motul 3100 Gold', 165000.00, '37d299fdf927aff6bdeb005fc21fac70c1b4e00e7f592636.jpg', 'Motul', 40, 'Dầu nhớt động cơ xe máy dùng cho nhu cầu đi lại thường xuyên.', 0, '2026-11-09 12:06:51'),
(12, 3, 'Ắc quy GS GTZ5S', 390000.00, 'b1bc514a0cc4ab5cc1fb2a197e8f057860fb4330fefdc54b.jpg', 'GS', 19, 'Bình ắc quy dành cho một số dòng xe máy phổ biến.', 0, '2026-11-09 12:06:51'),
(13, 3, 'Ắc quy Yuasa YTZ5S', 420000.00, '88dd68c2de54851224ef539d64969368eb16a57d61591908.jpg', 'Yuasa', 9, 'Bình ắc quy xe máy, cần đối chiếu thông số trước khi lắp đặt.', 0, '2026-11-09 12:06:51'),
(14, 4, 'Bugi Denso U22FS-U', 75000.00, 'e9b854d39035ace9da78d2ef925bfa2ea40122d6eb0b9d0d.jpg', 'Denso', 30, 'Bugi xe máy Denso.', 0, '2026-11-09 12:06:51'),
(15, 4, 'Bugi NGK Iridium CPR8EAIX-9', 185000.00, 'ae0a7b605009f3da675629eec7b715375ccefbbfc2837c45.jpg', 'NGK', 25, 'Bugi điện cực iridium, cần kiểm tra mã tương thích với xe.', 0, '2026-11-09 12:06:51'),
(16, 5, 'Bố thắng sau FCC', 95000.00, '5482775c01b69c351de59312a965c307aae3569e6babac5d.jpg', 'FCC', 27, 'Bố thắng sau dành cho một số dòng xe máy.', 0, '2026-11-09 12:06:51'),
(17, 5, 'Má phanh trước Elig', 125000.00, 'aa0a7ff0f778f7590baf3b4b165b0c694367af21ff4516ed.jpg', 'Elig', 23, 'Má phanh thay thế, cần chọn đúng đời xe và hệ thống phanh.', 0, '2026-11-09 12:06:51'),
(18, 6, 'Bóng đèn LED chân M5', 110000.00, '68a4affe0897a802390e76911cceb9f42ff3d174e39fe4f5.jpg', 'Osram', 19, 'Bóng đèn LED xe máy, cần kiểm tra chân đèn và công suất.', 0, '2026-11-09 12:06:51'),
(19, 9, 'Nhông sên dĩa SSS', 430000.00, 'ce369f0b374fe8d0e7d2cc174c33df64229f75c6fa883a04.jpg', 'SSS', 9, 'Bộ truyền động xe máy SSS.', 0, '2026-11-09 12:06:51'),
(20, 9, 'Bộ nhông sên dĩa DID', 480000.00, '11d87600bee90352a6bab998084463237402a2f988a255a1.jpg', 'DID', 14, 'Bộ nhông sên dĩa, lựa chọn theo đúng dòng xe.', 0, '2026-11-09 12:06:51'),
(21, 10, 'Baga giữa xe máy', 160000.00, '4caddefa3cfc9894cf01d4ef6b5e538039f9d9b5d5c858f5.jpg', 'OEM', 11, 'Phụ kiện hỗ trợ chở đồ, kiểm tra kích thước và kiểu xe trước khi mua.', 0, '2026-11-09 12:06:51'),
(22, 11, 'Lọc gió Honda chính hãng', 95000.00, '06f9894221bf6d3dee054b5040c7bf965de7e40764ec3944.jpg', 'Honda', 32, 'Lọc gió thay thế, cần đối chiếu mã phụ tùng theo xe.', 0, '2026-11-09 12:06:51'),
(23, 12, 'Dây curoa Bando xe tay ga', 530000.00, 'b1b2bbd8f7bf8dce739806248c3cc0fca12cf850b5b40a82.jpg', 'Bando', 7, 'Dây curoa truyền động cho xe tay ga', 0, '2026-11-09 12:06:51'),
(24, 3, 'Ắc quy Đồng Nai 12V-3Ah', 280000.00, 'sp-001.jpg', 'Đồng Nai', 25, 'Ắc quy khô 12V 3Ah sản xuất trong nước, phù hợp xe số phổ thông.', 0, '2026-12-15 07:58:44'),
(25, 3, 'Ắc quy Đồng Nai 12V-5Ah', 350000.00, 'sp-002.jpg', 'Đồng Nai', 20, 'Ắc quy khô 12V 5Ah, đề máy ổn định cho xe tay ga cỡ nhỏ.', 0, '2026-12-15 07:58:44'),
(26, 3, 'Ắc quy Globe WTZ5S 12V-4Ah', 320000.00, 'sp-003.jpg', 'Globe', 18, 'Ắc quy khô miễn bảo dưỡng 12V 4Ah, không cần châm nước.', 0, '2026-12-15 07:58:44'),
(27, 3, 'Ắc quy GS GT7A 12V-7Ah', 520000.00, 'sp-004.jpg', 'GS', 12, 'Ắc quy 12V 7Ah dung lượng lớn cho xe côn tay.', 0, '2026-12-15 07:58:44'),
(28, 3, 'Ắc quy GS GTZ5S 12V-3.5Ah', 390000.00, 'sp-005.jpg', 'GS', 30, 'Ắc quy khô GS 12V 3.5Ah, kích thước nhỏ gọn, bền bỉ.', 0, '2026-12-15 07:58:44'),
(29, 3, 'Ắc quy GS GTZ6V 12V-5Ah', 480000.00, 'sp-006.jpg', 'GS', 22, 'Ắc quy khô GS 12V 5Ah cho xe tay ga và xe có hệ thống ngắt động cơ tạm thời.', 0, '2026-12-15 07:58:44'),
(30, 3, 'Ắc quy GS GTZ7V 12V-6Ah', 590000.00, 'sp-007.jpg', 'GS', 15, 'Ắc quy khô GS 12V 6Ah dòng khởi động cao.', 0, '2026-12-15 07:58:44'),
(31, 3, 'Ắc quy Yuasa YTX7L-BS 12V-6Ah', 650000.00, 'sp-008.jpg', 'Yuasa', 10, 'Ắc quy Yuasa 12V 6Ah, tuổi thọ cao, chịu nhiệt tốt.', 0, '2026-12-15 07:58:45'),
(32, 3, 'Ắc quy Yuasa YTZ5S 12V-3.5Ah', 420000.00, 'sp-009.jpg', 'Yuasa', 24, 'Ắc quy khô Yuasa 12V 3.5Ah, miễn bảo dưỡng.', 0, '2026-12-15 07:58:45'),
(33, 3, 'Ắc quy Yuasa YTZ7V 12V-6.3Ah', 690000.00, 'sp-010.jpg', 'Yuasa', 14, 'Ắc quy khô Yuasa 12V 6.3Ah cho xe tay ga cao cấp.', 0, '2026-12-15 07:58:45'),
(34, 10, 'Áo trùm xe máy chống nắng mưa', 120000.00, 'sp-011.jpg', 'OEM', 40, 'Áo trùm vải dù tráng bạc, chống nắng, chống mưa, dùng được cho hầu hết xe máy.', 0, '2026-12-15 07:58:45'),
(35, 10, 'Baga sau inox Honda Vision', 250000.00, 'sp-012.jpg', 'OEM', 15, 'Baga sau inox chắc chắn, lắp vừa khung Honda Vision.', 0, '2026-12-15 07:58:45'),
(36, 10, 'Bao tay Domino', 150000.00, 'sp-013.jpg', 'Domino', 35, 'Bao tay cao su chống trượt, dùng chung cho xe số và xe tay ga.', 0, '2026-12-15 07:58:45'),
(37, 9, 'Bi nồi Honda Vision (bộ 6 viên)', 95000.00, 'sp-014.jpg', 'Honda', 30, 'Bộ 6 bi nồi trước cho Honda Vision, giúp xe tăng tốc êm.', 0, '2026-12-15 07:58:45'),
(38, 9, 'Bộ 3 càng Honda Lead', 450000.00, 'sp-015.jpg', 'Honda', 10, 'Bộ 3 càng nồi sau Honda Lead, ăn khớp chuông nồi, giảm trượt.', 0, '2026-12-15 07:58:45'),
(39, 9, 'Bộ nồi Honda Wave Alpha', 380000.00, 'sp-016.jpg', 'Honda', 12, 'Bộ nồi ly hợp cho Honda Wave Alpha, sang số mượt.', 0, '2026-12-15 07:58:45'),
(40, 5, 'Bố thắng đùm sau Honda Wave Alpha', 85000.00, 'sp-017.jpg', 'Honda', 40, 'Bố thắng đùm sau, ma sát ổn định, ít mòn.', 0, '2026-12-15 07:58:45'),
(41, 6, 'Bóng đèn hậu Philips 12V 21/5W', 35000.00, 'sp-018.jpg', 'Philips', 60, 'Bóng đèn hậu và đèn phanh 2 tim 12V 21/5W.', 0, '2026-12-15 07:58:45'),
(42, 6, 'Bóng đèn pha Osram H4 12V 60/55W', 90000.00, 'sp-019.jpg', 'Osram', 45, 'Bóng đèn pha halogen H4 12V 60/55W, ánh sáng vàng.', 0, '2026-12-15 07:58:45'),
(43, 6, 'Bóng đèn pha Osram HS1 12V 35/35W', 75000.00, 'sp-020.jpg', 'Osram', 50, 'Bóng đèn pha halogen HS1 12V 35/35W cho xe số và xe tay ga.', 0, '2026-12-15 07:58:45'),
(44, 6, 'Bóng đèn pha Philips HS1 12V 35/35W', 80000.00, 'sp-021.jpg', 'Philips', 50, 'Bóng đèn pha halogen Philips HS1 12V 35/35W.', 0, '2026-12-15 07:58:45'),
(45, 6, 'Bóng đèn xi nhan Osram T10 (bộ 2 bóng)', 45000.00, 'sp-022.jpg', 'Osram', 70, 'Bộ 2 bóng xi nhan chân T10, lắp được cho nhiều dòng xe.', 0, '2026-12-15 07:58:45'),
(46, 4, 'Bugi Denso Iridium Power IU22', 210000.00, 'sp-023.jpg', 'Denso', 30, 'Bugi Iridium đầu đánh lửa 0.4mm, đốt cháy hiệu quả, bền.', 0, '2026-12-15 07:58:45'),
(47, 4, 'Bugi Denso U22FS-U cho xe số', 55000.00, 'sp-024.jpg', 'Denso', 80, 'Bugi tiêu chuẩn Denso U22FS-U cho xe số phổ thông.', 0, '2026-12-15 07:58:45'),
(48, 4, 'Bugi Denso U24ESR-N', 75000.00, 'sp-025.jpg', 'Denso', 40, 'Bugi Denso U24ESR-N cho xe côn tay.', 0, '2026-12-15 07:58:45'),
(49, 4, 'Bugi NGK C7HSA', 45000.00, 'sp-026.jpg', 'NGK', 100, 'Bugi NGK C7HSA thông dụng cho xe số.', 0, '2026-12-15 07:58:45'),
(50, 4, 'Bugi NGK CPR7EA-9', 60000.00, 'sp-027.jpg', 'NGK', 80, 'Bugi NGK CPR7EA-9 cho xe phun xăng điện tử.', 0, '2026-12-15 07:58:45'),
(51, 4, 'Bugi NGK CR8E', 70000.00, 'sp-028.jpg', 'NGK', 50, 'Bugi NGK CR8E cho xe côn tay.', 0, '2026-12-15 07:58:45'),
(52, 4, 'Bugi NGK G-Power CPR7EAGP-9', 120000.00, 'sp-029.jpg', 'NGK', 35, 'Bugi bạch kim NGK G-Power, khởi động dễ, tiết kiệm xăng.', 0, '2026-12-15 07:58:45'),
(53, 4, 'Bugi NGK Iridium CPR7EAIX-9', 230000.00, 'sp-030.jpg', 'NGK', 25, 'Bugi Iridium NGK CPR7EAIX-9, tia lửa mạnh, tuổi thọ cao.', 0, '2026-12-15 07:58:45'),
(54, 4, 'Bugi NGK Iridium CR8EIX', 240000.00, 'sp-031.jpg', 'NGK', 20, 'Bugi Iridium NGK CR8EIX cho xe côn tay.', 0, '2026-12-15 07:58:45'),
(55, 4, 'Bugi NGK MR9C-9N', 150000.00, 'sp-032.jpg', 'NGK', 20, 'Bugi NGK MR9C-9N cho động cơ dung tích 150cc.', 0, '2026-12-15 07:58:45'),
(56, 6, 'Chóa đèn pha Honda Wave Alpha', 160000.00, 'sp-033.jpg', 'Honda', 15, 'Chóa đèn pha thay thế cho Honda Wave Alpha.', 0, '2026-12-15 07:58:45'),
(57, 9, 'Chuông nồi Honda Air Blade', 320000.00, 'sp-034.jpg', 'Honda', 10, 'Chuông nồi sau Honda Air Blade, giảm rung khi khởi hành.', 0, '2026-12-15 07:58:45'),
(58, 6, 'Cụm đèn hậu Yamaha Exciter 150', 650000.00, 'sp-035.jpg', 'Yamaha', 8, 'Cụm đèn hậu LED nguyên bộ cho Yamaha Exciter 150.', 0, '2026-12-15 07:58:45'),
(59, 5, 'Dầu phanh Castrol DOT 4 500ml', 110000.00, 'sp-036.jpg', 'Castrol', 40, 'Dầu phanh DOT 4 chai 500ml cho phanh đĩa thủy lực.', 0, '2026-12-15 07:58:45'),
(60, 12, 'Dây curoa Bando Honda Lead 125', 260000.00, 'sp-037.jpg', 'Bando', 15, 'Dây curoa Bando cho Honda Lead 125, truyền lực êm.', 0, '2026-12-15 07:58:45'),
(61, 12, 'Dây curoa Bando Honda SH 125/150', 320000.00, 'sp-038.jpg', 'Bando', 12, 'Dây curoa Bando cho Honda SH 125 và 150.', 0, '2026-12-15 07:58:45'),
(62, 12, 'Dây curoa Bando Honda Vario 150', 300000.00, 'sp-039.jpg', 'Bando', 12, 'Dây curoa Bando cho Honda Vario 150.', 0, '2026-12-15 07:58:45'),
(63, 12, 'Dây curoa Bando Honda Vision', 220000.00, 'sp-040.jpg', 'Bando', 20, 'Dây curoa Bando cho Honda Vision.', 0, '2026-12-15 07:58:45'),
(64, 12, 'Dây curoa Bando Yamaha Grande', 250000.00, 'sp-041.jpg', 'Bando', 12, 'Dây curoa Bando cho Yamaha Grande.', 0, '2026-12-15 07:58:45'),
(65, 12, 'Dây curoa Bando Yamaha Janus', 230000.00, 'sp-042.jpg', 'Bando', 15, 'Dây curoa Bando cho Yamaha Janus.', 0, '2026-12-15 07:58:45'),
(66, 12, 'Dây curoa Gates Honda Vario 125', 280000.00, 'sp-043.jpg', 'Gates', 10, 'Dây curoa Gates cho Honda Vario 125.', 0, '2026-12-15 07:58:45'),
(67, 12, 'Dây curoa Honda Air Blade 125 chính hãng', 350000.00, 'sp-044.jpg', 'Honda', 10, 'Dây curoa chính hãng Honda cho Air Blade 125.', 0, '2026-12-15 07:58:45'),
(68, 12, 'Dây curoa Mitsuboshi Honda Air Blade', 270000.00, 'sp-045.jpg', 'Mitsuboshi', 12, 'Dây curoa Mitsuboshi cho Honda Air Blade.', 0, '2026-12-15 07:58:45'),
(69, 12, 'Dây curoa Yamaha NVX 155 chính hãng', 420000.00, 'sp-046.jpg', 'Yamaha', 8, 'Dây curoa chính hãng Yamaha cho NVX 155.', 0, '2026-12-15 07:58:45'),
(70, 5, 'Dây phanh sau Honda Vision', 65000.00, 'sp-047.jpg', 'Honda', 30, 'Dây phanh sau thay thế cho Honda Vision.', 0, '2026-12-15 07:58:45'),
(71, 6, 'Đèn pha LED Philips Ultinon HS1', 450000.00, 'sp-048.jpg', 'Philips', 15, 'Đèn pha LED Philips Ultinon chân HS1, ánh sáng trắng.', 0, '2026-12-15 07:58:45'),
(72, 6, 'Đèn pha LED Zhi.Pat H4', 380000.00, 'sp-049.jpg', 'Zhi.Pat', 15, 'Đèn pha LED Zhi.Pat chân H4, có quạt tản nhiệt.', 0, '2026-12-15 07:58:45'),
(73, 6, 'Đèn trợ sáng L4X', 290000.00, 'sp-050.jpg', 'OEM', 20, 'Đèn trợ sáng LED L4X gắn ngoài, chống nước.', 0, '2026-12-15 07:58:45'),
(74, 5, 'Đĩa phanh trước Honda Air Blade', 420000.00, 'sp-051.jpg', 'Honda', 8, 'Đĩa phanh trước thay thế cho Honda Air Blade.', 0, '2026-12-15 07:58:45'),
(75, 10, 'Giá đỡ điện thoại gắn xe máy', 130000.00, 'sp-052.jpg', 'OEM', 50, 'Giá đỡ điện thoại kẹp ghi đông, xoay 360 độ.', 0, '2026-12-15 07:58:45'),
(76, 10, 'Gương chiếu hậu Honda Vision chính hãng', 140000.00, 'sp-053.jpg', 'Honda', 25, 'Gương chiếu hậu chính hãng Honda cho Vision (1 cặp).', 0, '2026-12-15 07:58:45'),
(77, 10, 'Khóa đĩa chống trộm Kinbar', 270000.00, 'sp-054.jpg', 'Kinbar', 20, 'Khóa đĩa chống trộm Kinbar có còi báo động.', 0, '2026-12-15 07:58:45'),
(78, 11, 'Lọc gió Honda Air Blade 125', 120000.00, 'sp-055.jpg', 'Honda', 25, 'Lọc gió cho Honda Air Blade 125.', 0, '2026-12-15 07:58:45'),
(79, 11, 'Lọc gió Honda Lead 125', 120000.00, 'sp-056.jpg', 'Honda', 25, 'Lọc gió cho Honda Lead 125.', 0, '2026-12-15 07:58:45'),
(80, 11, 'Lọc gió Honda SH 125/150', 160000.00, 'sp-057.jpg', 'Honda', 20, 'Lọc gió cho Honda SH 125 và 150.', 0, '2026-12-15 07:58:45'),
(81, 11, 'Lọc gió Honda Vision chính hãng', 100000.00, 'sp-058.jpg', 'Honda', 30, 'Lọc gió chính hãng Honda cho Vision.', 0, '2026-12-15 07:58:45'),
(82, 11, 'Lọc gió Honda Wave Alpha', 75000.00, 'sp-059.jpg', 'Honda', 30, 'Lọc gió cho Honda Wave Alpha.', 0, '2026-12-15 07:58:45'),
(83, 11, 'Lọc gió Honda Winner X', 130000.00, 'sp-060.jpg', 'Honda', 20, 'Lọc gió cho Honda Winner và Winner X.', 0, '2026-12-15 07:58:45'),
(84, 11, 'Lọc gió Suzuki Raider/Satria', 140000.00, 'sp-061.jpg', 'Suzuki', 15, 'Lọc gió cho Suzuki Raider và Satria.', 0, '2026-12-15 07:58:45'),
(85, 11, 'Lọc gió Yamaha Exciter 150', 125000.00, 'sp-062.jpg', 'Yamaha', 20, 'Lọc gió cho Yamaha Exciter 150.', 0, '2026-12-15 07:58:45'),
(86, 11, 'Lọc gió Yamaha Janus/Grande', 110000.00, 'sp-063.jpg', 'Yamaha', 20, 'Lọc gió cho Yamaha Janus và Grande.', 0, '2026-12-15 07:58:45'),
(87, 11, 'Lọc gió Yamaha NVX 155', 150000.00, 'sp-064.jpg', 'Yamaha', 15, 'Lọc gió cho Yamaha NVX 155.', 0, '2026-12-15 07:58:45'),
(88, 1, 'Lốp Casumina 70/90-17', 230000.00, 'sp-065.jpg', 'Casumina', 30, 'Lốp Casumina 70/90-17 cho bánh trước xe số.', 0, '2026-12-15 07:58:45'),
(89, 1, 'Lốp Dunlop D115 80/90-17', 420000.00, 'sp-066.jpg', 'Dunlop', 20, 'Lốp Dunlop D115 80/90-17, bám đường tốt.', 0, '2026-12-15 07:58:45'),
(90, 1, 'Lốp IRC NR73 80/90-14', 380000.00, 'sp-067.jpg', 'IRC', 20, 'Lốp IRC NR73 80/90-14 không săm cho xe tay ga.', 0, '2026-12-15 07:58:45'),
(91, 1, 'Lốp IRC SCT-007 90/90-14', 420000.00, 'sp-068.jpg', 'IRC', 18, 'Lốp IRC SCT-007 90/90-14 không săm cho bánh sau xe tay ga.', 0, '2026-12-15 07:58:45'),
(92, 1, 'Lốp Maxxis Diamond 80/90-17', 360000.00, 'sp-069.jpg', 'Maxxis', 20, 'Lốp Maxxis Diamond 80/90-17, gai kim cương thoát nước tốt.', 0, '2026-12-15 07:58:45'),
(93, 1, 'Lốp Michelin City Grip 2 100/80-14', 780000.00, 'sp-070.jpg', 'Michelin', 12, 'Lốp Michelin City Grip 2 100/80-14, bám đường ướt tốt.', 0, '2026-12-15 07:58:45'),
(94, 1, 'Lốp Michelin City Grip 2 90/80-14', 690000.00, 'sp-071.jpg', 'Michelin', 15, 'Lốp Michelin City Grip 2 90/80-14 cho xe tay ga.', 0, '2026-12-15 07:58:45'),
(95, 1, 'Lốp Michelin City Grip Pro 70/90-17', 520000.00, 'sp-072.jpg', 'Michelin', 18, 'Lốp Michelin City Grip Pro 70/90-17 cho xe số.', 0, '2026-12-15 07:58:45'),
(96, 1, 'Lốp Michelin Pilot Street 2 80/90-17', 620000.00, 'sp-073.jpg', 'Michelin', 15, 'Lốp Michelin Pilot Street 2 80/90-17 cho xe côn tay.', 0, '2026-12-15 07:58:45'),
(97, 1, 'Lốp Pirelli Diablo Rosso Sport 100/80-17', 1250000.00, 'sp-074.jpg', 'Pirelli', 6, 'Lốp thể thao Pirelli Diablo Rosso Sport 100/80-17.', 0, '2026-12-15 07:58:45'),
(98, 5, 'Má phanh đĩa Elig Exciter 150', 95000.00, 'sp-075.jpg', 'Elig', 30, 'Má phanh đĩa Elig cho Yamaha Exciter 150.', 0, '2026-12-15 07:58:45'),
(99, 5, 'Má phanh đĩa Elig Raider/Satria', 95000.00, 'sp-076.jpg', 'Elig', 25, 'Má phanh đĩa Elig cho Suzuki Raider và Satria.', 0, '2026-12-15 07:58:45'),
(100, 5, 'Má phanh đĩa Elig Vision', 85000.00, 'sp-077.jpg', 'Elig', 30, 'Má phanh đĩa Elig cho Honda Vision.', 0, '2026-12-15 07:58:45'),
(101, 5, 'Má phanh đĩa Nissin Winner X', 180000.00, 'sp-078.jpg', 'Nissin', 15, 'Má phanh đĩa Nissin cho Honda Winner và Winner X.', 0, '2026-12-15 07:58:45'),
(102, 5, 'Má phanh đĩa trước Honda Air Blade chính hãng', 160000.00, 'sp-079.jpg', 'Honda', 20, 'Má phanh đĩa trước chính hãng Honda cho Air Blade.', 0, '2026-12-15 07:58:45'),
(103, 5, 'Má phanh trước Yamaha NVX chính hãng', 170000.00, 'sp-080.jpg', 'Yamaha', 15, 'Má phanh trước chính hãng Yamaha cho NVX.', 0, '2026-12-15 07:58:45'),
(104, 10, 'Mũ bảo hiểm Royal M139', 480000.00, 'sp-081.jpg', 'Royal', 15, 'Mũ bảo hiểm 3/4 Royal M139 có kính chắn gió.', 0, '2026-12-15 07:58:45'),
(105, 9, 'Nhông sên dĩa DID Exciter 150', 650000.00, 'sp-082.jpg', 'DID', 10, 'Bộ nhông sên dĩa DID cho Yamaha Exciter 150.', 0, '2026-12-15 07:58:45'),
(106, 9, 'Nhông sên dĩa DID Raider/Satria', 680000.00, 'sp-083.jpg', 'DID', 10, 'Bộ nhông sên dĩa DID cho Suzuki Raider và Satria.', 0, '2026-12-15 07:58:45'),
(107, 9, 'Nhông sên dĩa DID Wave Alpha', 450000.00, 'sp-084.jpg', 'DID', 12, 'Bộ nhông sên dĩa DID cho Honda Wave Alpha.', 0, '2026-12-15 07:58:45'),
(108, 9, 'Nhông sên dĩa Recto Sirius', 320000.00, 'sp-085.jpg', 'Recto', 15, 'Bộ nhông sên dĩa Recto cho Yamaha Sirius.', 0, '2026-12-15 07:58:45'),
(109, 9, 'Nhông sên dĩa SSS Winner', 520000.00, 'sp-086.jpg', 'SSS', 10, 'Bộ nhông sên dĩa SSS cho Honda Winner và Winner X.', 0, '2026-12-15 07:58:45'),
(110, 2, 'Nhớt Castrol Power1 4T 10W-40 1L', 135000.00, 'sp-087.jpg', 'Castrol', 60, 'Nhớt xe số Castrol Power1 4T 10W-40 chai 1 lít.', 0, '2026-12-15 07:58:45'),
(111, 2, 'Nhớt Castrol Power1 Scooter 10W-30 0.8L', 120000.00, 'sp-088.jpg', 'Castrol', 59, 'Nhớt xe tay ga Castrol Power1 Scooter 10W-30 chai 0.8 lít.', 0, '2026-12-15 07:58:45'),
(112, 2, 'Nhớt Honda chính hãng 10W-30 0.8L', 95000.00, 'sp-089.jpg', 'Honda', 80, 'Nhớt chính hãng Honda 10W-30 chai 0.8 lít.', 0, '2026-12-15 07:58:45'),
(113, 2, 'Nhớt hộp số Motul Scooter Gear Plus 120ml', 45000.00, 'sp-090.jpg', 'Motul', 79, 'Nhớt hộp số (nhớt láp) Motul cho xe tay ga, chai 120ml.', 0, '2026-12-15 07:58:45'),
(114, 2, 'Nhớt Liqui Moly Scooter 10W-40 1L', 210000.00, 'sp-091.jpg', 'Liqui Moly', 40, 'Nhớt tổng hợp Liqui Moly Scooter 10W-40 chai 1 lít.', 0, '2026-12-15 07:58:45'),
(115, 2, 'Nhớt Motul 3000 Plus 4T 10W-40 0.8L', 105000.00, 'sp-092.jpg', 'Motul', 58, 'Nhớt xe số Motul 3000 Plus 4T 10W-40 chai 0.8 lít.', 0, '2026-12-15 07:58:45'),
(116, 2, 'Nhớt Motul Scooter Expert LE 10W-30 0.8L', 130000.00, 'sp-093.jpg', 'Motul', 49, 'Nhớt xe tay ga Motul Scooter Expert LE 10W-30 chai 0.8 lít.', 0, '2026-12-15 07:58:45'),
(117, 2, 'Nhớt Shell Advance AX7 Scooter 10W-40 0.8L', 125000.00, 'sp-094.jpg', 'Shell', 47, 'Nhớt bán tổng hợp Shell Advance AX7 Scooter 10W-40 chai 0.8 lít.', 0, '2026-12-15 07:58:45'),
(118, 2, 'Nhớt Shell Advance Ultra 10W-40 1L', 230000.00, 'sp-095.jpg', 'Shell', 30, 'Nhớt tổng hợp toàn phần Shell Advance Ultra 10W-40 chai 1 lít.', 0, '2026-12-15 07:58:45'),
(119, 2, 'Nhớt Yamalube 4T 20W-40 0.8L', 85000.00, 'sp-096.jpg', 'Yamalube', 69, 'Nhớt Yamalube 4T 20W-40 chai 0.8 lít cho xe số.', 0, '2026-12-15 07:58:45'),
(120, 10, 'Ốp pô Honda Air Blade', 110000.00, 'sp-097.jpg', 'Honda', 18, 'Ốp pô chống nóng thay thế cho Honda Air Blade.', 0, '2026-12-15 07:58:45'),
(121, 10, 'Sạc USB gắn xe máy', 95000.00, 'sp-098.jpg', 'OEM', 38, 'Bộ sạc USB gắn ghi đông, có nắp chống nước.', 0, '2026-12-15 07:58:45'),
(122, 9, 'Sên DID 428HD', 280000.00, 'sp-099.jpg', 'DID', 19, 'Sên DID 428HD loại tải nặng, bền.', 0, '2026-12-15 07:58:45'),
(123, 10, 'Thảm lót chân cao su Honda Vision', 90000.00, 'sp-100.jpg', 'Honda', 29, 'Thảm lót chân cao su cho Honda Vision.', 0, '2026-12-15 07:58:45');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tin_nhan`
--

CREATE TABLE `tin_nhan` (
  `id` int(11) NOT NULL,
  `conversation_id` int(11) NOT NULL,
  `sender_role` enum('customer','admin') NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `body` varchar(1000) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `tin_nhan`
--

INSERT INTO `tin_nhan` (`id`, `conversation_id`, `sender_role`, `sender_id`, `body`, `created_at`) VALUES
(1, 1, 'customer', 1, 'Nhớt nào thay cho xe wave ngon vậy shop', '2026-11-14 00:33:32'),
(2, 1, 'admin', 3, 'nhớt shell thì đi xa ngon em, còn nhót castrol thì đi nó bốc đi gần ngon', '2026-11-14 00:34:47'),
(3, 2, 'customer', 2, 'Lốp Michelin City Extra có trơn k', '2026-11-14 15:10:18'),
(4, 1, 'customer', 1, 'có nhớt nào tốt hơn nữa k ạ', '2026-11-14 15:40:30'),
(5, 1, 'admin', 3, 'bạn tham khảo thêm nhớt motul nhé', '2026-11-14 15:41:26'),
(6, 1, 'customer', 1, 'xe wave cử dụng được nhớt nào', '2026-12-01 08:24:41'),
(7, 1, 'admin', 3, 'shell, castrol được', '2026-12-01 08:25:46'),
(48, 13, 'customer', 6, 'Chào shop, má phanh trước Elig có lắp vừa Vision 2021 không ạ?', '2026-12-18 13:05:00'),
(49, 13, 'admin', 3, 'Chào bạn, má phanh Elig lắp vừa Vision đời 2014 trở về sau, bao gồm bản 2021 nhé.', '2026-12-18 13:12:00'),
(50, 13, 'customer', 6, 'Vậy shop còn hàng không, em đặt thêm 1 chai nhớt láp được không?', '2026-12-18 13:15:00'),
(51, 13, 'admin', 3, 'Còn hàng bạn nhé. Bạn thêm cả hai vào giỏ rồi đặt một đơn, shop giao chung luôn.', '2026-12-18 13:20:00'),
(52, 13, 'customer', 6, 'Dạ em đặt rồi, shop kiểm tra giúp em đơn mới nhất với ạ.', '2026-12-19 01:30:00');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `xe_tuong_thich`
--

CREATE TABLE `xe_tuong_thich` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `vehicle_model_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `xe_tuong_thich`
--

INSERT INTO `xe_tuong_thich` (`id`, `product_id`, `vehicle_model_id`, `created_at`) VALUES
(1, 1, 1, '2026-11-10 07:09:28'),
(2, 1, 2, '2026-11-10 07:09:28'),
(3, 1, 3, '2026-11-10 07:09:28'),
(4, 1, 4, '2026-11-10 07:09:28'),
(5, 1, 5, '2026-11-10 07:09:28'),
(6, 1, 6, '2026-11-10 07:09:28'),
(7, 1, 7, '2026-11-10 07:09:28'),
(8, 1, 8, '2026-11-10 07:09:28'),
(9, 1, 9, '2026-11-10 07:09:28'),
(10, 1, 10, '2026-11-10 07:09:28'),
(11, 1, 11, '2026-11-10 07:09:28'),
(12, 1, 12, '2026-11-10 07:09:28'),
(13, 1, 13, '2026-11-10 07:09:28'),
(16, 1, 18, '2026-11-10 07:09:28'),
(17, 1, 19, '2026-11-10 07:09:28'),
(18, 1, 20, '2026-11-10 07:09:28'),
(19, 1, 21, '2026-11-10 07:09:28'),
(22, 1, 29, '2026-11-10 07:09:28'),
(23, 1, 31, '2026-11-10 07:09:28'),
(24, 2, 2, '2026-11-13 10:07:51'),
(25, 2, 3, '2026-11-13 10:07:51'),
(26, 2, 6, '2026-11-13 10:07:51'),
(27, 2, 7, '2026-11-13 10:07:51'),
(28, 2, 8, '2026-11-13 10:07:51'),
(29, 2, 9, '2026-11-13 10:07:51'),
(30, 2, 12, '2026-11-13 10:07:51'),
(31, 2, 13, '2026-11-13 10:07:51'),
(33, 2, 18, '2026-11-13 10:07:51'),
(35, 2, 29, '2026-11-13 10:07:51'),
(36, 3, 1, '2026-11-10 07:09:28'),
(37, 3, 2, '2026-11-10 07:09:28'),
(38, 3, 3, '2026-11-10 07:09:28'),
(39, 3, 4, '2026-11-10 07:09:28'),
(40, 3, 5, '2026-11-10 07:09:28'),
(41, 3, 6, '2026-11-10 07:09:28'),
(42, 3, 7, '2026-11-10 07:09:28'),
(43, 3, 8, '2026-11-10 07:09:28'),
(44, 3, 9, '2026-11-10 07:09:28'),
(45, 3, 10, '2026-11-10 07:09:28'),
(46, 3, 11, '2026-11-10 07:09:28'),
(47, 3, 12, '2026-11-10 07:09:28'),
(48, 3, 13, '2026-11-10 07:09:28'),
(51, 3, 18, '2026-11-10 07:09:28'),
(52, 3, 19, '2026-11-10 07:09:28'),
(53, 3, 20, '2026-11-10 07:09:28'),
(54, 3, 21, '2026-11-10 07:09:28'),
(57, 3, 29, '2026-11-10 07:09:28'),
(58, 3, 31, '2026-11-10 07:09:28'),
(59, 4, 1, '2026-11-10 07:09:28'),
(60, 4, 2, '2026-11-10 07:09:28'),
(61, 4, 3, '2026-11-10 07:09:28'),
(62, 4, 4, '2026-11-10 07:09:28'),
(63, 4, 5, '2026-11-10 07:09:28'),
(64, 4, 6, '2026-11-10 07:09:28'),
(65, 4, 7, '2026-11-10 07:09:28'),
(66, 4, 8, '2026-11-10 07:09:28'),
(67, 4, 9, '2026-11-10 07:09:28'),
(68, 4, 10, '2026-11-10 07:09:28'),
(69, 4, 11, '2026-11-10 07:09:28'),
(70, 4, 12, '2026-11-10 07:09:28'),
(71, 4, 13, '2026-11-10 07:09:28'),
(74, 4, 18, '2026-11-10 07:09:28'),
(75, 4, 19, '2026-11-10 07:09:28'),
(76, 4, 20, '2026-11-10 07:09:28'),
(77, 4, 21, '2026-11-10 07:09:28'),
(80, 4, 29, '2026-11-10 07:09:28'),
(81, 4, 31, '2026-11-10 07:09:28'),
(82, 8, 2, '2026-11-10 06:58:09'),
(83, 8, 8, '2026-11-10 06:58:09'),
(84, 9, 4, '2026-11-10 06:57:55'),
(85, 9, 5, '2026-11-10 06:57:55'),
(86, 10, 2, '2026-11-10 06:57:40'),
(87, 10, 8, '2026-11-10 06:57:40'),
(88, 11, 2, '2026-11-10 06:59:07'),
(89, 11, 9, '2026-11-10 06:59:07'),
(90, 15, 7, '2026-11-10 06:55:43'),
(91, 15, 8, '2026-11-10 06:55:43'),
(92, 20, 7, '2026-11-10 06:54:10'),
(93, 20, 8, '2026-11-10 06:54:10'),
(94, 22, 2, '2026-11-10 06:53:48'),
(95, 22, 4, '2026-11-10 06:53:48'),
(100, 14, 2, '2026-11-23 07:38:31'),
(106, 23, 5, '2026-11-23 07:49:48'),
(107, 23, 20, '2026-11-23 07:49:48'),
(108, 23, 1, '2026-11-23 07:49:48'),
(109, 23, 19, '2026-11-23 07:49:48'),
(110, 24, 6, '2026-12-15 07:58:44'),
(111, 24, 2, '2026-12-15 07:58:44'),
(112, 24, 9, '2026-12-15 07:58:44'),
(113, 25, 5, '2026-12-15 07:58:44'),
(114, 25, 20, '2026-12-15 07:58:44'),
(115, 25, 4, '2026-12-15 07:58:44'),
(116, 26, 6, '2026-12-15 07:58:44'),
(117, 26, 2, '2026-12-15 07:58:44'),
(118, 26, 3, '2026-12-15 07:58:44'),
(119, 26, 9, '2026-12-15 07:58:44'),
(123, 27, 8, '2026-12-15 07:58:44'),
(124, 27, 12, '2026-12-15 07:58:44'),
(125, 27, 13, '2026-12-15 07:58:44'),
(126, 28, 6, '2026-12-15 07:58:44'),
(127, 28, 4, '2026-12-15 07:58:44'),
(128, 28, 2, '2026-12-15 07:58:44'),
(129, 28, 3, '2026-12-15 07:58:44'),
(130, 28, 9, '2026-12-15 07:58:44'),
(133, 29, 5, '2026-12-15 07:58:44'),
(134, 29, 20, '2026-12-15 07:58:44'),
(135, 29, 19, '2026-12-15 07:58:44'),
(136, 29, 7, '2026-12-15 07:58:44'),
(140, 30, 21, '2026-12-15 07:58:44'),
(141, 30, 8, '2026-12-15 07:58:44'),
(142, 30, 31, '2026-12-15 07:58:44'),
(143, 31, 21, '2026-12-15 07:58:45'),
(144, 31, 7, '2026-12-15 07:58:45'),
(145, 31, 8, '2026-12-15 07:58:45'),
(146, 32, 4, '2026-12-15 07:58:45'),
(147, 32, 2, '2026-12-15 07:58:45'),
(148, 32, 10, '2026-12-15 07:58:45'),
(149, 32, 9, '2026-12-15 07:58:45'),
(153, 33, 5, '2026-12-15 07:58:45'),
(154, 33, 21, '2026-12-15 07:58:45'),
(155, 33, 11, '2026-12-15 07:58:45'),
(156, 33, 31, '2026-12-15 07:58:45'),
(160, 35, 4, '2026-12-15 07:58:45'),
(161, 37, 4, '2026-12-15 07:58:45'),
(162, 38, 20, '2026-12-15 07:58:45'),
(163, 39, 2, '2026-12-15 07:58:45'),
(164, 40, 6, '2026-12-15 07:58:45'),
(165, 40, 2, '2026-12-15 07:58:45'),
(166, 40, 3, '2026-12-15 07:58:45'),
(167, 41, 6, '2026-12-15 07:58:45'),
(168, 41, 2, '2026-12-15 07:58:45'),
(169, 41, 3, '2026-12-15 07:58:45'),
(170, 41, 9, '2026-12-15 07:58:45'),
(174, 42, 18, '2026-12-15 07:58:45'),
(175, 42, 8, '2026-12-15 07:58:45'),
(176, 42, 12, '2026-12-15 07:58:45'),
(177, 43, 20, '2026-12-15 07:58:45'),
(178, 43, 4, '2026-12-15 07:58:45'),
(179, 43, 2, '2026-12-15 07:58:45'),
(180, 43, 9, '2026-12-15 07:58:45'),
(184, 44, 6, '2026-12-15 07:58:45'),
(185, 44, 4, '2026-12-15 07:58:45'),
(186, 44, 2, '2026-12-15 07:58:45'),
(187, 44, 9, '2026-12-15 07:58:45'),
(191, 46, 7, '2026-12-15 07:58:45'),
(192, 46, 8, '2026-12-15 07:58:45'),
(193, 46, 12, '2026-12-15 07:58:45'),
(194, 46, 13, '2026-12-15 07:58:45'),
(198, 47, 6, '2026-12-15 07:58:45'),
(199, 47, 2, '2026-12-15 07:58:45'),
(200, 47, 3, '2026-12-15 07:58:45'),
(201, 47, 9, '2026-12-15 07:58:45'),
(205, 48, 18, '2026-12-15 07:58:45'),
(206, 48, 8, '2026-12-15 07:58:45'),
(207, 48, 12, '2026-12-15 07:58:45'),
(208, 49, 6, '2026-12-15 07:58:45'),
(209, 49, 2, '2026-12-15 07:58:45'),
(210, 49, 9, '2026-12-15 07:58:45'),
(211, 50, 5, '2026-12-15 07:58:45'),
(212, 50, 20, '2026-12-15 07:58:45'),
(213, 50, 4, '2026-12-15 07:58:45'),
(214, 50, 3, '2026-12-15 07:58:45'),
(218, 51, 8, '2026-12-15 07:58:45'),
(219, 51, 12, '2026-12-15 07:58:45'),
(220, 51, 13, '2026-12-15 07:58:45'),
(221, 52, 5, '2026-12-15 07:58:45'),
(222, 52, 20, '2026-12-15 07:58:45'),
(223, 52, 4, '2026-12-15 07:58:45'),
(224, 53, 5, '2026-12-15 07:58:45'),
(225, 53, 20, '2026-12-15 07:58:45'),
(226, 53, 19, '2026-12-15 07:58:45'),
(227, 53, 4, '2026-12-15 07:58:45'),
(231, 54, 7, '2026-12-15 07:58:45'),
(232, 54, 8, '2026-12-15 07:58:45'),
(233, 54, 12, '2026-12-15 07:58:45'),
(234, 55, 8, '2026-12-15 07:58:45'),
(235, 55, 31, '2026-12-15 07:58:45'),
(237, 56, 2, '2026-12-15 07:58:45'),
(238, 57, 5, '2026-12-15 07:58:45'),
(239, 58, 8, '2026-12-15 07:58:45'),
(240, 60, 20, '2026-12-15 07:58:45'),
(241, 61, 21, '2026-12-15 07:58:45'),
(242, 62, 19, '2026-12-15 07:58:45'),
(243, 63, 4, '2026-12-15 07:58:45'),
(244, 64, 11, '2026-12-15 07:58:45'),
(245, 65, 10, '2026-12-15 07:58:45'),
(246, 66, 19, '2026-12-15 07:58:45'),
(247, 67, 5, '2026-12-15 07:58:45'),
(248, 68, 5, '2026-12-15 07:58:45'),
(249, 69, 31, '2026-12-15 07:58:45'),
(250, 70, 4, '2026-12-15 07:58:45'),
(251, 71, 6, '2026-12-15 07:58:45'),
(252, 71, 4, '2026-12-15 07:58:45'),
(253, 71, 2, '2026-12-15 07:58:45'),
(254, 71, 9, '2026-12-15 07:58:45'),
(258, 72, 18, '2026-12-15 07:58:45'),
(259, 72, 8, '2026-12-15 07:58:45'),
(260, 72, 12, '2026-12-15 07:58:45'),
(261, 74, 5, '2026-12-15 07:58:45'),
(262, 76, 4, '2026-12-15 07:58:45'),
(263, 78, 5, '2026-12-15 07:58:45'),
(264, 79, 20, '2026-12-15 07:58:45'),
(265, 80, 21, '2026-12-15 07:58:45'),
(266, 81, 4, '2026-12-15 07:58:45'),
(267, 82, 2, '2026-12-15 07:58:45'),
(268, 83, 18, '2026-12-15 07:58:45'),
(269, 83, 7, '2026-12-15 07:58:45'),
(271, 84, 12, '2026-12-15 07:58:45'),
(272, 84, 13, '2026-12-15 07:58:45'),
(274, 85, 8, '2026-12-15 07:58:45'),
(275, 86, 11, '2026-12-15 07:58:45'),
(276, 86, 10, '2026-12-15 07:58:45'),
(278, 87, 31, '2026-12-15 07:58:45'),
(279, 88, 6, '2026-12-15 07:58:45'),
(280, 88, 2, '2026-12-15 07:58:45'),
(281, 88, 3, '2026-12-15 07:58:45'),
(282, 88, 9, '2026-12-15 07:58:45'),
(286, 89, 6, '2026-12-15 07:58:45'),
(287, 89, 2, '2026-12-15 07:58:45'),
(288, 89, 8, '2026-12-15 07:58:45'),
(289, 89, 9, '2026-12-15 07:58:45'),
(293, 90, 5, '2026-12-15 07:58:45'),
(294, 90, 19, '2026-12-15 07:58:45'),
(295, 90, 4, '2026-12-15 07:58:45'),
(296, 91, 5, '2026-12-15 07:58:45'),
(297, 91, 20, '2026-12-15 07:58:45'),
(298, 91, 19, '2026-12-15 07:58:45'),
(299, 92, 2, '2026-12-15 07:58:45'),
(300, 92, 8, '2026-12-15 07:58:45'),
(301, 92, 9, '2026-12-15 07:58:45'),
(302, 92, 12, '2026-12-15 07:58:45'),
(306, 93, 20, '2026-12-15 07:58:45'),
(307, 93, 31, '2026-12-15 07:58:45'),
(309, 94, 5, '2026-12-15 07:58:45'),
(310, 94, 19, '2026-12-15 07:58:45'),
(311, 94, 4, '2026-12-15 07:58:45'),
(312, 95, 6, '2026-12-15 07:58:45'),
(313, 95, 2, '2026-12-15 07:58:45'),
(314, 95, 9, '2026-12-15 07:58:45'),
(315, 96, 7, '2026-12-15 07:58:45'),
(316, 96, 8, '2026-12-15 07:58:45'),
(317, 96, 12, '2026-12-15 07:58:45'),
(318, 96, 13, '2026-12-15 07:58:45'),
(322, 97, 7, '2026-12-15 07:58:45'),
(323, 97, 8, '2026-12-15 07:58:45'),
(324, 97, 12, '2026-12-15 07:58:45'),
(325, 98, 8, '2026-12-15 07:58:45'),
(326, 99, 12, '2026-12-15 07:58:45'),
(327, 99, 13, '2026-12-15 07:58:45'),
(329, 100, 4, '2026-12-15 07:58:45'),
(330, 101, 18, '2026-12-15 07:58:45'),
(331, 101, 7, '2026-12-15 07:58:45'),
(333, 102, 5, '2026-12-15 07:58:45'),
(334, 103, 31, '2026-12-15 07:58:45'),
(335, 105, 8, '2026-12-15 07:58:45'),
(336, 106, 12, '2026-12-15 07:58:45'),
(337, 106, 13, '2026-12-15 07:58:45'),
(339, 107, 2, '2026-12-15 07:58:45'),
(340, 108, 9, '2026-12-15 07:58:45'),
(341, 109, 18, '2026-12-15 07:58:45'),
(342, 109, 7, '2026-12-15 07:58:45'),
(344, 120, 5, '2026-12-15 07:58:45'),
(345, 122, 2, '2026-12-15 07:58:45'),
(346, 122, 8, '2026-12-15 07:58:45'),
(347, 122, 9, '2026-12-15 07:58:45'),
(348, 122, 12, '2026-12-15 07:58:45'),
(352, 123, 4, '2026-12-15 07:58:45'),
(1217, 7, 5, '2026-12-20 11:57:55'),
(1218, 7, 20, '2026-12-20 11:57:55'),
(1219, 7, 19, '2026-12-20 11:57:55'),
(1220, 7, 4, '2026-12-20 11:57:55'),
(1224, 12, 6, '2026-12-20 11:57:55'),
(1225, 12, 4, '2026-12-20 11:57:55'),
(1226, 12, 2, '2026-12-20 11:57:55'),
(1227, 12, 3, '2026-12-20 11:57:55'),
(1228, 12, 9, '2026-12-20 11:57:55'),
(1231, 13, 4, '2026-12-20 11:57:55'),
(1232, 13, 2, '2026-12-20 11:57:55'),
(1233, 13, 8, '2026-12-20 11:57:55'),
(1234, 13, 9, '2026-12-20 11:57:55'),
(1238, 16, 6, '2026-12-20 11:57:55'),
(1239, 16, 2, '2026-12-20 11:57:55'),
(1240, 16, 3, '2026-12-20 11:57:55'),
(1241, 16, 9, '2026-12-20 11:57:55'),
(1245, 17, 5, '2026-12-20 11:57:55'),
(1246, 17, 20, '2026-12-20 11:57:55'),
(1247, 17, 4, '2026-12-20 11:57:55'),
(1248, 19, 2, '2026-12-20 11:57:55'),
(1249, 19, 8, '2026-12-20 11:57:55'),
(1250, 19, 9, '2026-12-20 11:57:55'),
(1251, 110, 7, '2026-12-20 11:57:55'),
(1252, 110, 8, '2026-12-20 11:57:55'),
(1253, 110, 12, '2026-12-20 11:57:55'),
(1254, 110, 13, '2026-12-20 11:57:55'),
(1258, 111, 5, '2026-12-20 11:57:55'),
(1259, 111, 20, '2026-12-20 11:57:55'),
(1260, 111, 4, '2026-12-20 11:57:55'),
(1261, 111, 11, '2026-12-20 11:57:55'),
(1262, 111, 10, '2026-12-20 11:57:55'),
(1265, 112, 5, '2026-12-20 11:57:55'),
(1266, 112, 6, '2026-12-20 11:57:55'),
(1267, 112, 20, '2026-12-20 11:57:55'),
(1268, 112, 4, '2026-12-20 11:57:55'),
(1269, 112, 2, '2026-12-20 11:57:55'),
(1272, 113, 5, '2026-12-20 11:57:55'),
(1273, 113, 20, '2026-12-20 11:57:55'),
(1274, 113, 21, '2026-12-20 11:57:55'),
(1275, 113, 19, '2026-12-20 11:57:55'),
(1276, 113, 4, '2026-12-20 11:57:55'),
(1277, 113, 11, '2026-12-20 11:57:55'),
(1278, 113, 10, '2026-12-20 11:57:55'),
(1279, 113, 31, '2026-12-20 11:57:55'),
(1287, 114, 5, '2026-12-20 11:57:55'),
(1288, 114, 21, '2026-12-20 11:57:55'),
(1289, 114, 19, '2026-12-20 11:57:55'),
(1290, 114, 4, '2026-12-20 11:57:55'),
(1294, 115, 6, '2026-12-20 11:57:55'),
(1295, 115, 2, '2026-12-20 11:57:55'),
(1296, 115, 7, '2026-12-20 11:57:55'),
(1297, 115, 8, '2026-12-20 11:57:55'),
(1298, 115, 9, '2026-12-20 11:57:55'),
(1301, 116, 5, '2026-12-20 11:57:55'),
(1302, 116, 20, '2026-12-20 11:57:55'),
(1303, 116, 21, '2026-12-20 11:57:55'),
(1304, 116, 19, '2026-12-20 11:57:55'),
(1305, 116, 4, '2026-12-20 11:57:55'),
(1308, 117, 5, '2026-12-20 11:57:55'),
(1309, 117, 20, '2026-12-20 11:57:55'),
(1310, 117, 4, '2026-12-20 11:57:55'),
(1311, 117, 31, '2026-12-20 11:57:55'),
(1315, 118, 7, '2026-12-20 11:57:55'),
(1316, 118, 8, '2026-12-20 11:57:55'),
(1317, 118, 12, '2026-12-20 11:57:55'),
(1318, 119, 8, '2026-12-20 11:57:55'),
(1319, 119, 11, '2026-12-20 11:57:55'),
(1320, 119, 10, '2026-12-20 11:57:55'),
(1321, 119, 31, '2026-12-20 11:57:55'),
(1322, 119, 9, '2026-12-20 11:57:55'),
(1337, 2, 34, '2026-12-25 01:28:43'),
(1338, 10, 34, '2026-12-25 01:28:43'),
(1339, 110, 34, '2026-12-25 01:28:43'),
(1340, 115, 34, '2026-12-25 01:28:43'),
(1341, 118, 34, '2026-12-25 01:28:43'),
(1342, 119, 34, '2026-12-25 01:28:43'),
(1343, 122, 34, '2026-12-25 01:28:43');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `yeu_thich`
--

CREATE TABLE `yeu_thich` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `yeu_thich`
--

INSERT INTO `yeu_thich` (`id`, `user_id`, `product_id`, `created_at`) VALUES
(4, 1, 8, '2026-11-09 12:06:52'),
(6, 2, 15, '2026-11-09 12:06:52'),
(7, 6, 20, '2026-11-09 12:06:52'),
(14, 1, 14, '2026-11-20 08:40:23'),
(15, 8, 4, '2026-11-24 09:57:15');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_details_order` (`order_id`),
  ADD KEY `fk_order_details_product` (`product_id`);

--
-- Chỉ mục cho bảng `cuoc_tro_chuyen`
--
ALTER TABLE `cuoc_tro_chuyen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `chat_conversation_user` (`user_id`),
  ADD KEY `chat_conversation_last` (`last_message_at`);

--
-- Chỉ mục cho bảng `danh_gia_san_pham`
--
ALTER TABLE `danh_gia_san_pham`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_reviews_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_reviews_product_id` (`product_id`,`id`);

--
-- Chỉ mục cho bảng `danh_muc`
--
ALTER TABLE `danh_muc`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `dia_chi_giao_hang`
--
ALTER TABLE `dia_chi_giao_hang`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `one_default_per_customer` (`user_id`,`default_slot`);

--
-- Chỉ mục cho bảng `dong_xe`
--
ALTER TABLE `dong_xe`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_vehicle_models_brand_name` (`brand_id`,`name`),
  ADD KEY `idx_vehicle_models_brand` (`brand_id`);

--
-- Chỉ mục cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_orders_user` (`user_id`);

--
-- Chỉ mục cho bảng `hang_xe`
--
ALTER TABLE `hang_xe`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_vehicle_brands_name` (`name`);

--
-- Chỉ mục cho bảng `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Chỉ mục cho bảng `san_pham`
--
ALTER TABLE `san_pham`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_products_category` (`category_id`);

--
-- Chỉ mục cho bảng `tin_nhan`
--
ALTER TABLE `tin_nhan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `chat_message_conversation` (`conversation_id`,`id`),
  ADD KEY `chat_message_rate` (`conversation_id`,`sender_role`,`created_at`),
  ADD KEY `chat_message_sender` (`sender_id`,`created_at`);

--
-- Chỉ mục cho bảng `xe_tuong_thich`
--
ALTER TABLE `xe_tuong_thich`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_product_vehicle_model` (`product_id`,`vehicle_model_id`),
  ADD KEY `idx_product_vehicle_model_model` (`vehicle_model_id`);

--
-- Chỉ mục cho bảng `yeu_thich`
--
ALTER TABLE `yeu_thich`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_favorites_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_favorites_product` (`product_id`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=135;

--
-- AUTO_INCREMENT cho bảng `cuoc_tro_chuyen`
--
ALTER TABLE `cuoc_tro_chuyen`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT cho bảng `danh_gia_san_pham`
--
ALTER TABLE `danh_gia_san_pham`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `danh_muc`
--
ALTER TABLE `danh_muc`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT cho bảng `dia_chi_giao_hang`
--
ALTER TABLE `dia_chi_giao_hang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `dong_xe`
--
ALTER TABLE `dong_xe`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT cho bảng `hang_xe`
--
ALTER TABLE `hang_xe`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT cho bảng `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `san_pham`
--
ALTER TABLE `san_pham`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=124;

--
-- AUTO_INCREMENT cho bảng `tin_nhan`
--
ALTER TABLE `tin_nhan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT cho bảng `xe_tuong_thich`
--
ALTER TABLE `xe_tuong_thich`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1344;

--
-- AUTO_INCREMENT cho bảng `yeu_thich`
--
ALTER TABLE `yeu_thich`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  ADD CONSTRAINT `fk_order_details_order` FOREIGN KEY (`order_id`) REFERENCES `don_hang` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_details_product` FOREIGN KEY (`product_id`) REFERENCES `san_pham` (`id`);

--
-- Các ràng buộc cho bảng `cuoc_tro_chuyen`
--
ALTER TABLE `cuoc_tro_chuyen`
  ADD CONSTRAINT `chat_conversation_user_fk` FOREIGN KEY (`user_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `danh_gia_san_pham`
--
ALTER TABLE `danh_gia_san_pham`
  ADD CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `san_pham` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `dia_chi_giao_hang`
--
ALTER TABLE `dia_chi_giao_hang`
  ADD CONSTRAINT `shipping_address_user` FOREIGN KEY (`user_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `dong_xe`
--
ALTER TABLE `dong_xe`
  ADD CONSTRAINT `fk_vehicle_models_brand` FOREIGN KEY (`brand_id`) REFERENCES `hang_xe` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL;

--
-- Các ràng buộc cho bảng `san_pham`
--
ALTER TABLE `san_pham`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `danh_muc` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `tin_nhan`
--
ALTER TABLE `tin_nhan`
  ADD CONSTRAINT `chat_message_conversation_fk` FOREIGN KEY (`conversation_id`) REFERENCES `cuoc_tro_chuyen` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_message_sender_fk` FOREIGN KEY (`sender_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL;

--
-- Các ràng buộc cho bảng `xe_tuong_thich`
--
ALTER TABLE `xe_tuong_thich`
  ADD CONSTRAINT `fk_pvc_model_product` FOREIGN KEY (`product_id`) REFERENCES `san_pham` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pvc_model_vehicle_model` FOREIGN KEY (`vehicle_model_id`) REFERENCES `dong_xe` (`id`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `yeu_thich`
--
ALTER TABLE `yeu_thich`
  ADD CONSTRAINT `fk_favorites_product` FOREIGN KEY (`product_id`) REFERENCES `san_pham` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_favorites_user` FOREIGN KEY (`user_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
