-- Member 4: Nor Ridhwan bin Zainudin (108337)
-- COMMIT AND ROLLBACK DEMO (Terminal 1)
------------------------------------------------

--Check existing equpment loans before starting transaction
SELECT * FROM LOAN_ITEM ORDER BY LoanID, EquipmentID;

-- #1 Start transaction
START TRANSACTION;

-- #2 Insert values
INSERT INTO LOAN (LoanID, LoanDate, BorrowerID, OfficerID)
VALUES ('L015', '2026-12-20', 'B001', 'OF001');

INSERT INTO LOAN_ITEM (LoanID, EquipmentID, DueDate, ReturnDate, ReturnCondition)
VALUES ('L015', 'E001', '2026-12-27', NULL, NULL);

INSERT INTO LOAN_ITEM (LoanID, EquipmentID, DueDate, ReturnDate, ReturnCondition)
VALUES ('L015', 'E002', '2026-12-27', NULL, NULL);

-- #3 Permanently save the loan header and both equipment item rows
COMMIT;

-- #4 Verify L015 was saved properly
SELECT * FROM LOAN WHERE LoanID = 'L015';
SELECT * FROM LOAN_ITEM WHERE LoanID = 'L015';

-- #5 Undo L016 and its first LOAN_ITEM (E004) so no partial loan remains
ROLLBACK;

-- #6 Verify both LOAN and LOAN_ITEM for L016 were completely removed (0 rows returned)
SELECT * FROM LOAN WHERE LoanID = 'L016';
SELECT * FROM LOAN_ITEM WHERE LoanID = 'L016';



-- TWO SESSIONS DEMO (Terminal 1 & Terminal 2)
-- RUN IN TWO SEPARATE TERMINALS SIMULTANEOUSLY TO SEE THE EFFECT OF TRANSACTION ISOLATION LEVELS
-----------------------------------------------------------------------------------

-- #STEP 1 - TERMINAL 1: Lock E004 rows and check availability (do NOT commit yet)
START TRANSACTION;
SELECT * FROM LOAN_ITEM WHERE EquipmentID = 'E004' FOR UPDATE; -- Acquires exclusive row lock

-- #STEP 2 - TERMINAL 2: Attempt to lock the same E004 rows (will WAIT until Step 3 commits)
START TRANSACTION;
SELECT * FROM LOAN_ITEM WHERE EquipmentID = 'E004' FOR UPDATE; -- Blocked by Terminal 1 lock

-- #STEP 3 - TERMINAL 1: Issue E004 under Loan L018 and COMMIT (releases the lock)
INSERT INTO LOAN (LoanID, LoanDate, BorrowerID, OfficerID)
VALUES ('L018', '2026-12-20', 'B003', 'OF003');

INSERT INTO LOAN_ITEM (LoanID, EquipmentID, DueDate, ReturnDate, ReturnCondition)
VALUES ('L018', 'E004', '2026-12-27', NULL, NULL);

-- #STEP 4 - TERMINAL 1: Saves L018 and immediately unblocks Terminal 2
COMMIT; 

-- #STEP 5 - TERMINAL 2: After unblocking, Terminal 2 sees L018 is active -> reject
-- Cancels the second officer's request so no duplicate loan is created
ROLLBACK; 

-- #STEP 5 - VERIFICATION: Confirm E004 has only ONE active loan (L018)
SELECT * FROM LOAN_ITEM
WHERE EquipmentID = 'E004' AND ReturnDate IS NULL;