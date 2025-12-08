# Project Workflow & Architecture

This document visualizes the operational workflow of the College Accounting ERP using Mermaid diagrams and Figma-style visuals.

## 1. Visual User Journey
![Figma Style User Flow](accounting_erp_workflow_figma.png)

## 2. Textual Workflow
The typical path a user takes from login to generating reports.

```mermaid
graph TD
    A[Start] --> B{Has Account?};
    B -- No --> C[Register Page];
    B -- Yes --> D[Login Page];
    C --> D;
    D --> E[Dashboard];
    
    E --> F{Select Action};
    
    F -->|Manage Masters| G[Company / Groups / Ledgers];
    G --> G1[Create Ledger];
    G1 --> G2[Add Tax/Contact Info];
    G2 --> G3[Save to Database];
    
    F -->|Record Transaction| H[Vouchers];
    H --> H1[Select Voucher Type];
    H1 --> H2[Enter Dr/Cr Rows];
    H2 --> H3[Validate Entries (Dr=Cr)];
    H3 --> H4[Save Voucher];
    
    F -->|View Data| I[Reports];
    I --> I1[Ledger Statement];
    I --> I2[Trial Balance];
    I --> I3[Profit & Loss / BS];
    
    subgraph Database
        G3 -.-> DB[(MySQL)];
        H4 -.-> DB;
        DB -.-> I;
    end
```

## 3. Technical Data Flow
How data moves between the PHP Backend and the MySQL Database.

```mermaid
sequenceDiagram
    participant User
    participant Browser
    participant PHP_App
    participant MySQL_DB

    User->>Browser: Enters Login Credentials
    Browser->>PHP_App: POST /login.php
    PHP_App->>MySQL_DB: SELECT * FROM users
    MySQL_DB-->>PHP_App: Return User Data
    PHP_App-->>Browser: Session Started (Dashboard)

    User->>Browser: Enters Voucher (Payment)
    Browser->>PHP_App: POST /vouchers.php
    PHP_App->>PHP_App: Validate Data (Total Dr == Total Cr)
    
    rect rgb(200, 255, 200)
        PHP_App->>MySQL_DB: BEGIN TRANSACTION
        PHP_App->>MySQL_DB: INSERT INTO vouchers
        PHP_App->>MySQL_DB: INSERT INTO voucher_entries
        PHP_App->>MySQL_DB: COMMIT
    end
    
    MySQL_DB-->>PHP_App: Success
    PHP_App-->>Browser: Redirect to List
```

## 4. Financial Workflow (Double Entry Logic)
The core accounting logic implemented in the system.

```mermaid
graph LR
    Transaction(Transaction Occurs) --> Identify(Identify Accounts);
    Identify --> Classify{Classify};
    
    Classify -->|Asset/Expense| Rule1[Increase = Dr \n Decrease = Cr];
    Classify -->|Liability/Income| Rule2[Increase = Cr \n Decrease = Dr];
    
    Rule1 --> Entry[Voucher Entry];
    Rule2 --> Entry;
    
    Entry --> Validation{Total Dr == Total Cr?};
    Validation -- Yes --> Post[Post to Ledger];
    Validation -- No --> Error[Show Error];
    
    Post --> TrialBal[Trial Balance Update];
    TrialBal --> FinalAcc[Final Accounts];
```
