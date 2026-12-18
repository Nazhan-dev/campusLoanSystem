-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: campus_loan_db
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

CREATE DATABASE IF NOT EXISTS `campus_loan_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `campus_loan_db`;

--
-- Table structure for table `BORROWER`
--

DROP TABLE IF EXISTS `BORROWER`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `BORROWER` (
  `BorrowerID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `BorrowerName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `BorrowerEmail` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `BorrowerPhone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `BorrowerType` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`BorrowerID`),
  UNIQUE KEY `uk_borrower_email` (`BorrowerEmail`),
  CONSTRAINT `chk_borrower_type` CHECK ((`BorrowerType` in (_utf8mb4'Student',_utf8mb4'Staff')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `BORROWER`
--

LOCK TABLES `BORROWER` WRITE;
/*!40000 ALTER TABLE `BORROWER` DISABLE KEYS */;
INSERT INTO `BORROWER` VALUES ('B001','Ravi Vikram','ravi@gmail.com','0123456789','Student'),('B002','Nur Aisyah','aisyah@gmail.com','0134567890','Student'),('B003','Daniel Lee','daniel@gmail.com','0145678901','Student'),('B004','Nadia Aminah','nadia@gmail.com','0167890123','Student'),('B005','Muhammad Amir','amir@gmail.com','0178901234','Student'),('B006','Peter Elwin','peter@unimas.my','0122223333','Staff'),('B007','Sarah Lim','sarah@unimas.my','0133334444','Staff'),('B008','David Wong','david@unimas.my','0144445555','Staff'),('B009','Farah Nadia','farah@unimas.my','0166667777','Staff'),('B010','Ahmad Zulfan','ahmad@unimas.my','0177778888','Staff');
/*!40000 ALTER TABLE `BORROWER` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_borrower_before_upd` BEFORE UPDATE ON `BORROWER` FOR EACH ROW BEGIN
  IF NEW.`BorrowerType` <> OLD.`BorrowerType` AND (
    EXISTS (SELECT 1 FROM `STUDENT` WHERE `BorrowerID` = OLD.`BorrowerID`)
    OR EXISTS (SELECT 1 FROM `STAFF` WHERE `BorrowerID` = OLD.`BorrowerID`)
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cannot change BorrowerType while subtype record exists';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `EQUIPMENT`
--

DROP TABLE IF EXISTS `EQUIPMENT`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `EQUIPMENT` (
  `EquipmentID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `SerialNumber` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Model` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ConditionStatus` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `AvailabilityStatus` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Available',
  `TypeID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`EquipmentID`),
  UNIQUE KEY `uk_equipment_serial` (`SerialNumber`),
  KEY `idx_equipment_type` (`TypeID`),
  CONSTRAINT `fk_equipment_type` FOREIGN KEY (`TypeID`) REFERENCES `EQUIPMENT_TYPE` (`TypeID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_equipment_availability` CHECK ((`AvailabilityStatus` in (_utf8mb4'Available',_utf8mb4'On Loan',_utf8mb4'Under Maintenance',_utf8mb4'Retired'))),
  CONSTRAINT `chk_equipment_condition` CHECK ((`ConditionStatus` in (_utf8mb4'Good',_utf8mb4'Fair',_utf8mb4'Poor',_utf8mb4'Damaged')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `EQUIPMENT`
--

LOCK TABLES `EQUIPMENT` WRITE;
/*!40000 ALTER TABLE `EQUIPMENT` DISABLE KEYS */;
INSERT INTO `EQUIPMENT` VALUES ('E001','SN001','Asus Tuf-A15','Good','Available','T001'),('E002','SN002','HP Victus-15','Good','Available','T001'),('E003','SN003','Lenovo Loq-15','Good','Available','T001'),('E004','SN004','Samsung Galaxy Tab S8','Good','Available','T004'),('E005','SN005','Epson EB-X06','Fair','On Loan','T005'),('E006','SN006','Shure SM58','Good','Available','T006'),('E007','SN007','JBL PartyBox 110','Good','Available','T007'),('E008','SN008','Dell P2422H','Good','Under Maintenance','T008'),('E009','SN009','Logitech C920','Good','On Loan','T009'),('E010','SN010','Manfrotto Compact Action','Good','On Loan','T010'),('E011','SN011','Canon EOS 2000D','Good','On Loan','T011');
/*!40000 ALTER TABLE `EQUIPMENT` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_equipment_after_upd` AFTER UPDATE ON `EQUIPMENT` FOR EACH ROW BEGIN
  IF OLD.`SerialNumber` <> NEW.`SerialNumber`
     OR OLD.`Model` <> NEW.`Model`
     OR OLD.`ConditionStatus` <> NEW.`ConditionStatus`
     OR OLD.`AvailabilityStatus` <> NEW.`AvailabilityStatus`
     OR OLD.`TypeID` <> NEW.`TypeID` THEN
    INSERT INTO `EQUIPMENT_HIST` (
      `EquipmentID`, `PrevSerialNumber`, `PrevModel`,
      `PrevConditionStatus`, `PrevAvailabilityStatus`, `PrevTypeID`,
      `ChangeType`, `ChangedAt`
    ) VALUES (
      OLD.`EquipmentID`, OLD.`SerialNumber`, OLD.`Model`,
      OLD.`ConditionStatus`, OLD.`AvailabilityStatus`, OLD.`TypeID`,
      'UPDATE', NOW()
    );
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_equipment_after_del` AFTER DELETE ON `EQUIPMENT` FOR EACH ROW BEGIN
  INSERT INTO `EQUIPMENT_HIST` (
    `EquipmentID`, `PrevSerialNumber`, `PrevModel`,
    `PrevConditionStatus`, `PrevAvailabilityStatus`, `PrevTypeID`,
    `ChangeType`, `ChangedAt`
  ) VALUES (
    NULL, OLD.`SerialNumber`, OLD.`Model`,
    OLD.`ConditionStatus`, OLD.`AvailabilityStatus`, OLD.`TypeID`,
    'DELETE', NOW()
  );
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `EQUIPMENT_HIST`
--

DROP TABLE IF EXISTS `EQUIPMENT_HIST`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `EQUIPMENT_HIST` (
  `HistID` int NOT NULL AUTO_INCREMENT,
  `EquipmentID` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `PrevSerialNumber` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `PrevModel` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `PrevConditionStatus` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `PrevAvailabilityStatus` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `PrevTypeID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ChangeType` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ChangedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`HistID`),
  KEY `idx_hist_equipment` (`EquipmentID`),
  CONSTRAINT `fk_hist_equipment` FOREIGN KEY (`EquipmentID`) REFERENCES `EQUIPMENT` (`EquipmentID`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_hist_change_type` CHECK ((`ChangeType` in (_utf8mb4'UPDATE',_utf8mb4'DELETE')))
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `EQUIPMENT_HIST`
--

LOCK TABLES `EQUIPMENT_HIST` WRITE;
/*!40000 ALTER TABLE `EQUIPMENT_HIST` DISABLE KEYS */;
INSERT INTO `EQUIPMENT_HIST` VALUES (1,'E005','SN005','Epson EB-X06','Good','Available','T005','UPDATE','2026-12-17 13:23:33');
/*!40000 ALTER TABLE `EQUIPMENT_HIST` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `EQUIPMENT_TYPE`
--

DROP TABLE IF EXISTS `EQUIPMENT_TYPE`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `EQUIPMENT_TYPE` (
  `TypeID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `TypeName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `StandardLoanDays` int NOT NULL,
  PRIMARY KEY (`TypeID`),
  UNIQUE KEY `uk_equipment_type_name` (`TypeName`),
  CONSTRAINT `chk_standard_loan_days` CHECK ((`StandardLoanDays` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `EQUIPMENT_TYPE`
--

LOCK TABLES `EQUIPMENT_TYPE` WRITE;
/*!40000 ALTER TABLE `EQUIPMENT_TYPE` DISABLE KEYS */;
INSERT INTO `EQUIPMENT_TYPE` VALUES ('T001','Laptop',120),('T004','Tablet',28),('T005','Projector',28),('T006','Microphone',7),('T007','Speaker',7),('T008','Monitor',14),('T009','Webcam',7),('T010','Tripod',14),('T011','Camera',14);
/*!40000 ALTER TABLE `EQUIPMENT_TYPE` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `LOAN`
--

DROP TABLE IF EXISTS `LOAN`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `LOAN` (
  `LoanID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `LoanDate` date NOT NULL,
  `BorrowerID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `OfficerID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`LoanID`),
  KEY `idx_loan_borrower` (`BorrowerID`),
  KEY `idx_loan_officer` (`OfficerID`),
  CONSTRAINT `fk_loan_borrower` FOREIGN KEY (`BorrowerID`) REFERENCES `BORROWER` (`BorrowerID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_loan_officer` FOREIGN KEY (`OfficerID`) REFERENCES `OFFICER` (`OfficerID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `LOAN`
--

LOCK TABLES `LOAN` WRITE;
/*!40000 ALTER TABLE `LOAN` DISABLE KEYS */;
INSERT INTO `LOAN` VALUES ('L001','2026-07-12','B001','OF001'),('L002','2026-07-26','B002','OF002'),('L003','2026-11-03','B002','OF003'),('L004','2026-11-04','B007','OF004'),('L005','2026-11-05','B003','OF005'),('L006','2026-09-01','B004','OF001'),('L007','2026-10-05','B008','OF002'),('L008','2026-09-10','B005','OF003'),('L009','2026-12-10','B009','OF004'),('L010','2026-12-14','B010','OF005'),('L011','2025-05-10','B001','OF001'),('L012','2025-10-15','B006','OF002'),('L013','2026-02-18','B003','OF003'),('L014','2026-12-01','B004','OF004');
/*!40000 ALTER TABLE `LOAN` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `LOAN_ITEM`
--

DROP TABLE IF EXISTS `LOAN_ITEM`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `LOAN_ITEM` (
  `LoanID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `EquipmentID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `DueDate` date NOT NULL,
  `ReturnDate` date DEFAULT NULL,
  `ReturnCondition` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`LoanID`,`EquipmentID`),
  KEY `idx_loan_item_equipment` (`EquipmentID`),
  CONSTRAINT `fk_loan_item_equipment` FOREIGN KEY (`EquipmentID`) REFERENCES `EQUIPMENT` (`EquipmentID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_loan_item_loan` FOREIGN KEY (`LoanID`) REFERENCES `LOAN` (`LoanID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_return_condition` CHECK (((`ReturnCondition` is null) or (`ReturnCondition` in (_utf8mb4'Good',_utf8mb4'Fair',_utf8mb4'Poor',_utf8mb4'Damaged')))),
  CONSTRAINT `chk_return_pair` CHECK ((((`ReturnDate` is null) and (`ReturnCondition` is null)) or ((`ReturnDate` is not null) and (`ReturnCondition` is not null))))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `LOAN_ITEM`
--

LOCK TABLES `LOAN_ITEM` WRITE;
/*!40000 ALTER TABLE `LOAN_ITEM` DISABLE KEYS */;
INSERT INTO `LOAN_ITEM` VALUES ('L001','E001','2026-11-09','2026-08-24','Good'),('L001','E002','2026-11-09','2026-09-13','Good'),('L002','E003','2026-11-23','2026-08-19','Good'),('L003','E004','2026-12-01','2026-11-25','Good'),('L004','E005','2026-12-02',NULL,NULL),('L005','E006','2026-11-12','2026-11-10','Good'),('L006','E007','2026-09-08','2026-09-07','Good'),('L007','E008','2026-10-19','2026-10-15','Good'),('L008','E009','2026-09-17','2026-09-22','Good'),('L009','E010','2026-12-24',NULL,NULL),('L010','E006','2026-12-21','2026-12-16','Good'),('L010','E011','2026-12-28',NULL,NULL),('L011','E004','2025-06-07','2025-06-02','Good'),('L011','E006','2025-05-17','2025-05-16','Good'),('L012','E001','2026-02-12','2026-01-20','Good'),('L012','E009','2025-10-22','2025-10-21','Good'),('L013','E007','2026-02-25','2026-02-24','Good'),('L014','E009','2026-12-08',NULL,NULL);
/*!40000 ALTER TABLE `LOAN_ITEM` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_loan_item_before_ins` BEFORE INSERT ON `LOAN_ITEM` FOR EACH ROW BEGIN
  DECLARE v_loan_date DATE;
  SELECT `LoanDate` INTO v_loan_date FROM `LOAN` WHERE `LoanID` = NEW.`LoanID`;

  IF NEW.`DueDate` < v_loan_date THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'DueDate cannot precede LoanDate';
  END IF;

  IF NEW.`ReturnDate` IS NOT NULL AND NEW.`ReturnDate` < v_loan_date THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ReturnDate cannot precede LoanDate';
  END IF;

  IF NEW.`ReturnDate` IS NULL AND EXISTS (
    SELECT 1 FROM `LOAN_ITEM`
    WHERE `EquipmentID` = NEW.`EquipmentID` AND `ReturnDate` IS NULL
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Equipment is already on an active loan';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_loan_item_before_upd` BEFORE UPDATE ON `LOAN_ITEM` FOR EACH ROW BEGIN
  DECLARE v_loan_date DATE;
  SELECT `LoanDate` INTO v_loan_date FROM `LOAN` WHERE `LoanID` = NEW.`LoanID`;

  IF NEW.`DueDate` < v_loan_date THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'DueDate cannot precede LoanDate';
  END IF;

  IF NEW.`ReturnDate` IS NOT NULL AND NEW.`ReturnDate` < v_loan_date THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'ReturnDate cannot precede LoanDate';
  END IF;

  IF NEW.`ReturnDate` IS NULL AND EXISTS (
    SELECT 1 FROM `LOAN_ITEM`
    WHERE `EquipmentID` = NEW.`EquipmentID`
      AND `ReturnDate` IS NULL
      AND NOT (`LoanID` = OLD.`LoanID` AND `EquipmentID` = OLD.`EquipmentID`)
  ) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Equipment is already on an active loan';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `OFFICER`
--

DROP TABLE IF EXISTS `OFFICER`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `OFFICER` (
  `OfficerID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `OfficerName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `OfficerEmail` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`OfficerID`),
  UNIQUE KEY `uk_officer_email` (`OfficerEmail`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `OFFICER`
--

LOCK TABLES `OFFICER` WRITE;
/*!40000 ALTER TABLE `OFFICER` DISABLE KEYS */;
INSERT INTO `OFFICER` VALUES ('OF001','Alice Alisha','alice@unimas.my'),('OF002','Charles Smith','charles@unimas.my'),('OF003','Emily Tan','emily@unimas.my'),('OF004','Aziq Imran','aziq@unimas.my'),('OF005','Jessica Wendy','jessica@unimas.my');
/*!40000 ALTER TABLE `OFFICER` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `STAFF`
--

DROP TABLE IF EXISTS `STAFF`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `STAFF` (
  `BorrowerID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Department` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `OfficeExtension` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`BorrowerID`),
  CONSTRAINT `fk_staff_borrower` FOREIGN KEY (`BorrowerID`) REFERENCES `BORROWER` (`BorrowerID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `STAFF`
--

LOCK TABLES `STAFF` WRITE;
/*!40000 ALTER TABLE `STAFF` DISABLE KEYS */;
INSERT INTO `STAFF` VALUES ('B006','Faculty of Computer Science','2101'),('B007','Faculty of Engineering','2102'),('B008','Faculty of Applied Sciences','2103'),('B009','Faculty of Economics','2104'),('B010','Faculty of Medicine','2105');
/*!40000 ALTER TABLE `STAFF` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_staff_before_ins` BEFORE INSERT ON `STAFF` FOR EACH ROW BEGIN
  IF EXISTS (SELECT 1 FROM `BORROWER` WHERE `BorrowerID` = NEW.`BorrowerID` AND `BorrowerType` <> 'Staff') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BorrowerType must be Staff to insert into staff';
  END IF;
  IF EXISTS (SELECT 1 FROM `STUDENT` WHERE `BorrowerID` = NEW.`BorrowerID`) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Disjoint subtype violation: Borrower already exists in student';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `STUDENT`
--

DROP TABLE IF EXISTS `STUDENT`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `STUDENT` (
  `BorrowerID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Programme` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `StudyYear` int NOT NULL,
  PRIMARY KEY (`BorrowerID`),
  CONSTRAINT `fk_student_borrower` FOREIGN KEY (`BorrowerID`) REFERENCES `BORROWER` (`BorrowerID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_student_year` CHECK ((`StudyYear` between 1 and 6))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `STUDENT`
--

LOCK TABLES `STUDENT` WRITE;
/*!40000 ALTER TABLE `STUDENT` DISABLE KEYS */;
INSERT INTO `STUDENT` VALUES ('B001','Software Engineering',2),('B002','Civil Engineering',3),('B003','Data Engineering',2),('B004','Cognitive Science',3),('B005','Doctor of Medicine',4);
/*!40000 ALTER TABLE `STUDENT` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_student_before_ins` BEFORE INSERT ON `STUDENT` FOR EACH ROW BEGIN
  IF EXISTS (SELECT 1 FROM `BORROWER` WHERE `BorrowerID` = NEW.`BorrowerID` AND `BorrowerType` <> 'Student') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BorrowerType must be Student to insert into student';
  END IF;
  IF EXISTS (SELECT 1 FROM `STAFF` WHERE `BorrowerID` = NEW.`BorrowerID`) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Disjoint subtype violation: Borrower already exists in staff';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-17 13:57:14
