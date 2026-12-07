# RetailHub – Retail Store Management & Shopping System

**RetailHub** is a full-stack retail e-commerce and store management web application built for a university Web Engineering course. It provides a responsive customer shopping storefront and a separate database-driven admin dashboard running locally on **XAMPP** using **PHP 8+**, **MySQL (PDO)**, **Bootstrap 5**, and **Chart.js**, with all pricing formatted in **Bangladeshi Taka (৳ BDT)**.

---

## 1. Objectives

- Deliver a realistic online retail storefront with search, category filtering, product details, wishlist, shopping cart, and **Cash on Delivery (COD)** checkout.
- Provide an administrative control panel for managing categories, products, image uploads, inventory alerts, customer records, orders, and business analytics.
- Enforce secure backend practices: PDO prepared statements, `password_hash()` / `password_verify()`, CSRF protection, `htmlspecialchars()` escaping, transactional stock updates, and role-based access control.

---

## 2. Technology Stack

- **Frontend:** HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons, JavaScript
- **Backend:** PHP 8+ (Procedural / modular includes, beginner-friendly structure)
- **Database:** MySQL / MariaDB via PDO (`utf8mb4`)
- **Analytics Charts:** Chart.js 4.4
- **Local Server Environment:** XAMPP (Apache + MySQL + phpMyAdmin)

---

## 3. Main Features & User Roles

### Customer Role (`customer`)
- Register a new account and sign in/out securely
- Update profile details (name, phone, delivery address) and change password
- Browse homepage featured/trending products and filter/search all products in `shop.php`
- View detailed product pages with live stock badges (`In Stock`, `Low Stock`, `Out of Stock`)
- Save favorite items to a database-backed **Wishlist** and move items to the cart
- Manage a database-backed **Shopping Cart** with server-side stock validation
- Place orders via **Cash on Delivery (COD)** with transactional stock deduction
- View personal order history and track order statuses (`Pending`, `Processing`, `Completed`, `Cancelled`)

### Admin Role (`admin`)
- Protected Admin Dashboard with 7 live KPI cards, Monthly Sales & Order Status charts, Recent Orders, Best-Selling Products, and Low-Stock / Out-of-Stock alert tables
- Full **Category Management** (create, edit, duplicate check, safe delete / product reassignment)
- Full **Product CRUD** (add, search/filter, paginate, edit, delete) with secure server-validated image uploads (`JPG`, `PNG`, `WebP`, `GIF`)
- **Inventory Management** with a low-stock threshold of **10 units** and inline stock quantity updates
- **Order Management** with search/date/status filters and transactional status transitions (cancelling a `Pending` or `Processing` order restores deducted stock **exactly once** using `orders.stock_deducted`)
- **Customer Directory** showing registered customers, order counts, and completed spend in `৳ BDT`
- **Sales & Business Analytics** (`admin/analytics.php`) with 6 interactive Chart.js charts (Completed orders only for revenue) and year filtering

---

## 4. Folder Structure

```text
RetailHub/
├── admin/
│   ├── add-product.php
│   ├── analytics.php
│   ├── categories.php
│   ├── customers.php
│   ├── dashboard.php
│   ├── edit-product.php
│   ├── inventory.php
│   ├── order-details.php
│   ├── orders.php
│   └── products.php
├── assets/
│   ├── css/
│   │   ├── admin.css
│   │   └── style.css
│   ├── images/
│   │   └── products/          # Local sample SVG product images & placeholder.svg
│   ├── js/
│   │   ├── admin.js
│   │   └── main.js
│   └── uploads/               # Admin-uploaded product images (JPG/PNG/WebP/GIF)
├── config/
│   ├── config.php             # Session security, BDT settings, dynamic BASE_URL
│   └── database.php           # PDO connection to retailhub_db
├── database/
│   └── retailhub_db.sql       # Complete schema + sample categories, products & orders
├── includes/
│   ├── admin-footer.php
│   ├── admin-header.php
│   ├── admin-sidebar.php
│   ├── analytics.php
│   ├── auth.php
│   ├── csrf.php
│   ├── flash.php
│   ├── footer.php
│   ├── functions.php
│   ├── header.php
│   ├── init.php
│   ├── navbar.php
│   └── product-card.php
├── cart.php
├── checkout.php
├── index.php
├── login.php
├── logout.php
├── my-orders.php
├── order-details.php
├── product-details.php
├── profile.php
├── register.php
├── shop.php
├── wishlist.php
└── README.md
```

---

## 5. XAMPP Installation & Setup Guide

### Step 1: Install XAMPP
1. Download XAMPP (PHP 8.0 or newer) from [https://www.apachefriends.org/](https://www.apachefriends.org/).
2. Run the installer and install to the default path (`C:\xampp` on Windows).

### Step 2: Place the Project Folder
1. Copy the entire `RetailHub` folder into XAMPP's `htdocs` directory:
   ```text
   C:\xampp\htdocs\RetailHub
   ```
   *(Make sure `index.php` is directly inside `C:\xampp\htdocs\RetailHub\index.php`, not nested twice.)*

### Step 3: Start Apache and MySQL
1. Open **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.
4. Wait until both modules turn green (`Running`).

### Step 4: Open phpMyAdmin & Import the Database
1. Open your browser and go to:
   ```text
   http://localhost/phpmyadmin/
   ```
2. Click **Import** in the top navigation bar (you do not even need to create the database manually because `retailhub_db.sql` runs `CREATE DATABASE IF NOT EXISTS retailhub_db`).
3. Click **Choose File** and select:
   ```text
   C:\xampp\htdocs\RetailHub\database\retailhub_db.sql
   ```
4. Scroll down and click **Import** (or **Go**).
5. Confirm that the `retailhub_db` database appears in the left sidebar with **8 tables**: `users`, `categories`, `products`, `wishlist`, `cart`, `cart_items`, `orders`, `order_items`.

### Step 5: Verify Database Connection Settings
Open `config/database.php` and verify it matches your XAMPP MySQL setup (default XAMPP settings require no changes):
```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'retailhub_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Step 6: Launch RetailHub in Your Browser
Visit:
```text
http://localhost/RetailHub/
```

---

## 6. Default Login Credentials (Demo Data)

The imported `database/retailhub_db.sql` includes sample categories (7), products (24), demo orders (8), and demo accounts:

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@retailhub.com` | `Admin@123` |
| **Demo Customer** | `customer@retailhub.com` | `Customer@123` |

*(Additional demo customer accounts in the seed data — `nusrat@example.com`, `tanvir@example.com`, `farhana@example.com` — also use `Customer@123`.)*

---

## 7. Manual Testing Guide for Evaluation

1. **Storefront & Catalog:**
   - Open `http://localhost/RetailHub/` and verify all prices display in **৳ BDT**, categories load from MySQL, and product images render cleanly.
   - Open `shop.php`, search by keyword (e.g., `Watch`), filter by category, and sort by BDT price.
2. **Customer Flow:**
   - Register a new customer on `register.php` or log in with `customer@retailhub.com` / `Customer@123`.
   - Save a product to **Wishlist** (`wishlist.php`) and click **Move to Cart**.
   - Adjust item quantities in `cart.php` and verify quantities cannot exceed available stock.
   - Complete **Cash on Delivery** checkout in `checkout.php`; verify the order appears in `my-orders.php` and product stock decreases in MySQL.
   - Update contact info or password in `profile.php`.
3. **Role-Based Access Control:**
   - While logged in as a customer, try visiting `http://localhost/RetailHub/admin/dashboard.php` — access is denied and redirected to `index.php`.
   - Try viewing another customer's order ID (`order-details.php?id=2` while signed in as `customer@retailhub.com`) — ownership verification blocks access.
4. **Admin Flow:**
   - Log out and sign in as `admin@retailhub.com` / `Admin@123`.
   - Inspect `admin/dashboard.php` KPIs, Low-Stock (`<= 10`) alerts, Out-of-Stock (`0`) alerts, and Chart.js charts.
   - Test adding/editing/deleting categories (`admin/categories.php`) and products with image uploads (`admin/add-product.php`, `admin/edit-product.php`).
   - Update a `Pending` order to `Cancelled` in `admin/orders.php` or `admin/order-details.php` and verify that deducted stock is restored **once** and repeated cancellation is blocked.
   - Mark a `Pending` or `Processing` order as `Completed` and confirm Total Sales (`৳ BDT`) and `admin/analytics.php` charts update accordingly.

---

## 8. Project Scope & Limitations

- **Payment Method:** Supports **Cash on Delivery (COD)** only; no third-party online payment gateways (e.g., bKash, SSLCommerz, Stripe) are integrated.
- **Email / SMS:** Order confirmations and password changes update the database and session directly without external SMTP/SMS gateway delivery.
- **Local Environment:** Designed specifically for local demonstration and evaluation on **XAMPP** (`localhost`).
