-- ============================================================
-- Library Management System - Database Setup
-- Author: Ankita Shaw
-- ============================================================
-- Run this file in phpMyAdmin or MySQL CLI to create the DB
-- ============================================================

CREATE DATABASE IF NOT EXISTS library_db;
USE library_db;

-- -------------------------------------------------------
-- Table: users (stores both admin and student accounts)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    email       VARCHAR(100)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,
    phone       VARCHAR(15)   DEFAULT NULL,
    role        ENUM('admin','user') NOT NULL DEFAULT 'user',
    status      ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- Table: books
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS books (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(200) NOT NULL,
    author        VARCHAR(150) NOT NULL,
    isbn          VARCHAR(20)  DEFAULT NULL,
    category      VARCHAR(100) DEFAULT NULL,
    publisher     VARCHAR(150) DEFAULT NULL,
    year          YEAR         DEFAULT NULL,
    total_copies  INT NOT NULL DEFAULT 1,
    available     INT NOT NULL DEFAULT 1,
    description   TEXT         DEFAULT NULL,
    added_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- Table: issued_books
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS issued_books (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    book_id       INT NOT NULL,
    user_id       INT NOT NULL,
    issued_by     INT NOT NULL,              -- admin who issued
    issue_date    DATE NOT NULL,
    due_date      DATE NOT NULL,
    return_date   DATE DEFAULT NULL,
    status        ENUM('issued','returned','overdue') NOT NULL DEFAULT 'issued',
    fine          DECIMAL(8,2) DEFAULT 0.00,
    FOREIGN KEY (book_id)   REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE CASCADE
);

-- -------------------------------------------------------
-- Table: book_requests (users request a book)
-- -------------------------------------------------------
CREATE TABLE IF NOT EXISTS book_requests (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    book_id     INT NOT NULL,
    user_id     INT NOT NULL,
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- -------------------------------------------------------
-- Default admin account  (password: admin123)
-- -------------------------------------------------------
INSERT INTO users (name, email, password, role, status)
VALUES ('Administrator', 'admin@library.com', MD5('admin123'), 'admin', 'active');

-- -------------------------------------------------------
-- Sample books
-- -------------------------------------------------------
INSERT INTO books (title, author, isbn, category, publisher, year, total_copies, available) VALUES
('The C Programming Language',    'Brian W. Kernighan',  '978-0131103627', 'Computer Science', 'Prentice Hall',   1988, 5, 5),
('Introduction to Algorithms',    'Thomas H. Cormen',    '978-0262033848', 'Computer Science', 'MIT Press',       2009, 3, 3),
('Clean Code',                    'Robert C. Martin',    '978-0132350884', 'Software Engineering', 'Prentice Hall', 2008, 4, 4),
('Database System Concepts',      'Abraham Silberschatz','978-0073523323', 'Database',         'McGraw-Hill',     2019, 3, 3),
('Operating System Concepts',     'Abraham Silberschatz','978-1119800361', 'Operating Systems','Wiley',           2018, 2, 2),
('Computer Networks',             'Andrew S. Tanenbaum', '978-0132126953', 'Networking',       'Prentice Hall',   2010, 3, 3),
('Data Structures Using C',       'Reema Thareja',       '978-0198099307', 'Computer Science', 'Oxford',          2011, 6, 6),
('Web Technologies',              'Uttam K Roy',         '978-0198082491', 'Web Development',  'Oxford',          2012, 4, 4),
('Software Engineering',          'Roger S. Pressman',   '978-0078022128', 'Software Engineering', 'McGraw-Hill', 2014, 2, 2),
('Artificial Intelligence',       'Stuart Russell',      '978-0134610993', 'AI/ML',            'Pearson',         2020, 2, 2);
