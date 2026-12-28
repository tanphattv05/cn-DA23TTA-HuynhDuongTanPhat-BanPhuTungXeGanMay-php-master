-- Hoàn tác: trả 19 dòng xe về tên cũ
-- Chạy trong phpMyAdmin, database phutung_xemay, SAU KHI SAO LƯU.
-- Chỉ đổi cột name của bảng dong_xe; liên kết xe tương thích và đơn hàng giữ nguyên.
-- Mỗi lệnh chỉ đổi khi tên hiện tại đúng như tên cũ, nên chạy lặp lại không gây lỗi.

SET NAMES utf8mb4;
START TRANSACTION;
UPDATE dong_xe SET name = 'Air Blade' WHERE id = 5 AND name = 'Air Blade 125 (2013–2026)';
UPDATE dong_xe SET name = 'Future' WHERE id = 6 AND name = 'Future 125 FI (2012–2026)';
UPDATE dong_xe SET name = 'Lead' WHERE id = 20 AND name = 'Lead 125 (2013–2026)';
UPDATE dong_xe SET name = 'SH' WHERE id = 21 AND name = 'SH 125i/150i (2012–2026)';
UPDATE dong_xe SET name = 'Sh mode' WHERE id = 1 AND name = 'SH Mode 125 (2013–2026)';
UPDATE dong_xe SET name = 'Vario' WHERE id = 19 AND name = 'Vario 150 (2018–2022)';
UPDATE dong_xe SET name = 'Vision' WHERE id = 4 AND name = 'Vision 110 (2014–2026)';
UPDATE dong_xe SET name = 'Wave Alpha' WHERE id = 2 AND name = 'Wave Alpha 110 (2017–2026)';
UPDATE dong_xe SET name = 'Wave RSX' WHERE id = 3 AND name = 'Wave RSX FI 110 (2014–2026)';
UPDATE dong_xe SET name = 'Winner' WHERE id = 18 AND name = 'Winner 150 (2016–2018)';
UPDATE dong_xe SET name = 'Winner X' WHERE id = 7 AND name = 'Winner X (2019–2026)';
UPDATE dong_xe SET name = 'Raider' WHERE id = 12 AND name = 'Raider R150 FI (2016–2026)';
UPDATE dong_xe SET name = 'Satria' WHERE id = 13 AND name = 'Satria F150 FI (2016–2026)';
UPDATE dong_xe SET name = 'Exciter' WHERE id = 8 AND name = 'Exciter 150 (2015–2020)';
UPDATE dong_xe SET name = 'Grande' WHERE id = 11 AND name = 'Grande 125 (2017–2026)';
UPDATE dong_xe SET name = 'Janus' WHERE id = 10 AND name = 'Janus 125 (2016–2026)';
UPDATE dong_xe SET name = 'NVX' WHERE id = 31 AND name = 'NVX 155 (2017–2026)';
UPDATE dong_xe SET name = 'PG-1' WHERE id = 29 AND name = 'PG-1 (2023–2026)';
UPDATE dong_xe SET name = 'Sirius' WHERE id = 9 AND name = 'Sirius 110 (2010–2026)';
COMMIT;

-- Kiểm tra:
SELECT d.id, h.name AS hang, d.name FROM dong_xe d JOIN hang_xe h ON h.id = d.brand_id ORDER BY h.name, d.name;
