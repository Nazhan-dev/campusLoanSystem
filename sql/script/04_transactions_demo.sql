-- Member 4: Nor Ridhwan bin Zainudin (108337)
-- Part 2(c)(i): COMMIT AND ROLLBACK DEMO (Terminal 1)
-- -----------------------------------------------------------------


-- Check existing equipment loans before starting
SELECT * FROM LOAN_ITEM ORDER BY LoanID, EquipmentID;

-- 1A. COMMIT test (L015): both E001 and E002 are available
-- STEP 1: Start transaction 
START TRANSACTION;

-- STEP 2: Insert Values (L015 + E001 + E002)
INSERT INTO LOAN (LoanID, LoanDate, BorrowerID, OfficerID)
VALUES ('L015', '2026-12-20', 'B001', 'OF001');

INSERT INTO LOAN_ITEM (LoanID, EquipmentID, DueDate, ReturnDate, ReturnCondition)
VALUES ('L015', 'E001', '2026-12-27', NULL, NULL);

INSERT INTO LOAN_ITEM (LoanID, EquipmentID, DueDate, ReturnDate, ReturnCondition)
VALUES ('L015', 'E002', '2026-12-27', NULL, NULL);

-- STEP 3: Commit transaction (saves L015 and its LOAN_ITEM rows)
COMMIT;

-- Verify L015 was saved
SELECT * FROM LOAN WHERE LoanID = 'L015';
SELECT * FROM LOAN_ITEM WHERE LoanID = 'L015';


-- 1B. ROLLBACK test (L016): E004 is available, but E005 is already active (L004)
-- STEP 1: Start transaction
START TRANSACTION;

-- STEP 2: Insert Values (L016 + E004)
INSERT INTO LOAN (LoanID, LoanDate, BorrowerID, OfficerID)
VALUES ('L016', '2026-12-20', 'B002', 'OF002');

INSERT INTO LOAN_ITEM (LoanID, EquipmentID, DueDate, ReturnDate, ReturnCondition)
VALUES ('L016', 'E004', '2026-12-27', NULL, NULL);

-- Conflict check: E005 currently has ReturnDate IS NULL on L004, so this insert should be rejected
SELECT LoanID, EquipmentID, ReturnDate
FROM LOAN_ITEM
WHERE EquipmentID = 'E005' AND ReturnDate IS NULL;

-- Undo L016 and its first LOAN_ITEM (E004)
ROLLBACK;

-- Verify both tables return Empty set for L016
SELECT * FROM LOAN WHERE LoanID = 'L016';
SELECT * FROM LOAN_ITEM WHERE LoanID = 'L016';


-- Part 2(c)(ii): TWO-SESSION ROW-LEVEL LOCKING DEMO (L018)
-- Run in two independent Terminal 1 and Terminal 2
-- -----------------------------------------------------------------


-- STEP 1 (Terminal 1): Start transaction and lock E004 rows
START TRANSACTION;
SELECT * FROM LOAN_ITEM WHERE EquipmentID = 'E004' FOR UPDATE;

-- STEP 2 (Terminal 2): Attempt to lock E004 rows (waits until Terminal 1 commits)
START TRANSACTION;
SELECT * FROM LOAN_ITEM WHERE EquipmentID = 'E004' FOR UPDATE;

-- STEP 3 (Terminal 1): Insert L018 + E004 and COMMIT (releases lock; Terminal 2 unblocks)
INSERT INTO LOAN (LoanID, LoanDate, BorrowerID, OfficerID)
VALUES ('L018', '2026-12-20', 'B003', 'OF003');

INSERT INTO LOAN_ITEM (LoanID, EquipmentID, DueDate, ReturnDate, ReturnCondition)
VALUES ('L018', 'E004', '2026-12-27', NULL, NULL);
COMMIT;

-- STEP 4 (Terminal 2): After unblocking and seeing active L018, reject with ROLLBACK
ROLLBACK;

-- STEP 5 (Terminal 1): Verify E004 has only ONE active loan (L018)
SELECT * FROM LOAN_ITEM
WHERE EquipmentID = 'E004' AND ReturnDate IS NULL;
