# 📚 LibraryMS — Library Management System

A complete, full-stack **Library Management System** built with PHP, MySQL, HTML, CSS, and Bootstrap 5. Designed as a BCA final-year project.

---

## 🚀 Features

### 👨‍💼 Admin Features
- Secure admin login & logout
- Admin dashboard with live statistics (total books, users, issued, overdue)
- Add, edit, and delete books
- Search and filter books by title, author, ISBN, category
- Issue books to registered users with due date
- View all issued books (with overdue highlights)
- Process book returns with automatic fine calculation (₹1/day)
- Approve or reject user book requests
- Manage users (activate/deactivate/delete)

### 👨‍🎓 User (Student/Member) Features
- Self-registration and login/logout
- Personal dashboard with borrowing stats
- Browse all books in a card grid
- Search books by title, author, ISBN
- Filter books by category
- Request a book (admin approves and issues)
- View currently issued books with due-date alerts
- Full borrow history with fine details
- View all request statuses (pending / approved / rejected)

---

## 🛠 Tech Stack

| Layer      | Technology                        |
|------------|-----------------------------------|
| Frontend   | HTML5, CSS3, JavaScript (ES6)     |
| Styling    | Bootstrap 5.3, Bootstrap Icons    |
| Fonts      | Google Fonts (Playfair Display, DM Sans) |
| Backend    | PHP 8.x (procedural + MySQLi)     |
| Database   | MySQL 5.7+ / MariaDB              |
| Server     | Apache (XAMPP / WAMP)             |

---

## 📁 Folder Structure

```
library-management/
│
├── admin/
│   ├── dashboard.php       ← Admin dashboard with stats
│   ├── books.php           ← View & delete books
│   ├── add_book.php        ← Add new book
│   ├── edit_book.php       ← Edit existing book
│   ├── issue_book.php      ← Issue book to user
│   ├── issued_list.php     ← View all issued books
│   ├── return_book.php     ← Process book returns
│   ├── requests.php        ← Manage user book requests
│   └── manage_users.php    ← View/manage registered users
│
├── user/
│   ├── dashboard.php       ← User dashboard
│   ├── books.php           ← Browse & request books
│   └── history.php         ← Borrow history & requests
│
├── config/
│   └── db.php              ← Database connection settings
│
├── includes/
│   ├── header.php          ← Common navbar HTML
│   ├── footer.php          ← Common footer + JS
│   └── auth.php            ← Session guards (requireAdmin, requireUser)
│
├── css/
│   └── style.css           ← Custom styles (warm academic theme)
│
├── js/
│   └── script.js           ← Client-side scripts
│
├── index.php               ← Landing page
├── login.php               ← Login (admin + user)
├── register.php            ← User self-registration
├── logout.php              ← Session destroy & redirect
├── database.sql            ← Full DB schema + sample data
└── README.md               ← This file
```

---

## 🗄 Database Setup

The database file `database.sql` contains:
- All table definitions (`users`, `books`, `issued_books`, `book_requests`)
- Default admin account
- 10 sample books

### Tables Overview

| Table           | Purpose                              |
|-----------------|--------------------------------------|
| `users`         | Admin and student accounts           |
| `books`         | Book catalog with availability count |
| `issued_books`  | Issue and return transaction records |
| `book_requests` | User requests (pending/approved/rejected) |

---

## ⚙️ How to Run in XAMPP (Step-by-Step)

### Step 1 — Install XAMPP
Download and install XAMPP from [https://www.apachefriends.org](https://www.apachefriends.org).

### Step 2 — Start Apache and MySQL
Open the **XAMPP Control Panel** and click **Start** for both:
- ✅ Apache
- ✅ MySQL

### Step 3 — Copy Project Files
Copy the `library-management` folder into:
```
C:\xampp\htdocs\library-management\
```
(on Linux/Mac: `/opt/lampp/htdocs/library-management/`)

### Step 4 — Create the Database
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **"New"** in the left sidebar
3. Create a database named: `library_db`
4. Click on `library_db` to select it
5. Click the **"Import"** tab
6. Click **"Choose File"** and select `library-management/database.sql`
7. Click **"Go"** to import

### Step 5 — Configure Database Connection *(if needed)*
Open `config/db.php` and verify/update these lines:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Your MySQL username
define('DB_PASS', '');           // Your MySQL password (blank by default in XAMPP)
define('DB_NAME', 'library_db');
```

### Step 6 — Open the Project
Open your browser and go to:
```
http://localhost/library-management/
```

---

## 🔐 Default Login Credentials

### Admin Account
| Field    | Value                 |
|----------|-----------------------|
| Email    | admin@library.com     |
| Password | admin123              |
| Role     | Administrator         |

### Test User Account
Register a new user at: `http://localhost/library-management/register.php`

---

## 📸 Pages Quick Reference

| URL                                          | Page                  |
|----------------------------------------------|-----------------------|
| `/`                                          | Landing page          |
| `/login.php`                                 | Login                 |
| `/register.php`                              | User registration     |
| `/admin/dashboard.php`                       | Admin dashboard       |
| `/admin/books.php`                           | Manage books          |
| `/admin/add_book.php`                        | Add book              |
| `/admin/issue_book.php`                      | Issue a book          |
| `/admin/issued_list.php`                     | View all issues       |
| `/admin/return_book.php`                     | Process return        |
| `/admin/requests.php`                        | Book requests         |
| `/admin/manage_users.php`                    | User management       |
| `/user/dashboard.php`                        | Student dashboard     |
| `/user/books.php`                            | Browse/request books  |
| `/user/history.php`                          | Borrow history        |

---

## 💡 Notes

- Passwords are hashed using `MD5` for simplicity (suitable for student projects).  
  For production use, replace with `password_hash()` / `password_verify()`.
- Fine rate is set to **₹1.00 per day** after the due date. Configurable in `js/script.js`.
- The project uses Bootstrap 5 and Google Fonts via CDN — internet connection required for full styling.

---

## 📝 License

This project is free to use for educational purposes.  
Built as a BCA Project — Library Management System.
