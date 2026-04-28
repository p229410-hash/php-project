# Book Request Management System

A multi-role PHP + MySQL web application that integrates with the Google Books API.

---

## Requirements

- XAMPP or WAMP (PHP 8.0+, MySQL 5.7+, Apache)
- Internet connection (for Google Books API calls)

---

## Setup Instructions

### 1. Copy project files

Place the `book-request-system` folder inside your web root:

- **XAMPP:** `C:/xampp/htdocs/book-request-system`
- **WAMP:**  `C:/wamp64/www/book-request-system`

### 2. Import the database

1. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Click **Import** → choose `book_request_system.sql`
3. Click **Go**

This will create the database, all tables, and seed the admin accounts.

### 3. Configure database connection

Open `config/db.php` and update if needed:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'book_request_system');
define('DB_USER', 'root');
define('DB_PASS', '');       // WAMP default is blank; change if you set a password
```

### 4. Run the project

Open your browser and go to:

```
http://localhost/book-request-system/
```

---

## Default Login Credentials

| Role        | URL                                           | Username     | Password       |
|-------------|-----------------------------------------------|--------------|----------------|
| User        | `/user/login.php` (or `/`)                    | Register new | —              |
| Admin       | `/admin/login.php`                            | `admin`      | `admin123`     |
| Super Admin | `/superadmin/login.php`                       | `superadmin` | `superadmin123`|

---

## Features

- **User:** Register, login, browse books by category (Google Books API), submit requests, cancel pending requests, receive status notifications
- **Admin:** View-only dashboard with system statistics
- **Super Admin:** Manage all requests (edit status / delete), manage users (reset password / delete), manage admins (add / delete)

---

## API Rate Limit

Each user can call the Google Books API a maximum of **5 times per 24 hours**. After the limit, already-cached books for that category are shown from the database.

---

## Project Structure

```
book-request-system/
├── config/db.php
├── includes/header.php, footer.php, auth.php
├── user/register.php, login.php, dashboard.php, request_book.php, cancel_request.php
├── admin/login.php, dashboard.php
├── superadmin/login.php, dashboard.php, manage_requests.php, manage_users.php, manage_admins.php
├── api/fetch_books.php
├── index.php
├── logout.php
└── book_request_system.sql
```
