-- Dummy Data for College Accounting ERP
-- Import this AFTER database.sql if you want sample data.

USE accounting_erp;

-- 1. Create a Test User (Login: testuser / password123)
-- Hash for 'password123': $2y$10$S9.. (generated via PHP)
INSERT INTO users (username, password, full_name) VALUES 
('testuser', '$2y$10$SampleHashForPassword123..............', 'Test User');

SET @user_id = LAST_INSERT_ID();

-- 2. Create Company
INSERT INTO companies (user_id, company_name, address, financial_year_start, financial_year_end, currency_symbol) VALUES 
(@user_id, 'Global Tech Solutions', '123 Tech Park, Silicon Valley', '2024-04-01', '2025-03-31', '₹');

SET @company_id = LAST_INSERT_ID();

-- 3. Create Default Groups (Simulated subset as companies.php usually does this in PHP)
-- We assume groups are created via PHP logic or we manually insert IDs if we knew them.
-- Since Group IDs are auto-increment, and we just created a fresh DB, let's assume standard IDs or insert them.
-- To be safe, we insert Groups linked to this company manually here for SQL consistency.

INSERT INTO account_groups (company_id, group_name, category, is_predefined) VALUES 
(@company_id, 'Capital Account', 'Liability', 1),
(@company_id, 'Fixed Assets', 'Asset', 1),
(@company_id, 'Current Assets', 'Asset', 1),
(@company_id, 'Current Liabilities', 'Liability', 1),
(@company_id, 'Direct Income', 'Income', 1),
(@company_id, 'Direct Expenses', 'Expense', 1),
(@company_id, 'Indirect Income', 'Income', 1),
(@company_id, 'Indirect Expenses', 'Expense', 1),
(@company_id, 'Bank Accounts', 'Asset', 1),
(@company_id, 'Cash-in-hand', 'Asset', 1),
(@company_id, 'Sales Accounts', 'Income', 1),
(@company_id, 'Purchases Accounts', 'Expense', 1);

-- Get IDs for key groups
SET @g_capital = (SELECT id FROM account_groups WHERE company_id=@company_id AND group_name='Capital Account' LIMIT 1);
SET @g_bank    = (SELECT id FROM account_groups WHERE company_id=@company_id AND group_name='Bank Accounts' LIMIT 1);
SET @g_sales   = (SELECT id FROM account_groups WHERE company_id=@company_id AND group_name='Sales Accounts' LIMIT 1);
SET @g_exp     = (SELECT id FROM account_groups WHERE company_id=@company_id AND group_name='Indirect Expenses' LIMIT 1);

-- 4. Create Ledgers
INSERT INTO ledgers (company_id, group_id, ledger_name, opening_balance, opening_balance_type) VALUES 
(@company_id, @g_capital, 'Owner Capital', 1000000.00, 'Cr'),
(@company_id, @g_bank, 'HDFC Bank', 500000.00, 'Dr'),
(@company_id, @g_sales, 'Software Sales', 0.00, 'Cr'),
(@company_id, @g_exp, 'Office Rent', 0.00, 'Dr');

SET @l_capital = (SELECT id FROM ledgers WHERE company_id=@company_id AND ledger_name='Owner Capital' LIMIT 1);
SET @l_bank    = (SELECT id FROM ledgers WHERE company_id=@company_id AND ledger_name='HDFC Bank' LIMIT 1);
SET @l_sales   = (SELECT id FROM ledgers WHERE company_id=@company_id AND ledger_name='Software Sales' LIMIT 1);
SET @l_rent    = (SELECT id FROM ledgers WHERE company_id=@company_id AND ledger_name='Office Rent' LIMIT 1);

-- 5. Create Vouchers

-- A) Receipt: Capital introduced
INSERT INTO vouchers (company_id, voucher_type, voucher_number, voucher_date, narration) VALUES 
(@company_id, 'Receipt', '1', '2024-04-01', 'Additional Capital Introduced');
SET @v1 = LAST_INSERT_ID();
INSERT INTO voucher_entries (voucher_id, ledger_id, amount, type) VALUES 
(@v1, @l_bank, 100000.00, 'Dr'),
(@v1, @l_capital, 100000.00, 'Cr');

-- B) Payment: Rent Paid
INSERT INTO vouchers (company_id, voucher_type, voucher_number, voucher_date, narration) VALUES 
(@company_id, 'Payment', '2', '2024-04-05', 'Office Rent for April');
SET @v2 = LAST_INSERT_ID();
INSERT INTO voucher_entries (voucher_id, ledger_id, amount, type) VALUES 
(@v2, @l_rent, 15000.00, 'Dr'),
(@v2, @l_bank, 15000.00, 'Cr');

-- C) Sales
INSERT INTO vouchers (company_id, voucher_type, voucher_number, voucher_date, narration) VALUES 
(@company_id, 'Journal', '3', '2024-04-10', 'Consulting Fees Invoice #001');
SET @v3 = LAST_INSERT_ID();
INSERT INTO voucher_entries (voucher_id, ledger_id, amount, type) VALUES 
(@v3, @l_bank, 25000.00, 'Dr'), -- Assuming Cash/Bank sale
(@v3, @l_sales, 25000.00, 'Cr');
