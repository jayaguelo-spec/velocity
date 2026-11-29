# Velocity Rides - Bike Rental CRUD System
**Final Project: Basic Web System (PHP CRUD)**

Velocity Rides is a sleek, modern, and responsive Bike Rental Web Application built with PHP, MySQL, CSS3, and JavaScript. It features an automated database installer, dynamic pricing calculator, live list filtering, and an admin management dashboard with full CRUD capabilities.

---

## 2.3 Security settings

The updated handout removed the student-number formulas. The project uses the same fixed values as every other student — no `D1`, `D2` or modulus is computed anywhere.

| Parameter | Value |
|---|---|
| Minimum username length | **6 characters** |
| Maximum username length | **20 characters** |
| Minimum password length | **8 characters** |
| Maximum length of each name field | **50 characters** |
| Failed log-ins before "Forgot Password?" appears | **2** |
| Lockout tier 1 (3 consecutive failures) | **15 seconds** |
| Lockout tier 2 (3 more failures) | **30 seconds** |
| Lockout tier 3 (3 more failures) | **60 seconds** |
| OTP expiry | **5 minutes** |
| Idle session timeout | **15 minutes** |
| IP block threshold | **10 failures in 10 minutes** (blocked for 10 minutes) |
| Security questions | The user picks **3 different questions** from the bank in section 5. |

All values above live in `php/seed.php` (`seed_params()`), so every page reads the same source.

---

## 🛠️ Technology Stack & Features

*   **Frontend**: Semantic HTML5, Vanilla CSS3 (custom HSL color palette, responsive design, glassmorphism, transitions), and Vanilla JavaScript.
*   **Backend**: PHP (Object-oriented PDO database connection, parameterized prepared statements).
*   **Database**: MySQL with foreign key cascading constraints.
*   **Interactivity (JavaScript)**:
    *   Dynamic cost calculations based on rental days in booking forms.
    *   Instant search and category filtering in the bike catalog.
    *   Form and date validation rules (prevents booking dates in the past or end dates before start dates).
    *   Asynchronous admin panel navigation tabs.

---

## 📂 Project Structure

```
velocity_rides/
│
├── config/
│   └── db.php                  # PDO database connection & Auto-installer
├── database/
│   └── schema.sql              # Database structure & Seed initial bike data
├── assets/
│   ├── css/
│   │   └── style.css           # Custom styles, transitions, & layouts
│   ├── js/
│   │   └── app.js              # Live filters, date limits, and calculators
│   └── images/
│       ├── mountain_bike.jpg   # Seeded bike image (generated)
│       ├── road_bike.jpg       # Seeded bike image (generated)
│       ├── electric_bike.jpg   # Seeded bike image (generated)
│       └── hybrid_bike.jpg     # Seeded bike image (generated)
├── api/
│   ├── book_bike.php           # Customer rental submission API
│   ├── manage_bike.php         # Admin Bike CRUD action scripts
│   └── manage_rental.php       # Admin Rental CRUD action scripts
├── index.php                   # Customer Catalogue & Booking Portal
├── admin.php                   # Administrative Dashboard
├── login.php                   # Sign-in page (progressive 3/6/9 lockout)
├── register.php                # Customer registration
├── logout.php                  # Session destroy handler
└── DOCUMENTATION.md            # Project description & usage guide
```

---

## ⚙️ Setup & Installation Instructions

To run this project locally, you will need a local PHP/MySQL server environment like **XAMPP**, **WAMP**, or **Laragon**.

1.  **Copy Project Folder**: Copy the entire `velocity_rides` directory into your server's web root directory (for XAMPP, this is `C:\xampp\htdocs\`).
2.  **Start Services**: Open the XAMPP Control Panel and start both **Apache** and **MySQL**.
3.  **Run Application**: Open your web browser and navigate to:
    ```
    http://localhost/velocity_rides/index.php
    ```
4.  **Database Auto-Setup**: 
    > [!NOTE]
    > You **do not** need to manually import the database! The system has an built-in **Auto-Installer** (`config/db.php`). Upon loading the homepage for the first time, it checks for the existence of `bikerental_db`. If missing, it automatically creates the database and runs `database/schema.sql` to generate the tables and populate seed data.

---

## 🔄 CRUD Walkthrough

The application implements full CRUD operations across two primary entities: **Bikes** and **Rentals**.

### 1. Bikes CRUD (Admin Dashboard)
*   **Create**: In `admin.php`, select **Manage Fleet** -> **Add Bike**. A form modal opens where you enter the model name, category (Mountain, Road, Electric, Hybrid), price per day, and features description. Adding the bike inserts a record with a default image matched to the category.
*   **Read**: Displays all bikes in a list grid with search/category filters on the homepage, and in a structured list table under **Manage Fleet** in the admin dashboard.
*   **Update**: Click the ✏️ icon on any bike row in the admin panel to populate the fields inside the modal. You can modify model details, pricing, and change status between *Available*, *Rented*, or *Maintenance*.
*   **Delete**: Click the 🗑️ icon on any bike row. After confirmation, the database deletes the bike. Due to `ON DELETE CASCADE` constraints, associated rental logs are also automatically cleaned.

### 2. Rentals CRUD
*   **Create**: Customers click **Rent Now** on an available bike card, which opens the booking modal. Submitting the form writes a rental record (`api/book_bike.php`) and updates the bike's status to *Rented*.
*   **Read**: Bookings are readable in the admin overview dashboard and under **Manage Bookings** in `admin.php`.
*   **Update**: Admin can change booking status:
    *   **Activate**: Set rental to *Active* when the bike is handed over to the customer.
    *   **Complete Return**: Set rental to *Completed* when returned. This **automatically** releases the associated bike status back to *Available*.
    *   **Cancel**: Set status to *Cancelled* and releases the bike back to *Available*.
*   **Delete**: Click the 🗑️ icon on a booking row. If it's deleted while *Pending* or *Active*, the system releases the bike back to *Available* automatically.

---

## 🛡️ Code Quality & Prepared Statements Example

All backend handlers validate inputs and use MySQL PDO parameterized prepared statements to guard against SQL Injection.

*Example from `api/book_bike.php`:*
```php
$insertStmt = $pdo->prepare("INSERT INTO rentals (bike_id, customer_name, customer_email, customer_phone, start_date, end_date, total_price, status) 
                             VALUES (:bike_id, :customer_name, :customer_email, :customer_phone, :start_date, :end_date, :total_price, 'Pending')");

$insertStmt->execute([
    ':bike_id' => $bike_id,
    ':customer_name' => $customer_name,
    ':customer_email' => $customer_email,
    ':customer_phone' => $customer_phone,
    ':start_date' => $start_date,
    ':end_date' => $end_date,
    ':total_price' => $total_price
]);
```
