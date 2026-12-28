-- Đổi tên 19 dòng xe, ghi kèm đời xe (năm bắt đầu – năm kết thúc)
-- Chạy trong phpMyAdmin, database phutung_xemay, SAU KHI SAO LƯU.
-- Chỉ đổi cột name của bảng dong_xe; liên kết xe tương thích và đơn hàng giữ nguyên.
-- Mỗi lệnh chỉ đổi khi tên hiện tại đúng như tên cũ, nên chạy lặp lại không gây lỗi.

SET NAMES utf8mb4;
START TRANSACTION;
UPDATE dong_xe SET name = 'Air Blade 125 (2013–2026)' WHERE id = 5 AND name = 'Air Blade';
UPDATE dong_xe SET name = 'Future 125 FI (2012–2026)' WHERE id = 6 AND name = 'Future';
UPDATE dong_xe SET name = 'Lead 125 (2013–2026)' WHERE id = 20 AND name = 'Lead';
UPDATE dong_xe SET name = 'SH 125i/150i (2012–2026)' WHERE id = 21 AND name = 'SH';
UPDATE dong_xe SET name = 'SH Mode 125 (2013–2026)' WHERE id = 1 AND name = 'Sh mode';
UPDATE dong_xe SET name = 'Vario 150 (2018–2022)' WHERE id = 19 AND name = 'Vario';
UPDATE dong_xe SET name = 'Vision 110 (2014–2026)' WHERE id = 4 AND name = 'Vision';
UPDATE dong_xe SET name = 'Wave Alpha 110 (2017–2026)' WHERE id = 2 AND name = 'Wave Alpha';
UPDATE dong_xe SET name = 'Wave RSX FI 110 (2014–2026)' WHERE id = 3 AND name = 'Wave RSX';
UPDATE dong_xe SET name = 'Winner 150 (2016–2018)' WHERE id = 18 AND name = 'Winner';
UPDATE dong_xe SET name = 'Winner X (2019–2026)' WHERE id = 7 AND name = 'Winner X';
UPDATE dong_xe SET name = 'Raider R150 FI (2016–2026)' WHERE id = 12 AND name = 'Raider';
UPDATE dong_xe SET name = 'Satria F150 FI (2016–2026)' WHERE id = 13 AND name = 'Satria';
UPDATE dong_xe SET name = 'Exciter 150 (2015–2020)' WHERE id = 8 AND name = 'Exciter';
UPDATE dong_xe SET name = 'Grande 125 (2017–2026)' WHERE id = 11 AND name = 'Grande';
UPDATE dong_xe SET name = 'Janus 125 (2016–2026)' WHERE id = 10 AND name = 'Janus';
UPDATE dong_xe SET name = 'NVX 155 (2017–2026)' WHERE id = 31 AND name = 'NVX';
UPDATE dong_xe SET name = 'PG-1 (2023–2026)' WHERE id = 29 AND name = 'PG-1';
UPDATE dong_xe SET name = 'Sirius 110 (2010–2026)' WHERE id = 9 AND name = 'Sirius';
COMMIT;

-- Kiểm tra:
SELECT d.id, h.name AS hang, d.name FROM dong_xe d JOIN hang_xe h ON h.id = d.brand_id ORDER BY h.name, d.name;
