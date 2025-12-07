# Complete Guide: GitHub & Azure Deployment

Follow these steps to safely push your project to GitHub and then deploy it to your Azure VM.

## Phase 1: Local Setup & GitHub

### Step 1: Secure Your Config
Before pushing to GitHub, we must ensure sensitive files (like your production password file) are NOT shared publicly.

1.  Open your project folder `C:\xampp\htdocs\Accounting_ERP` in VS Code or your editor.
2.  Create a new file named `.gitignore` (no name, just extension `.gitignore`).
3.  Paste the following content into it:
    ```text
    config/db_production.php
    project_deploy.zip
    .vscode
    ```
    *(This prevents these files from being uploaded to GitHub)*

### Step 2: Push to GitHub
1.  **Log in to GitHub.com** and create a **New Repository**.
    *   Name: `accounting-erp` (or similar).
    *   Choose **Public** or **Private**.
    *   **Do NOT** initialize with README/gitignore (we have them).
2.  Open your **Command Prompt** or **Terminal** in the project folder and run:

    ```bash
    # Initialize Git
    git init
    
    # Add files to staging
    git add .
    
    # Commit the changes
    git commit -m "Initial commit of Accounting ERP"
    
    # Rename branch to main
    git branch -M main
    
    # Link to your GitHub Repo (Replace YOUR_USERNAME with your actual GitHub username)
    git remote add origin https://github.com/YOUR_USERNAME/accounting-erp.git
    
    # Push the code
    git push -u origin main
    ```

---

## Phase 2: Deploy to Azure VM

### Step 3: Connect to Server
Open a **new** terminal window and connect to your VM:

```bash
ssh myVM@4.217.249.196
```
*(Password: `mero$azure12`)*

### Step 4: Install Software (LAMP + Git)
Run these commands on the server to install the web server, database, and git.

```bash
# Update System
sudo apt update

# Install Apache, PHP, MySQL, and Git
sudo apt install -y apache2 php libapache2-mod-php php-mysql unzip git

# Enable clean URLs (optional but recommended)
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### Step 5: Download Code from GitHub
Now we download the code directly to the server.

```bash
# Go to temporary folder
cd /home/myVM

# Clone your repository (Replace URL with your actual repo URL)
git clone https://github.com/YOUR_USERNAME/accounting-erp.git

# Move files to the web server directory
sudo rm -rf /var/www/html/*
sudo cp -r accounting-erp/* /var/www/html/

# Set Permissions so Apache can read files
sudo chown -R www-data:www-data /var/www/html/
sudo chmod -R 755 /var/www/html/
```

### Step 6: Configure LIVE Database
Since we "ignored" the production config file for security, we need to recreate it manually on the server.

1.  **Create the file:**
    ```bash
    sudo nano /var/www/html/config/db.php
    ```

2.  **Paste the Production Configuration:**
    (Copy this block, right-click in the terminal to paste)
    ```php
    <?php
    $host = 'localhost';
    $db_name = 'accounting_erp';
    $username = 'root';
    $password = 'password'; 
    $port = 3306;
    
    try {
        $dsn = "mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4";
        $pdo = new PDO($dsn, $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    } catch (PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
    
    if (session_status() === PHP_SESSION_NONE) session_start();
    ?>
    ```

3.  **Save and Exit:**
    *   Press `Ctrl + X`
    *   Press `Y` (for Yes)
    *   Press `Enter`

### Step 7: Setup Database Tables
Final step is to create the database and tables.

1.  **Login to MySQL:**
    ```bash
    sudo mysql -u root -p
    ```
    *(Password: `password`)*

2.  **Create DB and Import:**
    Inside the `mysql>` prompt, type:
    ```sql
    DROP DATABASE IF EXISTS accounting_erp;
    CREATE DATABASE accounting_erp;
    EXIT;
    ```

3.  **Import Tables:**
    Back in the normal terminal:
    ```bash
    sudo mysql -u root -p accounting_erp < /var/www/html/database.sql
    ```
    *(Password: `password`)*

---

## Done!
Visit **http://4.217.249.196/** in your browser.
