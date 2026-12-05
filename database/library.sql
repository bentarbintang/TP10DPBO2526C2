CREATE DATABASE IF NOT EXISTS aksara_library
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE aksara_library;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS members (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    UNIQUE KEY uq_members_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS books (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    author VARCHAR(120) NOT NULL,
    isbn VARCHAR(30) NOT NULL,
    published_year SMALLINT UNSIGNED NOT NULL,
    copies INT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY uq_books_isbn (isbn),
    KEY idx_books_category (category_id),
    CONSTRAINT fk_books_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id INT UNSIGNED NOT NULL,
    book_id INT UNSIGNED NOT NULL,
    loan_date DATE NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('borrowed', 'returned') NOT NULL DEFAULT 'borrowed',
    KEY idx_loans_member (member_id),
    KEY idx_loans_book (book_id),
    CONSTRAINT fk_loans_member
        FOREIGN KEY (member_id) REFERENCES members (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_loans_book
        FOREIGN KEY (book_id) REFERENCES books (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (id, name, description) VALUES
    (1, 'Fiksi', 'Novel, cerita pendek, dan karya sastra.'),
    (2, 'Sains', 'Ilmu pengetahuan dan teknologi.'),
    (3, 'Sejarah', 'Sejarah Indonesia dan dunia.');

INSERT IGNORE INTO members (id, full_name, email, phone) VALUES
    (1, 'Alya Pratama', 'alya@example.com', '081234567801'),
    (2, 'Bima Saputra', 'bima@example.com', '081234567802');

INSERT IGNORE INTO books (id, category_id, title, author, isbn, published_year, copies) VALUES
    (1, 1, 'Laut Bercerita', 'Leila S. Chudori', '9786024246945', 2017, 4),
    (2, 2, 'Filosofi Teras', 'Henry Manampiring', '9786024125189', 2018, 3),
    (3, 3, 'Sejarah Dunia yang Disembunyikan', 'Jonathan Black', '9786029193848', 2015, 2);

INSERT IGNORE INTO loans (id, member_id, book_id, loan_date, due_date, status) VALUES
    (1, 1, 1, '2026-11-20', '2026-11-27', 'borrowed'),
    (2, 2, 2, '2026-11-15', '2026-11-22', 'returned');
