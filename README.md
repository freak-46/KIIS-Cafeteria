# KIIS Cafeteria (KIIS Express)

A web-based cafeteria pre-ordering and pickup time-slot system designed to reduce lunch break queues at my university.

## Current Status (~80% Complete)
- [x] Student menu browsing, cart, checkout, and time-slot selection
- [x] Order tracking (`my_order.php`), order history, and token generation
- [x] Staff/admin dashboard for menu management (`insert_menu.php`, `remove_menu.php`, `add_cat.php`)
- [ ] Final input validation and edge-case testing (In Progress)

## Tech Stack
- **Frontend:** HTML, Tailwind CSS (`src/output.css`), JavaScript
- **Backend:** PHP (flat structure to keep local routing simple during development)
- **Database:** MySQL (managed with phpMyAdmin / XAMPP)

## Key Files Overview
Since files are currently kept in the root directory, here is how they are grouped by role:
- **Setup & Auth:** `db.php`, `auth_check.php`, `login.php`, `logout.php`
- **Customer Pages:** `index.php`, `menu.php`, `cart.php`, `checkout.php`, `slot.php`, `my_order.php`, `order_history.php`, `payment_methods.php`, `token.php`
- **Admin / Staff:** `dashboard.php`, `staff.php`, `add_cat.php`, `insert_menu.php`, `remove_menu.php`
- **Actions:** `update_cart.php`, `process_menu.php`, `generate_slot.php`

## How to Run Locally (XAMPP)
1. Clone this repository into your `xampp/htdocs/` folder.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin**, create a new database, and import the `.sql` schema from the `database/` folder *(using dummy/test data only)*.
4. Verify your local database credentials in `db.php`.
5. Open `http://localhost/cafeteria/` in your browser.