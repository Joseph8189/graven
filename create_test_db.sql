-- ============================================================
-- Test database setup for xygbfpsg_loans
-- Creates the minimal tables needed to test the open-loans
-- popup feature, then inserts a test borrower with open loans.
-- ============================================================

USE xygbfpsg_loans;

-- ── borrowers ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS borrowers (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    fname       VARCHAR(100) NOT NULL,
    lname       VARCHAR(100) NOT NULL,
    email       VARCHAR(150),
    phone       VARCHAR(30),
    addrs1      TEXT,
    addrs2      TEXT,
    city        VARCHAR(100),
    state       VARCHAR(100),
    zip         VARCHAR(20),
    country     VARCHAR(100),
    id_number   VARCHAR(50),
    account     VARCHAR(50),
    balance     DECIMAL(15,2) DEFAULT 0.00,
    image       VARCHAR(255),
    date_added  DATETIME DEFAULT CURRENT_TIMESTAMP,
    status      VARCHAR(30) DEFAULT 'Active',
    passport    VARCHAR(50),
    date_of_birth DATE,
    employer    VARCHAR(150),
    member      VARCHAR(50),
    gender      VARCHAR(10),
    postal      VARCHAR(50)
) ENGINE=InnoDB;

-- ── loan_info ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS loan_info (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    borrower            INT NOT NULL,
    baccount            VARCHAR(50),
    amount              DECIMAL(15,2) DEFAULT 0.00,
    balance             DECIMAL(15,2) DEFAULT 0.00,
    status              VARCHAR(30) DEFAULT '',
    disbursement_status VARCHAR(30) DEFAULT '',
    gl_code             VARCHAR(30),
    date_created        DATETIME DEFAULT CURRENT_TIMESTAMP,
    modified_date       DATETIME,
    modified_by         INT,
    amount_to_pay       DECIMAL(15,2) DEFAULT 0.00,
    interest_value      DECIMAL(15,2) DEFAULT 0.00,
    payment_reference   VARCHAR(100),
    status_reason       VARCHAR(255)
) ENGINE=InnoDB;

-- ── payments ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS payments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    tid             VARCHAR(50),
    account         VARCHAR(50),
    balance         DECIMAL(15,2) DEFAULT 0.00,
    customer        INT,
    loan            DECIMAL(15,2) DEFAULT 0.00,
    pay_date        DATETIME,
    amount_to_pay   DECIMAL(15,2) DEFAULT 0.00,
    remarks         TEXT,
    payment_method  VARCHAR(10),
    reference       VARCHAR(100),
    tx_id           VARCHAR(30),
    gl_code         VARCHAR(30),
    status          VARCHAR(10) DEFAULT ''
) ENGINE=InnoDB;

-- ── pay_schedule ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS pay_schedule (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    get_id              INT,
    due_date            DATE,
    principal_due       DECIMAL(15,2) DEFAULT 0.00,
    interest            DECIMAL(15,2) DEFAULT 0.00,
    fees                DECIMAL(15,2) DEFAULT 0.00,
    penalty             DECIMAL(15,2) DEFAULT 0.00,
    balance             DECIMAL(15,2) DEFAULT 0.00,
    total_due           DECIMAL(15,2) DEFAULT 0.00,
    payment             DECIMAL(15,2) DEFAULT 0.00,
    principal_payment   DECIMAL(15,2) DEFAULT 0.00,
    interest_payment    DECIMAL(15,2) DEFAULT 0.00,
    fees_payment        DECIMAL(15,2) DEFAULT 0.00,
    penalty_payment     DECIMAL(15,2) DEFAULT 0.00,
    open_indicator      VARCHAR(5) DEFAULT 'O',
    payment_tx_id       VARCHAR(30)
) ENGINE=InnoDB;

-- ── loan_statuses ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS loan_statuses (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    status       VARCHAR(10),
    tid          INT,
    date_updated DATETIME,
    loan_id      INT,
    notes        VARCHAR(255)
) ENGINE=InnoDB;

-- ── bank_accounts ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS bank_accounts (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    accountNumber VARCHAR(50),
    accountName   VARCHAR(150),
    balance       DECIMAL(15,2) DEFAULT 0.00,
    gl_code       VARCHAR(30)
) ENGINE=InnoDB;

-- ── gl_codes ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS gl_codes (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    code    VARCHAR(30),
    name    VARCHAR(150),
    balance DECIMAL(15,2) DEFAULT 0.00
) ENGINE=InnoDB;

-- ── system_transactions ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS system_transactions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    date        DATETIME,
    account     VARCHAR(50),
    description VARCHAR(255),
    opening_bal DECIMAL(15,2),
    debit       DECIMAL(15,2),
    credit      DECIMAL(15,2),
    balance     DECIMAL(15,2),
    tid         VARCHAR(50),
    loan_id     VARCHAR(50),
    tx_id       VARCHAR(30)
) ENGINE=InnoDB;

-- ── journal_transactions ──────────────────────────────────────
CREATE TABLE IF NOT EXISTS journal_transactions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    date        DATETIME,
    gl_code     VARCHAR(30),
    description VARCHAR(255),
    opening_bal DECIMAL(15,2),
    debit       DECIMAL(15,2),
    credit      DECIMAL(15,2),
    balance     DECIMAL(15,2),
    tid         VARCHAR(50),
    tx_id       VARCHAR(30),
    col11       VARCHAR(50),
    col12       VARCHAR(50)
) ENGINE=InnoDB;

-- ── user ──────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS user (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(100),
    email    VARCHAR(150),
    password VARCHAR(255),
    branch   VARCHAR(50),
    role     VARCHAR(50)
) ENGINE=InnoDB;

-- ── systemset ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS systemset (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(150),
    currency VARCHAR(10),
    address  TEXT,
    image    VARCHAR(255),
    scoring  TINYINT DEFAULT 0
) ENGINE=InnoDB;

-- ── affordability_check ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS affordability_check (
    id INT AUTO_INCREMENT PRIMARY KEY
) ENGINE=InnoDB;

-- ── borrowers_salaries ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS borrowers_salaries (
    id                          INT AUTO_INCREMENT PRIMARY KEY,
    borrower                    INT,
    basic_pay                   DECIMAL(15,2) DEFAULT 0.00,
    additional_fixed_allowance  DECIMAL(15,2) DEFAULT 0.00,
    gross_pay                   DECIMAL(15,2) DEFAULT 0.00,
    statutory_deductions        DECIMAL(15,2) DEFAULT 0.00,
    net_pay                     DECIMAL(15,2) DEFAULT 0.00,
    loan_instalments            DECIMAL(15,2) DEFAULT 0.00,
    other_bank_loans            DECIMAL(15,2) DEFAULT 0.00,
    monthly_living_expenses     DECIMAL(15,2) DEFAULT 0.00,
    max_available               DECIMAL(15,2) DEFAULT 0.00
) ENGINE=InnoDB;

-- ── paymenterrors ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS paymenterrors (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    paymenterror TEXT
) ENGINE=InnoDB;

-- ── unknown_payments ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS unknown_payments (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    paidamt   DECIMAL(15,2),
    paidby    VARCHAR(150),
    paidon    DATETIME,
    msisdn    VARCHAR(30),
    reference VARCHAR(100),
    notes     TEXT,
    posted    TINYINT DEFAULT 0
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin user (password = 'admin' plain for local testing)
INSERT IGNORE INTO user (id, name, email, password, branch, role)
VALUES (1, 'Admin User', 'admin@grazuri.local', 'admin', '1', 'admin');

-- System settings
INSERT IGNORE INTO systemset (id, name, currency, address, image, scoring)
VALUES (1, 'Haven Grazuri', 'KES ', 'Nairobi, Kenya', '../assets/sysimages/limelogo.PNG', 0);

-- GL codes needed for payments
INSERT IGNORE INTO gl_codes (id, code, name, balance)
VALUES
    (1, '13006', 'Loan Receivables', 500000.00),
    (2, '40001', 'Interest Income',  0.00),
    (3, '40002', 'Fees Income',      0.00),
    (4, '99001', 'Loan Overpayments',0.00);

-- Bank account linked to GL 13006
INSERT IGNORE INTO bank_accounts (id, accountNumber, accountName, balance, gl_code)
VALUES (1, '1122', 'Cash / M-Pesa Collection', 500000.00, '13006');

-- ── TEST BORROWER: JOHN TEST (has 2 open loans) ──────────────
INSERT IGNORE INTO borrowers
    (id, fname, lname, email, phone, addrs1, city, state, country, account, balance, status)
VALUES
    (999, 'JOHN', 'TEST', 'john.test@example.com', '0712345678',
     '123 Test Street', 'Nairobi', 'Nairobi', 'KE',
     '013TEST999', 0.00, 'Active');

-- Loan 1 for JOHN TEST — KES 50,000, partially paid (KES 10,000 paid, KES 40,000 outstanding)
INSERT IGNORE INTO loan_info
    (id, borrower, baccount, amount, balance, status, gl_code, date_created)
VALUES
    (9991, 999, 'LN-TEST-9991', 50000.00, 40000.00, '', '13006', NOW() - INTERVAL 6 MONTH);

INSERT IGNORE INTO payments
    (tid, account, balance, customer, loan, pay_date, amount_to_pay, remarks, payment_method, reference, tx_id, gl_code)
VALUES
    ('TEST-TID', 'LN-TEST-9991', 40000.00, 999, 50000.00, NOW() - INTERVAL 5 MONTH,
     10000.00, 'Test partial payment', '01', 'TEST-REF-001', 'TXTEST001', '13006');

-- Schedule rows for Loan 1
INSERT IGNORE INTO pay_schedule
    (id, get_id, due_date, principal_due, interest, fees, penalty, balance, total_due, open_indicator)
VALUES
    (99911, 9991, CURDATE() - INTERVAL 5 MONTH, 4000.00, 500.00, 100.00, 0.00, 4600.00, 4600.00, 'C'),
    (99912, 9991, CURDATE() - INTERVAL 4 MONTH, 4000.00, 500.00, 100.00, 0.00, 4600.00, 4600.00, 'O'),
    (99913, 9991, CURDATE() - INTERVAL 3 MONTH, 4000.00, 500.00, 100.00, 0.00, 4600.00, 4600.00, 'O'),
    (99914, 9991, CURDATE() - INTERVAL 2 MONTH, 4000.00, 500.00, 100.00, 0.00, 4600.00, 4600.00, 'O'),
    (99915, 9991, CURDATE() - INTERVAL 1 MONTH, 4000.00, 500.00, 100.00, 0.00, 4600.00, 4600.00, 'O'),
    (99916, 9991, CURDATE(),                     4000.00, 500.00, 100.00, 0.00, 4600.00, 4600.00, 'O'),
    (99917, 9991, CURDATE() + INTERVAL 1 MONTH,  4000.00, 500.00, 100.00, 0.00, 4600.00, 4600.00, 'O'),
    (99918, 9991, CURDATE() + INTERVAL 2 MONTH,  4000.00, 500.00, 100.00, 0.00, 4600.00, 4600.00, 'O'),
    (99919, 9991, CURDATE() + INTERVAL 3 MONTH,  4000.00, 500.00, 100.00, 0.00, 4600.00, 4600.00, 'O');

-- Loan 2 for JOHN TEST — KES 30,000, nothing paid yet
INSERT IGNORE INTO loan_info
    (id, borrower, baccount, amount, balance, status, gl_code, date_created)
VALUES
    (9992, 999, 'LN-TEST-9992', 30000.00, 30000.00, '', '13006', NOW() - INTERVAL 2 MONTH);

-- Schedule rows for Loan 2
INSERT IGNORE INTO pay_schedule
    (id, get_id, due_date, principal_due, interest, fees, penalty, balance, total_due, open_indicator)
VALUES
    (99921, 9992, CURDATE() - INTERVAL 1 MONTH, 5000.00, 600.00, 150.00, 0.00, 5750.00, 5750.00, 'O'),
    (99922, 9992, CURDATE(),                     5000.00, 600.00, 150.00, 0.00, 5750.00, 5750.00, 'O'),
    (99923, 9992, CURDATE() + INTERVAL 1 MONTH,  5000.00, 600.00, 150.00, 0.00, 5750.00, 5750.00, 'O'),
    (99924, 9992, CURDATE() + INTERVAL 2 MONTH,  5000.00, 600.00, 150.00, 0.00, 5750.00, 5750.00, 'O'),
    (99925, 9992, CURDATE() + INTERVAL 3 MONTH,  5000.00, 600.00, 150.00, 0.00, 5750.00, 5750.00, 'O'),
    (99926, 9992, CURDATE() + INTERVAL 4 MONTH,  5000.00, 600.00, 150.00, 0.00, 5750.00, 5750.00, 'O');

-- ── CLEAN BORROWER: JANE CLEAN (no open loans — for contrast) ─
INSERT IGNORE INTO borrowers
    (id, fname, lname, email, phone, addrs1, city, state, country, account, balance, status)
VALUES
    (998, 'JANE', 'CLEAN', 'jane.clean@example.com', '0798765432',
     '456 Clean Avenue', 'Nairobi', 'Nairobi', 'KE',
     '013CLEAN998', 0.00, 'Active');

SELECT 'Database setup complete!' AS result;
SELECT CONCAT(fname, ' ', lname) AS borrower, id FROM borrowers WHERE id IN (998, 999);
SELECT id AS loan_id, baccount, amount, balance, status FROM loan_info WHERE id IN (9991, 9992);
