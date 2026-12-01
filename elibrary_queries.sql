-- ==============================================================================
-- E-LIBRARY MANAGEMENT SYSTEM - COMPLETE SQL DATABASE SCRIPT & QUERIES
-- Database Name: elibrary
-- Engine: InnoDB | Character Set: utf8mb4
-- ==============================================================================

CREATE DATABASE IF NOT EXISTS `elibrary` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `elibrary`;

-- ------------------------------------------------------------------------------
-- 1. TABLE STRUCTURES (DDL)
-- ------------------------------------------------------------------------------

-- Table: author
CREATE TABLE IF NOT EXISTS `author` (
  `AuthorID` INT(11) NOT NULL AUTO_INCREMENT,
  `AuthorName` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`AuthorID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table: genre
CREATE TABLE IF NOT EXISTS `genre` (
  `GenreID` INT(11) NOT NULL AUTO_INCREMENT,
  `GenreName` VARCHAR(50) NOT NULL UNIQUE,
  PRIMARY KEY (`GenreID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table: publisher
CREATE TABLE IF NOT EXISTS `publisher` (
  `PublisherID` INT(11) NOT NULL AUTO_INCREMENT,
  `PublisherName` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`PublisherID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table: book
CREATE TABLE IF NOT EXISTS `book` (
  `BookID` INT(11) NOT NULL AUTO_INCREMENT,
  `ISBN` VARCHAR(20) NOT NULL UNIQUE,
  `Title` VARCHAR(150) NOT NULL,
  `PublicationYear` YEAR(4) NOT NULL,
  `AuthorID` INT(11) NOT NULL,
  `GenreID` INT(11) NOT NULL,
  `PublisherID` INT(11) NOT NULL,
  PRIMARY KEY (`BookID`),
  KEY `AuthorID` (`AuthorID`),
  KEY `GenreID` (`GenreID`),
  KEY `PublisherID` (`PublisherID`),
  CONSTRAINT `book_fk_author` FOREIGN KEY (`AuthorID`) REFERENCES `author` (`AuthorID`),
  CONSTRAINT `book_fk_genre` FOREIGN KEY (`GenreID`) REFERENCES `genre` (`GenreID`),
  CONSTRAINT `book_fk_publisher` FOREIGN KEY (`PublisherID`) REFERENCES `publisher` (`PublisherID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table: book_copy
CREATE TABLE IF NOT EXISTS `book_copy` (
  `CopyID` INT(11) NOT NULL AUTO_INCREMENT,
  `BookID` INT(11) NOT NULL,
  `CopyStatus` ENUM('Available','Borrowed') NOT NULL DEFAULT 'Available',
  PRIMARY KEY (`CopyID`),
  KEY `BookID` (`BookID`),
  CONSTRAINT `copy_fk_book` FOREIGN KEY (`BookID`) REFERENCES `book` (`BookID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table: member
CREATE TABLE IF NOT EXISTS `member` (
  `MemberID` INT(11) NOT NULL AUTO_INCREMENT,
  `MemberName` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`MemberID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Table: loan
CREATE TABLE IF NOT EXISTS `loan` (
  `LoanID` INT(11) NOT NULL AUTO_INCREMENT,
  `CopyID` INT(11) NOT NULL,
  `MemberID` INT(11) NOT NULL,
  `BorrowDate` DATE NOT NULL,
  `DueDate` DATE NOT NULL,
  `ReturnDate` DATE DEFAULT NULL,
  PRIMARY KEY (`LoanID`),
  KEY `CopyID` (`CopyID`),
  KEY `MemberID` (`MemberID`),
  CONSTRAINT `loan_fk_copy` FOREIGN KEY (`CopyID`) REFERENCES `book_copy` (`CopyID`),
  CONSTRAINT `loan_fk_member` FOREIGN KEY (`MemberID`) REFERENCES `member` (`MemberID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------------------------
-- 2. SAMPLE DATA INSERTION (DML)
-- ------------------------------------------------------------------------------

-- Insert Authors
INSERT INTO `author` (`AuthorID`, `AuthorName`) VALUES
(1, 'Min Min'),
(2, 'Thu Thu'),
(3, 'Aye'),
(4, 'Tun Aye'),
(5, 'Win Win');

-- Insert Genres
INSERT INTO `genre` (`GenreID`, `GenreName`) VALUES
(1, 'Computer Science'),
(2, 'Data Structures'),
(3, 'Database Systems'),
(4, 'Artificial Intelligence'),
(5, 'Software Engineering'),
(6, 'Literature & Fiction'),
(7, 'Computer Networks'),
(8, 'Operating Systems');

-- Insert Publishers
INSERT INTO `publisher` (`PublisherID`, `PublisherName`) VALUES
(1, 'McGraw-Hill Education'),
(2, 'Prentice Hall'),
(3, 'MIT Press'),
(4, 'Pearson Education'),
(5, 'O''Reilly Media'),
(6, 'Addison-Wesley');

-- Insert Members
INSERT INTO `member` (`MemberID`, `MemberName`) VALUES
(1, 'Min Min'),
(2, 'Thu Thu'),
(3, 'Aye'),
(4, 'Tun Aye'),
(5, 'Win Win'),
(6, 'Khin Khin');

-- Insert 10 Books
INSERT INTO `book` (`BookID`, `ISBN`, `Title`, `PublicationYear`, `AuthorID`, `GenreID`, `PublisherID`) VALUES
(1, '978-0078022159', 'Database System Concepts', 2019, 1, 3, 1),
(2, '978-0132350884', 'Clean Code: A Handbook of Agile Software', 2008, 2, 5, 2),
(3, '978-0134610993', 'Artificial Intelligence: A Modern Approach', 2020, 3, 4, 4),
(4, '978-0262033848', 'Introduction to Algorithms', 2009, 4, 2, 3),
(5, '978-0201633610', 'Refactoring: Improving the Design of Existing Code', 2018, 5, 5, 6),
(6, '978-0201896831', 'The Art of Computer Programming', 2011, 4, 1, 6),
(7, '978-0133591620', 'Modern Operating Systems', 2014, 1, 8, 4),
(8, '978-0132126953', 'Computer Networks', 2011, 2, 7, 4),
(9, '978-0131103627', 'The C Programming Language', 1988, 3, 1, 2),
(10, '978-0321125217', 'Domain-Driven Design: Tackling Complexity in Software', 2003, 5, 5, 6);

-- Insert Book Physical Copies
INSERT INTO `book_copy` (`CopyID`, `BookID`, `CopyStatus`) VALUES
(1, 1, 'Borrowed'),
(2, 1, 'Borrowed'),
(3, 1, 'Available'),
(4, 1, 'Available'),
(5, 2, 'Available'),
(6, 2, 'Available'),
(7, 2, 'Available'),
(8, 3, 'Available'),
(9, 3, 'Available'),
(10, 3, 'Available'),
(11, 4, 'Available'),
(12, 4, 'Available'),
(13, 4, 'Available'),
(14, 4, 'Available'),
(15, 4, 'Available'),
(16, 5, 'Available'),
(17, 5, 'Available'),
(18, 5, 'Available'),
(19, 6, 'Available'),
(20, 6, 'Available'),
(21, 7, 'Available'),
(22, 7, 'Available'),
(23, 7, 'Available'),
(24, 7, 'Available'),
(25, 8, 'Available'),
(26, 8, 'Available'),
(27, 8, 'Available'),
(28, 9, 'Available'),
(29, 9, 'Available'),
(30, 9, 'Available'),
(31, 10, 'Available'),
(32, 10, 'Available'),
(33, 10, 'Available');

-- Insert Circulation Loans
INSERT INTO `loan` (`LoanID`, `CopyID`, `MemberID`, `BorrowDate`, `DueDate`, `ReturnDate`) VALUES
(1, 1, 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 6 DAY), NULL),
(2, 2, 2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), DATE_ADD(CURDATE(), INTERVAL 9 DAY), NULL),
(3, 5, 3, DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_SUB(CURDATE(), INTERVAL 16 DAY), DATE_SUB(CURDATE(), INTERVAL 18 DAY));


-- ==============================================================================
-- 3. APPLICATION QUERIES USED IN SYSTEM PAGES
-- ==============================================================================

-- ------------------------------------------------------------------------------
-- A. DASHBOARD QUERIES (dashboard.php)
-- ------------------------------------------------------------------------------
-- 1. Total Books Count
SELECT COUNT(*) AS TotalBooks FROM book;

-- 2. Total Book Copies Count
SELECT COUNT(*) AS TotalCopies FROM book_copy;

-- 3. Total Registered Members Count
SELECT COUNT(*) AS TotalMembers FROM member;

-- 4. Active Loans Count (Currently with borrowers)
SELECT COUNT(*) AS ActiveLoans FROM loan WHERE ReturnDate IS NULL;

-- 5. Available Copies Count (Ready on shelves)
SELECT COUNT(*) AS AvailableCopies FROM book_copy WHERE CopyStatus = 'Available';

-- 6. Overdue Loans Count (Past due date & unreturned)
SELECT COUNT(*) AS OverdueLoans FROM loan WHERE ReturnDate IS NULL AND DueDate < CURDATE();

-- 7. Recent Loan Activity
SELECT 
    l.LoanID, 
    l.BorrowDate, 
    l.DueDate, 
    l.ReturnDate,
    bc.CopyID,
    b.Title AS BookTitle,
    b.ISBN,
    m.MemberName,
    DATEDIFF(CURDATE(), l.DueDate) AS DaysOverdue
FROM loan l
JOIN book_copy bc ON l.CopyID = bc.CopyID
JOIN book b ON bc.BookID = b.BookID
JOIN member m ON l.MemberID = m.MemberID
ORDER BY (l.ReturnDate IS NULL) DESC, l.BorrowDate DESC
LIMIT 5;

-- 8. Popular / Most Borrowed Books Ranking
SELECT 
    b.BookID, 
    b.Title, 
    b.ISBN, 
    a.AuthorName, 
    COUNT(l.LoanID) AS LoanCount
FROM book b
JOIN author a ON b.AuthorID = a.AuthorID
LEFT JOIN book_copy bc ON b.BookID = bc.BookID
LEFT JOIN loan l ON bc.CopyID = l.CopyID
GROUP BY b.BookID
ORDER BY LoanCount DESC, b.Title ASC
LIMIT 5;

-- 9. Books Distribution by Genre
SELECT 
    g.GenreName, 
    COUNT(b.BookID) AS BookCount,
    (COUNT(b.BookID) * 100.0 / NULLIF((SELECT COUNT(*) FROM book), 0)) AS Percentage
FROM genre g
LEFT JOIN book b ON g.GenreID = b.GenreID
GROUP BY g.GenreID
ORDER BY BookCount DESC, g.GenreName ASC;

-- ------------------------------------------------------------------------------
-- B. BOOKS CATALOG & INVENTORY QUERIES (books.php, book_view.php, add_book.php)
-- ------------------------------------------------------------------------------
-- Search, Filter & List Books with Copies Calculation
SELECT 
    b.BookID, 
    b.ISBN, 
    b.Title, 
    b.PublicationYear,
    a.AuthorName,
    g.GenreName,
    p.PublisherName,
    COUNT(bc.CopyID) AS TotalCopies,
    SUM(CASE WHEN bc.CopyStatus = 'Available' THEN 1 ELSE 0 END) AS AvailableCopies
FROM book b
JOIN author a ON b.AuthorID = a.AuthorID
JOIN genre g ON b.GenreID = g.GenreID
JOIN publisher p ON b.PublisherID = p.PublisherID
LEFT JOIN book_copy bc ON b.BookID = bc.BookID
WHERE 1=1
  AND (b.Title LIKE '%database%' OR b.ISBN LIKE '%database%' OR a.AuthorName LIKE '%database%')
GROUP BY b.BookID 
ORDER BY b.Title ASC;

-- Single Book Full Specification Details
SELECT 
    b.*, 
    a.AuthorName, 
    g.GenreName, 
    p.PublisherName
FROM book b
JOIN author a ON b.AuthorID = a.AuthorID
JOIN genre g ON b.GenreID = g.GenreID
JOIN publisher p ON b.PublisherID = p.PublisherID
WHERE b.BookID = 1;

-- List All Physical Copies For a Specific Book
SELECT * FROM book_copy WHERE BookID = 1 ORDER BY CopyID ASC;

-- Insert New Book
INSERT INTO book (ISBN, Title, PublicationYear, AuthorID, GenreID, PublisherID) 
VALUES ('978-0131103627', 'The C Programming Language', 1988, 3, 1, 2);

-- Insert Physical Copy for Book
INSERT INTO book_copy (BookID, CopyStatus) VALUES (1, 'Available');

-- Update Book Information
UPDATE book 
SET ISBN = '978-0078022159', Title = 'Database System Concepts (Updated)', PublicationYear = 2020, AuthorID = 1, GenreID = 3, PublisherID = 1 
WHERE BookID = 1;

-- ------------------------------------------------------------------------------
-- C. CIRCULATION: BORROW & RETURN OPERATIONS (loans.php)
-- ------------------------------------------------------------------------------
-- 1. Check Available Copies for Borrowing Dropdown
SELECT bc.CopyID, b.Title, b.ISBN, a.AuthorName
FROM book_copy bc
JOIN book b ON bc.BookID = b.BookID
JOIN author a ON b.AuthorID = a.AuthorID
WHERE bc.CopyStatus = 'Available'
ORDER BY b.Title ASC;

-- 2. Issue a New Loan (Transaction Step 1: Insert Loan record)
INSERT INTO loan (CopyID, MemberID, BorrowDate, DueDate, ReturnDate) 
VALUES (3, 1, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY), NULL);

-- 3. Issue a New Loan (Transaction Step 2: Mark Copy as Borrowed)
UPDATE book_copy SET CopyStatus = 'Borrowed' WHERE CopyID = 3;

-- 4. Process Return (Transaction Step 1: Update Return Date)
UPDATE loan SET ReturnDate = CURDATE() WHERE LoanID = 1;

-- 5. Process Return (Transaction Step 2: Mark Copy as Available)
UPDATE book_copy SET CopyStatus = 'Available' WHERE CopyID = 1;

-- 6. List Active Loans with Days Overdue
SELECT 
    l.LoanID, l.BorrowDate, l.DueDate,
    bc.CopyID, b.Title, b.ISBN,
    m.MemberID, m.MemberName,
    DATEDIFF(CURDATE(), l.DueDate) AS DaysOverdue
FROM loan l
JOIN book_copy bc ON l.CopyID = bc.CopyID
JOIN book b ON bc.BookID = b.BookID
JOIN member m ON l.MemberID = m.MemberID
WHERE l.ReturnDate IS NULL
ORDER BY l.DueDate ASC;

-- ------------------------------------------------------------------------------
-- D. REPORT QUERIES (reports.php)
-- ------------------------------------------------------------------------------
-- 1. Overdue Loans Report
SELECT 
    l.LoanID, l.BorrowDate, l.DueDate,
    bc.CopyID, b.Title, b.ISBN,
    m.MemberID, m.MemberName,
    DATEDIFF(CURDATE(), l.DueDate) AS DaysOverdue
FROM loan l
JOIN book_copy bc ON l.CopyID = bc.CopyID
JOIN book b ON bc.BookID = b.BookID
JOIN member m ON l.MemberID = m.MemberID
WHERE l.ReturnDate IS NULL AND l.DueDate < CURDATE()
ORDER BY DaysOverdue DESC;

-- 2. All Available Copies Report
SELECT 
    bc.CopyID, b.BookID, b.Title, b.ISBN, b.PublicationYear,
    a.AuthorName, g.GenreName, p.PublisherName
FROM book_copy bc
JOIN book b ON bc.BookID = b.BookID
JOIN author a ON b.AuthorID = a.AuthorID
JOIN genre g ON b.GenreID = g.GenreID
JOIN publisher p ON b.PublisherID = p.PublisherID
WHERE bc.CopyStatus = 'Available'
ORDER BY b.Title ASC, bc.CopyID ASC;

-- 3. Full Borrowing History Log
SELECT 
    l.LoanID, l.BorrowDate, l.DueDate, l.ReturnDate,
    bc.CopyID, b.Title, b.ISBN,
    m.MemberName
FROM loan l
JOIN book_copy bc ON l.CopyID = bc.CopyID
JOIN book b ON bc.BookID = b.BookID
JOIN member m ON l.MemberID = m.MemberID
ORDER BY l.BorrowDate DESC;

-- ------------------------------------------------------------------------------
-- E. MEMBERS, AUTHORS, GENRES & PUBLISHERS MANAGEMENT
-- ------------------------------------------------------------------------------
-- Members with Active Loans Count
SELECT 
    m.MemberID, 
    m.MemberName,
    SUM(CASE WHEN l.ReturnDate IS NULL AND l.LoanID IS NOT NULL THEN 1 ELSE 0 END) AS ActiveLoans,
    COUNT(l.LoanID) AS TotalLoans
FROM member m
LEFT JOIN loan l ON m.MemberID = l.MemberID
GROUP BY m.MemberID 
ORDER BY m.MemberName ASC;

-- Authors with Book Count
SELECT a.AuthorID, a.AuthorName, COUNT(b.BookID) AS BookCount
FROM author a
LEFT JOIN book b ON a.AuthorID = b.AuthorID
GROUP BY a.AuthorID 
ORDER BY a.AuthorName ASC;

-- Genres with Book Count
SELECT g.GenreID, g.GenreName, COUNT(b.BookID) AS BookCount
FROM genre g
LEFT JOIN book b ON g.GenreID = b.GenreID
GROUP BY g.GenreID 
ORDER BY g.GenreName ASC;

-- Publishers with Book Count
SELECT p.PublisherID, p.PublisherName, COUNT(b.BookID) AS BookCount
FROM publisher p
LEFT JOIN book b ON p.PublisherID = b.PublisherID
GROUP BY p.PublisherID 
ORDER BY p.PublisherName ASC;
