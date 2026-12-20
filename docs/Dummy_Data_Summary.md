# Dummy Data Summary (`sql/campus_loan_db.sql`)

**Database:** `campus_loan_db`  
**Source File:** [sql/campus_loan_db.sql](../sql/campus_loan_db.sql)

## Overview (Row Counts)

| # | Table | Row Count | Notes |
| :-: | :--- | :---: | :--- |
| 1 | `BORROWER` | 10 | `B001`–`B005` Students, `B006`–`B010` Staff |
| 2 | `STUDENT` | 5 | Disjoint subtype rows for `B001`–`B005` |
| 3 | `STAFF` | 5 | Disjoint subtype rows for `B006`–`B010` |
| 4 | `OFFICER` | 5 | `OF001`–`OF005` |
| 5 | `EQUIPMENT_TYPE` | 9 | `T001`, `T004`–`T011` (`T002`/`T003` removed as duplicates) |
| 6 | `EQUIPMENT` | 11 | 6 `Available`, 4 `On Loan`, 1 `Under Maintenance` |
| 7 | `EQUIPMENT_HIST` | 1 | Sample `UPDATE` audit log for `E005` |
| 8 | `LOAN` | 14 | 2 loans in `2025`, 12 loans in `2026` (`L001`–`L014`) |
| 9 | `LOAN_ITEM` | 18 | 14 returned, 4 active (2 overdue as of `2026-12-19`: `E005`, `E009`) |
| | **Total** | **78** | |

---

## 1. `BORROWER` (10 rows)

| BorrowerID | BorrowerName | BorrowerEmail | BorrowerPhone | BorrowerType |
| :--- | :--- | :--- | :--- | :--- |
| `B001` | Ravi Vikram | `ravi@gmail.com` | `0123456789` | Student |
| `B002` | Nur Aisyah | `aisyah@gmail.com` | `0134567890` | Student |
| `B003` | Daniel Lee | `daniel@gmail.com` | `0145678901` | Student |
| `B004` | Nadia Aminah | `nadia@gmail.com` | `0167890123` | Student |
| `B005` | Muhammad Amir | `amir@gmail.com` | `0178901234` | Student |
| `B006` | Peter Elwin | `peter@unimas.my` | `0122223333` | Staff |
| `B007` | Sarah Lim | `sarah@unimas.my` | `0133334444` | Staff |
| `B008` | David Wong | `david@unimas.my` | `0144445555` | Staff |
| `B009` | Farah Nadia | `farah@unimas.my` | `0166667777` | Staff |
| `B010` | Ahmad Zulfan | `ahmad@unimas.my` | `0177778888` | Staff |

---

## 2. `STUDENT` (5 rows)

| BorrowerID | Programme | StudyYear |
| :--- | :--- | :---: |
| `B001` | Software Engineering | 2 |
| `B002` | Civil Engineering | 3 |
| `B003` | Data Engineering | 2 |
| `B004` | Cognitive Science | 3 |
| `B005` | Doctor of Medicine | 4 |

---

## 3. `STAFF` (5 rows)

| BorrowerID | Department | OfficeExtension |
| :--- | :--- | :---: |
| `B006` | Faculty of Computer Science | `2101` |
| `B007` | Faculty of Engineering | `2102` |
| `B008` | Faculty of Applied Sciences | `2103` |
| `B009` | Faculty of Economics | `2104` |
| `B010` | Faculty of Medicine | `2105` |

---

## 4. `OFFICER` (5 rows)

| OfficerID | OfficerName | OfficerEmail |
| :--- | :--- | :--- |
| `OF001` | Alice Alisha | `alice@unimas.my` |
| `OF002` | Charles Smith | `charles@unimas.my` |
| `OF003` | Emily Tan | `emily@unimas.my` |
| `OF004` | Aziq Imran | `aziq@unimas.my` |
| `OF005` | Jessica Wendy | `jessica@unimas.my` |

---

## 5. `EQUIPMENT_TYPE` (9 rows)

| TypeID | TypeName | StandardLoanDays |
| :--- | :--- | :---: |
| `T001` | Laptop | 120 |
| `T004` | Tablet | 28 |
| `T005` | Projector | 28 |
| `T006` | Microphone | 7 |
| `T007` | Speaker | 7 |
| `T008` | Monitor | 14 |
| `T009` | Webcam | 7 |
| `T010` | Tripod | 14 |
| `T011` | Camera | 14 |

---

## 6. `EQUIPMENT` (11 rows)

| EquipmentID | SerialNumber | Model | ConditionStatus | AvailabilityStatus | TypeID |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `E001` | `SN001` | Asus Tuf-A15 | Good | Available | `T001` |
| `E002` | `SN002` | HP Victus-15 | Good | Available | `T001` |
| `E003` | `SN003` | Lenovo Loq-15 | Good | Available | `T001` |
| `E004` | `SN004` | Samsung Galaxy Tab S8 | Good | Available | `T004` |
| `E005` | `SN005` | Epson EB-X06 | Fair | On Loan | `T005` |
| `E006` | `SN006` | Shure SM58 | Good | Available | `T006` |
| `E007` | `SN007` | JBL PartyBox 110 | Good | Available | `T007` |
| `E008` | `SN008` | Dell P2422H | Good | Under Maintenance | `T008` |
| `E009` | `SN009` | Logitech C920 | Good | On Loan | `T009` |
| `E010` | `SN010` | Manfrotto Compact Action | Good | On Loan | `T010` |
| `E011` | `SN011` | Canon EOS 2000D | Good | On Loan | `T011` |

---

## 7. `EQUIPMENT_HIST` (1 row)

| HistID | EquipmentID | PrevSerialNumber | PrevModel | PrevConditionStatus | PrevAvailabilityStatus | PrevTypeID | ChangeType | ChangedAt |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `E005` | `SN005` | Epson EB-X06 | Good | Available | `T005` | `UPDATE` | `2026-12-17 13:23:33` |

---

## 8. `LOAN` (14 rows)

| LoanID | LoanDate | BorrowerID | OfficerID |
| :--- | :--- | :--- | :--- |
| `L001` | `2026-07-12` | `B001` | `OF001` |
| `L002` | `2026-07-26` | `B002` | `OF002` |
| `L003` | `2026-11-03` | `B002` | `OF003` |
| `L004` | `2026-11-04` | `B007` | `OF004` |
| `L005` | `2026-11-05` | `B003` | `OF005` |
| `L006` | `2026-09-01` | `B004` | `OF001` |
| `L007` | `2026-10-05` | `B008` | `OF002` |
| `L008` | `2026-09-10` | `B005` | `OF003` |
| `L009` | `2026-12-10` | `B009` | `OF004` |
| `L010` | `2026-12-14` | `B010` | `OF005` |
| `L011` | `2025-05-10` | `B001` | `OF001` |
| `L012` | `2025-10-15` | `B006` | `OF002` |
| `L013` | `2026-02-18` | `B003` | `OF003` |
| `L014` | `2026-12-01` | `B004` | `OF004` |

---

## 9. `LOAN_ITEM` (18 rows)

| LoanID | EquipmentID | DueDate | ReturnDate | ReturnCondition | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `L001` | `E001` | `2026-11-09` | `2026-08-24` | Good | Returned |
| `L001` | `E002` | `2026-11-09` | `2026-09-13` | Good | Returned |
| `L002` | `E003` | `2026-11-23` | `2026-08-19` | Good | Returned |
| `L003` | `E004` | `2026-12-01` | `2026-11-25` | Good | Returned |
| `L004` | `E005` | `2026-12-02` | `NULL` | `NULL` | Active (Overdue) |
| `L005` | `E006` | `2026-11-12` | `2026-11-10` | Good | Returned |
| `L006` | `E007` | `2026-09-08` | `2026-09-07` | Good | Returned |
| `L007` | `E008` | `2026-10-19` | `2026-10-15` | Good | Returned |
| `L008` | `E009` | `2026-09-17` | `2026-09-22` | Good | Returned (Late) |
| `L009` | `E010` | `2026-12-24` | `NULL` | `NULL` | Active |
| `L010` | `E006` | `2026-12-21` | `2026-12-16` | Good | Returned (Partial Return) |
| `L010` | `E011` | `2026-12-28` | `NULL` | `NULL` | Active (Partial Return) |
| `L011` | `E004` | `2025-06-07` | `2025-06-02` | Good | Returned |
| `L011` | `E006` | `2025-05-17` | `2025-05-16` | Good | Returned |
| `L012` | `E001` | `2026-02-12` | `2026-01-20` | Good | Returned |
| `L012` | `E009` | `2025-10-22` | `2025-10-21` | Good | Returned |
| `L013` | `E007` | `2026-02-25` | `2026-02-24` | Good | Returned |
| `L014` | `E009` | `2026-12-08` | `NULL` | `NULL` | Active (Overdue) |
