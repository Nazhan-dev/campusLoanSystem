-- ============================================
-- Member 2: Standalone CRUD & History Demo
-- Database: campus_loan_db
-- ============================================

USE `campus_loan_db`;

-- ============================================
-- 1. INSERT (CREATE)
-- ============================================

-- Add Equipment Type (parent of EQUIPMENT)
INSERT INTO `EQUIPMENT_TYPE` (`TypeID`, `TypeName`, `StandardLoanDays`)
VALUES ('T999', 'VR Headset', 7);

-- Add Equipment (child of EQUIPMENT_TYPE)
INSERT INTO `EQUIPMENT` (`EquipmentID`, `SerialNumber`, `Model`, `ConditionStatus`, `AvailabilityStatus`, `TypeID`)
VALUES ('E999', 'SN999', 'Meta Quest 3', 'Good', 'Available', 'T999');

-- Add Officer
INSERT INTO `OFFICER` (`OfficerID`, `OfficerName`, `OfficerEmail`)
VALUES ('OF999', 'Test Officer', 'test.officer@unimas.my');

-- Add Borrower + Student subtype (parent first, then subtype)
INSERT INTO `BORROWER` (`BorrowerID`, `BorrowerName`, `BorrowerEmail`, `BorrowerPhone`, `BorrowerType`)
VALUES ('B999', 'Test Student', 'test.student@siswa.unimas.my', '0199999999', 'Student');

INSERT INTO `STUDENT` (`BorrowerID`, `Programme`, `StudyYear`)
VALUES ('B999', 'Computer Science', 2);

-- Add Loan + Loan Item (parent LOAN first, then LOAN_ITEM)
INSERT INTO `LOAN` (`LoanID`, `LoanDate`, `BorrowerID`, `OfficerID`)
VALUES ('L999', '2026-12-19', 'B999', 'OF999');

INSERT INTO `LOAN_ITEM` (`LoanID`, `EquipmentID`, `DueDate`, `ReturnDate`, `ReturnCondition`)
VALUES ('L999', 'E999', '2026-12-26', NULL, NULL);

-- Verify inserted rows
SELECT * FROM `EQUIPMENT_TYPE` WHERE `TypeID` = 'T999';
SELECT * FROM `EQUIPMENT` WHERE `EquipmentID` = 'E999';
SELECT * FROM `BORROWER` WHERE `BorrowerID` = 'B999';
SELECT * FROM `LOAN_ITEM` WHERE `LoanID` = 'L999';

-- ============================================
-- 2. UPDATE & CHECK EQUIPMENT_HIST (AFTER UPDATE)
-- ============================================

-- Update Borrower & Student
UPDATE `BORROWER`
SET `BorrowerPhone` = '0188888888'
WHERE `BorrowerID` = 'B999';

UPDATE `STUDENT`
SET `StudyYear` = 3
WHERE `BorrowerID` = 'B999';

-- Update Officer & Equipment Type
UPDATE `OFFICER`
SET `OfficerName` = 'Updated Test Officer'
WHERE `OfficerID` = 'OF999';

UPDATE `EQUIPMENT_TYPE`
SET `StandardLoanDays` = 10
WHERE `TypeID` = 'T999';

-- Update Loan & Loan Item (mark returned in Fair condition)
UPDATE `LOAN`
SET `LoanDate` = '2026-12-18'
WHERE `LoanID` = 'L999';

UPDATE `LOAN_ITEM`
SET `ReturnDate` = '2026-12-20', `ReturnCondition` = 'Fair'
WHERE `LoanID` = 'L999' AND `EquipmentID` = 'E999';

-- Update Equipment (automatically fires trg_equipment_after_upd!)
UPDATE `EQUIPMENT`
SET `ConditionStatus` = 'Fair', `AvailabilityStatus` = 'Under Maintenance'
WHERE `EquipmentID` = 'E999';

-- Verify updated equipment and automatic history log
SELECT * FROM `EQUIPMENT` WHERE `EquipmentID` = 'E999';
SELECT * FROM `EQUIPMENT_HIST` ORDER BY `HistID` DESC LIMIT 5;

-- ============================================
-- 3. DELETE & CHECK EQUIPMENT_HIST (AFTER DELETE)
-- ============================================

-- 1. Delete Loan (ON DELETE CASCADE automatically deletes its LOAN_ITEM row!)
DELETE FROM `LOAN`
WHERE `LoanID` = 'L999';

-- 2. Delete Equipment (fires trg_equipment_after_del -> logs DELETE to EQUIPMENT_HIST)
--    Note: ON DELETE SET NULL keeps history logs alive with EquipmentID = NULL
DELETE FROM `EQUIPMENT`
WHERE `EquipmentID` = 'E999';

-- Verify DELETE was logged in EQUIPMENT_HIST (screenshot this!)
SELECT * FROM `EQUIPMENT_HIST` ORDER BY `HistID` DESC LIMIT 5;

-- 3. Delete remaining parent test rows
DELETE FROM `EQUIPMENT_TYPE`
WHERE `TypeID` = 'T999';

-- (ON DELETE CASCADE automatically deletes STUDENT row for B999!)
DELETE FROM `BORROWER`
WHERE `BorrowerID` = 'B999';

DELETE FROM `OFFICER`
WHERE `OfficerID` = 'OF999';

-- ============================================
-- 4. CLEANUP TEST HISTORY (Run AFTER taking screenshots)
-- ============================================
DELETE FROM `EQUIPMENT_HIST`
WHERE `PrevSerialNumber` = 'SN999';