# E-Library Management System

A web-based E-Library Management System built with PHP and MySQL (XAMPP).

## Features

- **Authentication & Role Management**: Login system with predefined roles (`Administrator`, `Librarian`, `Staff`).
- **Dashboard & Analytics**: Live KPIs and library overview.
- **Catalog Management**: Full CRUD for Books, Book Copies, Authors, Genres, and Publishers.
- **Member Management**: Manage library members and borrowing activity.
- **Circulation (Loans & Returns)**: Issue loans with automatic due dates and atomic copy status updates.
- **Reports**: Overdue loans, active loans, and loan history reports.

## Tech Stack

- **Backend**: PHP (MySQLi)
- **Database**: MySQL / MariaDB (`elibrary`)
- **Frontend**: HTML, CSS (`style.css`)
- **Local Server**: XAMPP (Apache + MySQL)

## Setup Instructions

1. Place this folder inside your XAMPP `htdocs` directory (e.g., `C:\xampp\htdocs\praticalfolder`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) and import `elibrary.sql` to create the `elibrary` database and sample data.
4. Check database settings in `db.php` (defaults: host `localhost`, user `root`, password empty, database `elibrary`).
5. Open `http://localhost/praticalfolder/` in your browser.
