-- Migration 002: Raporlama, FIFO rezervasyon sirasi ve eszamanli sorgu performansi icin indeksler

CREATE INDEX idx_books_category ON books (category_id);
CREATE INDEX idx_book_authors_author ON book_authors (author_id);
CREATE INDEX idx_copies_book_status ON copies (book_id, status);
CREATE INDEX idx_loans_user_returned ON loans (user_id, returned_at);
CREATE INDEX idx_loans_copy_returned ON loans (copy_id, returned_at);
CREATE INDEX idx_loans_due_returned ON loans (returned_at, due_at);
CREATE INDEX idx_reservations_book_status_created ON reservations (book_id, status, created_at, id);
CREATE INDEX idx_reservations_user_book_status ON reservations (user_id, book_id, status);
CREATE INDEX idx_reservations_status_expires ON reservations (status, expires_at);
CREATE INDEX idx_reservations_copy_status ON reservations (allocated_copy_id, status);
CREATE INDEX idx_payments_fine ON payments (fine_id);
CREATE INDEX idx_notifications_user_read ON notifications (user_id, read_at);
CREATE INDEX idx_audit_logs_created ON audit_logs (created_at);
