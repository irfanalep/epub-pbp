CREATE TABLE reading_stats (
  id int(11) NOT NULL AUTO_INCREMENT,
  user_id int(11) NOT NULL,
  book_id int(11) NOT NULL,
  last_location_cfi varchar(255) DEFAULT NULL, -- Ini tugas inti Anda
  progress_percentage decimal(5,2) DEFAULT 0.00, -- Ini tugas inti Anda
  last_read_at timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY user_book_unique (user_id, book_id) -- Penting: agar 1 user 1 progres per buku
);