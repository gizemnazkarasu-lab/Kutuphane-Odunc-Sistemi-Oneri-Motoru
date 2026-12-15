-- Ornek Veri (Seed) - Kutuphane Odunc Sistemi ve Oneri Motoru
-- Tum roller, odunc gecmisi (co-borrowing), gecikmis kitap, ceza (20.00 TL) ve FIFO rezervasyon kuyruklari dahil.
-- Ornek demo hesaplari sifresi: 123456 (bcrypt hash asagida yer alir; canli ortamda degistirilmelidir).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE audit_logs;
TRUNCATE TABLE notifications;
TRUNCATE TABLE payments;
TRUNCATE TABLE fines;
TRUNCATE TABLE reservations;
TRUNCATE TABLE loans;
TRUNCATE TABLE copies;
TRUNCATE TABLE book_authors;
TRUNCATE TABLE books;
TRUNCATE TABLE authors;
TRUNCATE TABLE categories;
TRUNCATE TABLE users;
TRUNCATE TABLE settings;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO users (id, name, email, password_hash, role, active, member_number) VALUES
(1, 'Ümmügülsüm Kitapçıoğlu', 'gulsum@kutuphane.edu.tr', '$2y$10$rJD/mkDCWHo.yvkLtDbwJOk8EgesVuCjz/GH0oesEzrfloQc85gE2', 'member', 1, 'UYE-0001'),
(2, 'Gizem Naz Karasu', 'gizem@kutuphane.edu.tr', '$2y$10$rJD/mkDCWHo.yvkLtDbwJOk8EgesVuCjz/GH0oesEzrfloQc85gE2', 'member', 1, 'UYE-0002'),
(3, 'Remziye Ersun', 'remziye@kutuphane.edu.tr', '$2y$10$rJD/mkDCWHo.yvkLtDbwJOk8EgesVuCjz/GH0oesEzrfloQc85gE2', 'member', 1, 'UYE-0003'),
(4, 'Ahmet Yılmaz (Üye)', 'ahmet@kutuphane.edu.tr', '$2y$10$rJD/mkDCWHo.yvkLtDbwJOk8EgesVuCjz/GH0oesEzrfloQc85gE2', 'member', 1, 'UYE-0004'),
(5, 'Ayşe Demir (Kütüphaneci)', 'kutuphaneci@kutuphane.edu.tr', '$2y$10$rJD/mkDCWHo.yvkLtDbwJOk8EgesVuCjz/GH0oesEzrfloQc85gE2', 'librarian', 1, 'GOR-0001'),
(6, 'Sistem Yöneticisi', 'admin@kutuphane.edu.tr', '$2y$10$rJD/mkDCWHo.yvkLtDbwJOk8EgesVuCjz/GH0oesEzrfloQc85gE2', 'admin', 1, 'ADM-0001');

INSERT INTO categories (id, name) VALUES
(1, 'Roman'),
(2, 'Dünya Klasikleri'),
(3, 'Bilim Kurgu'),
(4, 'Yazılım ve Teknoloji'),
(5, 'Tarih ve Felsefe');

INSERT INTO authors (id, name) VALUES
(1, 'Sabahattin Ali'),
(2, 'Victor Hugo'),
(3, 'Ahmet Hamdi Tanpınar'),
(4, 'Fyodor Dostoyevski'),
(5, 'Oğuz Atay'),
(6, 'Frank Herbert'),
(7, 'Robert C. Martin');

INSERT INTO books (id, title, isbn, category_id, cover_path) VALUES
(1, 'Kürk Mantolu Madonna', '978-975-363-802-9', 1, 'kurk-mantolu-madonna.jpg'),
(2, 'Sefiller', '978-975-458-717-3', 2, 'sefiller.jpg'),
(3, 'İçimizdeki Şeytan', '978-975-363-803-6', 1, 'icimizdeki-seytan.jpg'),
(4, 'Kuyucaklı Yusuf', '978-975-363-804-3', 1, 'kuyucakli-yusuf.jpg'),
(5, 'Saatleri Ayarlama Enstitüsü', '978-975-995-576-2', 1, 'saatleri-ayarlama.jpg'),
(6, 'Suç ve Ceza', '978-975-458-902-3', 2, 'suc-ve-ceza.jpg'),
(7, 'Tutunamayanlar', '978-975-470-011-4', 1, 'tutunamayanlar.jpg'),
(8, 'Dune', '978-605-375-479-4', 3, 'dune.jpg'),
(9, 'Temiz Kod (Clean Code)', '978-605-912-901-5', 4, 'clean-code.jpg');

INSERT INTO book_authors (book_id, author_id) VALUES
(1, 1),
(2, 2),
(3, 1),
(4, 1),
(5, 3),
(6, 4),
(7, 5),
(8, 6),
(9, 7);

INSERT INTO copies (id, book_id, inventory_code, status) VALUES
(1, 1, 'K-001', 'available'),
(2, 1, 'K-002', 'available'),
(3, 2, 'K-003', 'loaned'),
(4, 3, 'K-004', 'available'),
(5, 3, 'K-005', 'available'),
(6, 4, 'K-006', 'loaned'),
(7, 4, 'K-007', 'available'),
(8, 5, 'K-008', 'loaned'),
(9, 6, 'K-009', 'available'),
(10, 7, 'K-010', 'available'),
(11, 8, 'K-011', 'available'),
(12, 9, 'K-012', 'available');

INSERT INTO loans (id, user_id, copy_id, borrowed_at, due_at, returned_at, renewal_count) VALUES
(1, 2, 1, DATE_SUB(NOW(), INTERVAL 45 DAY), DATE_SUB(NOW(), INTERVAL 31 DAY), DATE_SUB(NOW(), INTERVAL 33 DAY), 0),
(2, 2, 4, DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 16 DAY), DATE_SUB(NOW(), INTERVAL 18 DAY), 0),
(3, 2, 7, DATE_SUB(NOW(), INTERVAL 25 DAY), DATE_SUB(NOW(), INTERVAL 11 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY), 0),
(4, 3, 2, DATE_SUB(NOW(), INTERVAL 40 DAY), DATE_SUB(NOW(), INTERVAL 26 DAY), DATE_SUB(NOW(), INTERVAL 28 DAY), 0),
(5, 3, 5, DATE_SUB(NOW(), INTERVAL 28 DAY), DATE_SUB(NOW(), INTERVAL 14 DAY), DATE_SUB(NOW(), INTERVAL 15 DAY), 0),
(6, 3, 7, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY),  DATE_SUB(NOW(), INTERVAL 7 DAY),  0),
(7, 4, 1, DATE_SUB(NOW(), INTERVAL 35 DAY), DATE_SUB(NOW(), INTERVAL 21 DAY), DATE_SUB(NOW(), INTERVAL 22 DAY), 0),
(8, 4, 4, DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY),  DATE_SUB(NOW(), INTERVAL 8 DAY),  0),
(9, 1, 9, DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_SUB(NOW(), INTERVAL 16 DAY), DATE_SUB(NOW(), INTERVAL 12 DAY), 0),
(10, 1, 3, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 9 DAY), NULL, 0),
(11, 1, 6, DATE_SUB(NOW(), INTERVAL 25 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), NULL, 1),
(12, 2, 8, DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_ADD(NOW(), INTERVAL 4 DAY), NULL, 0);

INSERT INTO reservations (id, user_id, book_id, allocated_copy_id, created_at, allocated_at, expires_at, status) VALUES
(1, 2, 2, NULL, DATE_SUB(NOW(), INTERVAL 3 DAY), NULL, NULL, 'waiting'),
(2, 3, 2, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY), NULL, NULL, 'waiting'),
(3, 1, 5, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, NULL, 'waiting');

INSERT INTO fines (id, loan_id, amount, calculated_at) VALUES
(1, 9, 20.00, DATE_SUB(NOW(), INTERVAL 12 DAY));

INSERT INTO settings (setting_key, setting_value) VALUES
('loanDurationDays', '14'),
('maxActiveLoans', '5'),
('maxRenewals', '1'),
('reservationHoldDays', '3'),
('dailyFineRateInKurus', '500'),
('maximumFineInKurus', '10000'),
('finePolicy', 'calendar');

INSERT INTO audit_logs (id, actor_id, actor_name, action, details, created_at) VALUES
(1, 6, 'Sistem Yöneticisi', 'SEED_DATA', 'MySQL veritabanı başlangıç (seed) verileri yüklendi.', NOW());
