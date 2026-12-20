# SQL Proof to PHP Application Mapping (Group G05)

This document links every standalone SQL script (proof in phpMyAdmin / MySQL CLI) to the exact PHP implementation in the **Campus Equipment Loan Management System** web application.

---

## 1. Master Overview Table

| Task Requirement | Standalone SQL Proof | Connected PHP File(s) | Database Objects Involved |
| :--- | :--- | :--- | :--- |
| **DB Connection & Isolation** | `SET TRANSACTION ISOLATION LEVEL REPEATABLE READ` | `config/db.php` (`withRepeatableRead()`, lines 30–61) | `campus_loan_db` (`InnoDB`, `utf8mb4`) |
| **2(a) Schema, Constraints & Seed Data** | `sql/campus_loan_db.sql` | `docker-compose.yml` (auto-init mount) + all PHP pages | All 9 tables, PK/FK/UK/CHECK constraints, 7 triggers, 5 FK indexes |
| **2(a) CRUD — Borrowers & Subtypes** | `sql/script/02_crud_demo.sql` (`BORROWER`, `STUDENT`) | `borrowers.php` (`add`, `update`, `delete`, lines 11–69) | `BORROWER`, `STUDENT`, `STAFF`, `trg_borrower_before_upd`, `trg_student_before_ins`, `trg_staff_before_ins` |
| **2(a) CRUD — Equipment & Types** | `sql/script/02_crud_demo.sql` (`EQUIPMENT_TYPE`, `EQUIPMENT`) | `equipment.php` (`add`, `update`, `delete`, `add_type`, `update_type`, `delete_type`, lines 11–96) | `EQUIPMENT_TYPE`, `EQUIPMENT`, `chk_equipment_condition`, `chk_equipment_availability` |
| **2(a) CRUD — Officers** | `sql/script/02_crud_demo.sql` (`OFFICER`) | `officers.php` (`add`, `update`, `delete`, lines 11–43) | `OFFICER`, `uk_officer_email` |
| **2(a) Time-Variant History (`EntityName_Hist`)** | `sql/script/02_crud_demo.sql` (Sections 2 & 3 `EQUIPMENT_HIST` checks) | `equipment.php` (`UPDATE`/`DELETE` lines 24–53; history display lines 107–113) | `EQUIPMENT_HIST`, `trg_equipment_after_upd`, `trg_equipment_after_del` (`ON DELETE SET NULL`) |
| **2(b)(i) Registered Borrowers Summary** | `03_queries.sql` (Query 1) | `borrowers.php` (lines 74–93) | `BORROWER`, `STUDENT`, `STAFF`, `LOAN`, `LOAN_ITEM` |
| **2(b)(ii) Equipment Inventory & Duration** | `03_queries.sql` (Query 2) | `equipment.php` (lines 99–105) | `EQUIPMENT`, `EQUIPMENT_TYPE` |
| **2(b)(iii) All Loan Records & Separate Returns** | `03_queries.sql` (Query 3) | `loans.php` (list lines 106–115; separate return `return_item`, lines 60–90) | `LOAN`, `BORROWER`, `OFFICER`, `LOAN_ITEM`, `EQUIPMENT` |
| **2(b)(iv) Overdue Equipment & Days Overdue** | `03_queries.sql` (Query 4) | `reports.php` (lines 33–43; CSV export lines 5–23) | `LOAN_ITEM`, `LOAN`, `BORROWER`, `EQUIPMENT` |
| **2(b)(v) Quarterly & Annual Loan Reports** | `03_queries.sql` (Query 5) | `reports.php` (Quarterly lines 45–62; Annual lines 64–80) | `LOAN`, `BORROWER`, `LOAN_ITEM`, `EQUIPMENT`, `EQUIPMENT_TYPE` |
| **2(c)(i) Loan Transaction (`COMMIT` & `ROLLBACK`)** | `04_transactions_demo.sql` (Part 1) | `config/db.php` (`withRepeatableRead()`) + `loans.php` (`issue_loan`, lines 11–58) | `LOAN`, `LOAN_ITEM`, `EQUIPMENT`, `EQUIPMENT_TYPE`, `trg_loan_item_before_ins` |
| **2(c)(ii) Row-Level Locking (2 Sessions)** | `04_transactions_demo.sql` (Part 2) | `loans.php` (`SELECT ... FOR UPDATE`, lines 28–34; sorted `$equipIds` lines 22–23) + `config/db.php` (deadlock retry lines 48–52) | `EQUIPMENT`, `LOAN`, `LOAN_ITEM`, `trg_loan_item_before_ins`, `trg_loan_item_before_upd` |

---

## 2. Detailed Connection by Section

### Section 2(a): Database Implementation, CRUD & History (`01_campus_loan_db.sql` & `02_crud_demo.sql` ↔ PHP)
- **Schema & Auto-Init:** `sql/campus_loan_db.sql` creates `campus_loan_db`, all 9 tables, constraints, triggers, and seed rows. `docker-compose.yml` mounts `./sql:/docker-entrypoint-initdb.d`, so every fresh Docker run initializes the exact schema used by `config/db.php`.
- **Borrowers (`BORROWER` + `STUDENT`/`STAFF`):**
  - SQL proof inserts/updates/deletes `B999` across `BORROWER` and `STUDENT` (demonstrating `ON DELETE CASCADE`).
  - `borrowers.php` runs the same multi-table `INSERT`/`UPDATE`/`DELETE` inside `withRepeatableRead()` with `SELECT ... FOR UPDATE`.
- **Equipment & History (`EQUIPMENT`, `EQUIPMENT_TYPE`, `EQUIPMENT_HIST`):**
  - SQL proof updates and deletes `E999`, proving `trg_equipment_after_upd` and `trg_equipment_after_del` automatically insert previous values + `ChangedAt` into `EQUIPMENT_HIST` (with `EquipmentID = NULL` on delete via `ON DELETE SET NULL`).
  - `equipment.php` performs `UPDATE`/`DELETE` on `EQUIPMENT` under `FOR UPDATE` (blocking deletion if `'On Loan'`) and displays the live `EQUIPMENT_HIST` audit table at the bottom of the page.
- **Officers (`OFFICER`):**
  - SQL proof inserts/updates/deletes `OF999`.
  - `officers.php` mirrors all three operations inside `withRepeatableRead()` with `SELECT ... FOR UPDATE`.

### Section 2(b): Data Manipulation & Reports (`03_queries.sql` ↔ PHP)
1. **Query 1 (Borrowers grouped by type + loan/item counts):** Executed in `borrowers.php` (`LEFT JOIN STUDENT`, `STAFF`, `LOAN`, `LOAN_ITEM`, `GROUP BY` borrower, filterable by `All`/`Student`/`Staff`).
2. **Query 2 (Equipment condition, loan duration, availability):** Executed in `equipment.php` (`JOIN EQUIPMENT_TYPE` to display `StandardLoanDays`, `ConditionStatus`, and `AvailabilityStatus`).
3. **Query 3 (All loan records + separate item return):** Executed in `loans.php` (`JOIN BORROWER`, `OFFICER`, `LOAN_ITEM`, `EQUIPMENT`); each unreturned item row has its own inline `return_item` form so items in the same loan can be returned independently.
4. **Query 4 (Overdue items + days overdue):** Executed in `reports.php` using `WHERE li.ReturnDate IS NULL AND li.DueDate < CURDATE()` and `DATEDIFF(CURDATE(), li.DueDate) AS DaysOverdue` (plus one-click CSV export at `reports.php?export=overdue`).
5. **Query 5 (Quarterly & annual loan summaries):** Executed in `reports.php` inside a single read-only `REPEATABLE READ` snapshot (`withRepeatableRead(..., true)`) so the Overdue, Quarterly, and Annual tables always reflect one consistent point in time.

### Section 2(c): Transactions & Concurrency Control (`04_transactions_demo.sql` ↔ PHP)
- **Shared Transaction Wrapper (`config/db.php`):** `withRepeatableRead()` explicitly executes `SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ WRITE` (or `READ ONLY`), calls `beginTransaction()`, commits on success, rolls back on any `Throwable`, and retries transient InnoDB deadlocks (`SQLSTATE 40001` / MySQL error `1213`).
- **2(c)(i) `COMMIT` & `ROLLBACK` (`loans.php` → `issue_loan`):**
  - If all selected items are `'Available'`, `LOAN`, `LOAN_ITEM`, and `EQUIPMENT` (`'On Loan'`) are committed atomically.
  - If any selected item is unavailable (e.g., `'On Loan'` or `'Under Maintenance'`), an exception is thrown and `withRepeatableRead()` executes `rollBack()`, leaving zero partial rows in `LOAN` or `LOAN_ITEM`.
- **2(c)(ii) Pessimistic Row-Level Locking (`loans.php` → `issue_loan` & `return_item`):**
  - Selected `EquipmentID` values are deduplicated and sorted (`sort($equipIds, SORT_STRING)`) before locking to prevent circular deadlocks.
  - Each `EQUIPMENT` row is locked with `SELECT ... FOR UPDATE` before checking `AvailabilityStatus = 'Available'`, serializing concurrent officers requesting the same item.
  - `return_item` locks both `LOAN_ITEM` and `EQUIPMENT` with `FOR UPDATE` and verifies `ReturnDate IS NULL` to prevent duplicate returns.
  - Database triggers `trg_loan_item_before_ins` and `trg_loan_item_before_upd` provide a second layer of protection against double active loans even for direct SQL access.

---

## 3. Additional / Creativity Features in PHP & Docker

| Feature | Implementation File | Purpose |
| :--- | :--- | :--- |
| **Live KPI Dashboard & Overdue Alert** | `index.php` (lines 5–36) | Read-only `REPEATABLE READ` snapshot showing borrowers, available/total equipment, active loans, overdue banner, and recent transactions. |
| **Overdue CSV Export** | `reports.php` (lines 5–23) | Downloads `unimas_overdue_report.csv` directly from MySQL query output. |
| **Containerized Deployment** | `Dockerfile`, `docker-compose.yml` | One-command setup (`docker compose up -d`) bundling PHP 7.4/Apache, MySQL 8.0, phpMyAdmin, and automatic SQL initialization. |
| **Deadlock Prevention & Retry** | `config/db.php` (lines 48–52), `loans.php` (lines 22–23) | Sorted lock acquisition + automatic retry on MySQL error `1213`. |
