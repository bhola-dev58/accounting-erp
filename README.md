# College Accounting ERP Project

A simple web-based Accounting ERP built with Core PHP and MySQL, similar to Tally.

## Tech Stack
- **Backend:** Core PHP (v7.4+)
- **Database:** MySQL
- **Frontend:** HTML, CSS, Bootstrap 5
- **Server:** Apache (XAMPP)

## Prerequisites
- XAMPP installed.
- MySQL Port: **3306** (Default).
- PID: **10284** (As noted in requirements, ensure no conflicts).

## Installation Guide

### 1. Setup Folder
- Copy the `Accounting_ERP` folder to `htdocs` in your XAMPP installation directory.
- Path: `C:\xampp\htdocs\Accounting_ERP`

### 2. Database Setup
1. Open **phpMyAdmin** (http://localhost/phpmyadmin).
2. Create a new database named `accounting_erp`.
3. Import the file `database.sql` located in the project root.
   - This will create all necessary tables.

### 3. Database Configuration
- Open `config/db.php` and verify credentials:
  ```php
  $host = 'localhost';
  $db_name = 'accounting_erp';
  $username = 'root';
  $password = ''; // Set if your MySQL has a password
  $port = 3306;
  ```

### 4. Running the Project
- Open your browser and go to:
  [http://localhost/Accounting_ERP/](http://localhost/Accounting_ERP/)

## How to Use

1. **Register**: Create a new user account.
2. **Login**: Use your credentials.
3. **Create Company**: Set up a company (Financial Year, Currency).
4. **Dashboard**: Visible after selecting a company.
5. **Masters**:
   - Go to **Masters > Account Groups** to view/manage groups (Predefined groups included).
   - Go to **Masters > Ledgers** to create ledgers (e.g., 'Cash', 'Office Expenses', 'Sales').
6. **Vouchers**:
   - Go to **Vouchers > Create Voucher**.
   - Enter Date, Narration, Type.
   - Add Debit/Credit rows. Total must match.
7. **Reports**:
   - View Trial Balance, Ledger Statements, P&L, and Balance Sheet.

## Sample Data
- Default Account Groups are created automatically when you create a new Company.
- You can manually create Ledgers and Vouchers to test.

## Project Structure
- `config/`: DB Connections.
- `includes/`: Header, footer, auth logic.
- `assets/`: CSS/JS.
- `*.php`: Key modules (index, companies, vouchers, reports).

## Developer Notes
- **Security:** Passwords are hashed using `password_hash()`.
- **Validation:** Double-entry system validation is enforced.
- **UI:** Responsive Bootstrap 5 layout.


## Test user
Username:testuser
password:password123
