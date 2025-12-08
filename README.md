# College Accounting ERP

![Dashboard](https://github.com/bhola-dev58/accounting-erp/blob/main/assets/images/Screenshot%202025-12-08%20054321.png?raw=true)

A comprehensive, web-based Accounting ERP system designed for Colleges and Small Businesses. Built with **Core PHP**, **MySQL**, and **Bootstrap 5**, it offers a double-entry bookkeeping system similar to Tally ERP 9, featuring Ledger Management, Voucher Entries, and real-time Financial Reports.

---

## 🚀 Key Features

*   **Multi-Company Support**: Manage accounts for multiple organizations under a single user.
*   **Double-Entry Accounting**: Strict validation ensuring Total Debit equals Total Credit.
*   **Comprehensive Masters**: Create Account Groups and Ledgers with detailed tax/contact info.
*   **Voucher Management**: Support for Payment, Receipt, Contra, and Journal types.
*   **Financial Reports**: Instant Trial Balance, Profit & Loss, Balance Sheet, and Ledger Statements.
*   **Modern UI**: Responsive dashboard and forms built with Bootstrap 5.

---

## 📸 Screenshots

### Login & Security
Secure user authentication with bcrypt password hashing.

![Login Screen](https://github.com/bhola-dev58/accounting-erp/blob/main/assets/images/Screenshot%202025-12-08%20054202.png?raw=true)

### Master Data: Detailed Ledgers
Capture address, tax (GSTIN/PAN), and credit limits for every ledger.

![Ledger Form](https://github.com/bhola-dev58/accounting-erp/blob/main/assets/images/Screenshot%202025-12-08%20054403.png?raw=true)

### Transaction Entry: Vouchers
Dynamic grid interface for complex multi-line journal entries with validation.

![Voucher Entry](https://github.com/bhola-dev58/accounting-erp/blob/main/assets/images/Screenshot%202025-12-08%20054433.png?raw=true)

### Trial Balance
![Trial Balance](https://github.com/bhola-dev58/accounting-erp/blob/main/assets/images/Screenshot%202025-12-08%20054459.png?raw=true)

---

## 🛠️ Tech Stack

*   **Backend**: PHP (PDO for Database Interaction)
*   **Frontend**: HTML5, Bootstrap 5, Vanilla JS
*   **Database**: MySQL 8.0
*   **Server**: Apache (via XAMPP or LAMP)

---

## 📥 Installation (Local XAMPP)

1.  **Clone/Download**: Copy this folder to `C:\xampp\htdocs\Accounting_ERP`.
2.  **Database**:
    *   Open phpMyAdmin (`http://localhost/phpmyadmin`).
    *   Create a database named `accounting_erp`.
    *   Import `database.sql` to set up tables.
    *   (Optional) Import `dummy_data.sql` for sample data.
3.  **Config**: Ensure `config/db.php` matches your local MySQL settings (usually root with no password).
4.  **Run**: Visit `http://localhost/Accounting_ERP/`.

**Test Credentials:**
*   **User:** `testuser`
*   **Password:** `password123`
*(Note: If testing on a fresh install, please Register a new user).*

---

## ☁️ Deployment Guide (GitHub & Azure)

To deploy this project to an Azure Virtual Machine, follow this professional workflow.

### Phase 1: GitHub Setup
1.  **Secure Config**: Create a `.gitignore` file to hide sensitive passwords:
    ```text
    config/db_production.php
    .vscode
    ```
2.  **Push Code**:
    ```bash
    git init
    git commit -m "Initial commit"
    git remote add origin <your-repo-url>
    git push -u origin main
    ```

### Phase 2: Azure Server Setup
1.  **Connect**: `ssh myVM@<your-ip>`
2.  **Install LAMP**:
    ```bash
    sudo apt update
    sudo apt install apache2 php libapache2-mod-php php-mysql unzip git
    ```
3.  **Clone Code**:
    ```bash
    cd /var/www/html
    sudo git clone <your-repo-url> .
    ```
4.  **Configure Live DB**: Create `config/db.php` **manually** on the server with your secure Azure MySQL password.
5.  **Import DB**:
    ```bash
    sudo mysql -u root -p accounting_erp < database.sql
    ```

*For detailed step-by-step commands, please read [GITHUB_GUIDE.md](GITHUB_GUIDE.md).*

---

## 🔄 User Workflows

### 1. Initial Setup
*   **Register** a new admin account.
*   **Create Company**: Define your Financial Year (e.g., 1-Apr to 31-Mar).

### 2. Master Creation
*   **Groups**: Create sub-groups under Assets, Liabilities, Income, or Expenses.
*   **Ledgers**: Create accounts like "HDFC Bank", "Office Rent", "Consulting Income".
    *   *Tip: Add Opening Balances if migrating from another system.*

### 3. Recording Transactions
*   Navigate to **Vouchers**.
*   Select Type (Payment/Receipt/Journal).
*   Add **Dr** line for the receiving account (e.g., Rent).
*   Add **Cr** line for the giving account (e.g., Bank).
*   Ensure totals match and Save.

### 4. Viewing Reports
*   Go to **Reports > Trial Balance** to see a summary of all accounts.
*   Drill down into **Ledger Statement** to see individual transactions for any account.
