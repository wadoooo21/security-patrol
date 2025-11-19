-- Backup created on 2025-09-01 14:36:37

DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `logID` int(11) NOT NULL AUTO_INCREMENT,
  `userID` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `timestamp` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`logID`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('9','2','Deleted student ID 1223','2025-08-13 00:46:15');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('10','2','Deleted student ID 1','2025-08-13 00:46:19');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('11','2','Deleted student ID 444','2025-08-13 00:46:22');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('12','2','Deleted student ID 3','2025-08-13 00:46:26');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('13','2','Deleted student ID 222','2025-08-13 00:46:29');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('14','2','Registered student: 12345 - RIZAL, JOSE','2025-08-13 00:48:44');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('15','2','Registered student: 34567 - BONIFACIO, ANDRES','2025-08-13 00:51:35');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('16','2','Registered student: 89123 - YARA, KRISTELLE','2025-08-13 09:37:53');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('17','2','Registered student: 112233 - RIÑON, JAIRA MITCH','2025-08-13 13:56:47');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('18','2','Registered student: 445566 - RIÑON, KYLA','2025-08-13 13:59:15');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('19','2','Registered student: 12345 - RIÑON, JAIRA MITCH','2025-08-20 13:55:26');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('20','2','Registered student: 221-0180-1 - RIÑON, IRISH JINGLE','2025-08-25 13:43:25');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('21','2','Registered student: 221-0178-1 - MARCELLA, ARIANE YESHA','2025-08-27 08:38:39');
INSERT INTO `activity_logs` (`logID`,`userID`,`action`,`timestamp`) VALUES ('22','2','Registered student: 221-0111-1 - CALICA, DELWIN','2025-09-01 09:16:13');

DROP TABLE IF EXISTS `attendance`;
CREATE TABLE `attendance` (
  `attendanceID` int(11) NOT NULL AUTO_INCREMENT,
  `studentID` varchar(20) NOT NULL,
  `RFID` varbinary(255) NOT NULL,
  `AMlogin` time DEFAULT NULL,
  `AMlogout` time DEFAULT NULL,
  `PMlogin` time DEFAULT NULL,
  `PMlogout` time DEFAULT NULL,
  `scanDate` date DEFAULT NULL,
  PRIMARY KEY (`attendanceID`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `attendance` (`attendanceID`,`studentID`,`RFID`,`AMlogin`,`AMlogout`,`PMlogin`,`PMlogout`,`scanDate`) VALUES ('33','12345','0095357541','18:41:02','18:53:14',NULL,NULL,'2025-08-25');
INSERT INTO `attendance` (`attendanceID`,`studentID`,`RFID`,`AMlogin`,`AMlogout`,`PMlogin`,`PMlogout`,`scanDate`) VALUES ('34','221-0180-1','0095106302','18:51:56','18:54:17',NULL,NULL,'2025-08-25');
INSERT INTO `attendance` (`attendanceID`,`studentID`,`RFID`,`AMlogin`,`AMlogout`,`PMlogin`,`PMlogout`,`scanDate`) VALUES ('35','221-0181-1','0095126105','18:52:14','18:54:35',NULL,NULL,'2025-08-25');
INSERT INTO `attendance` (`attendanceID`,`studentID`,`RFID`,`AMlogin`,`AMlogout`,`PMlogin`,`PMlogout`,`scanDate`) VALUES ('36','221-0178-1','0095371739','13:38:55','13:39:08',NULL,NULL,'2025-08-27');
INSERT INTO `attendance` (`attendanceID`,`studentID`,`RFID`,`AMlogin`,`AMlogout`,`PMlogin`,`PMlogout`,`scanDate`) VALUES ('37','221-0111-1','0095242745','14:16:20',NULL,NULL,NULL,'2025-09-01');

DROP TABLE IF EXISTS `class_sections`;
CREATE TABLE `class_sections` (
  `sectionID` int(11) NOT NULL AUTO_INCREMENT,
  `sectionName` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`sectionID`),
  UNIQUE KEY `sectionName` (`sectionName`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `class_sections` (`sectionID`,`sectionName`,`created_at`) VALUES ('1','I-DIAMOND','2025-08-09 08:26:31');
INSERT INTO `class_sections` (`sectionID`,`sectionName`,`created_at`) VALUES ('2','II-MAYA','2025-08-09 08:26:38');
INSERT INTO `class_sections` (`sectionID`,`sectionName`,`created_at`) VALUES ('3','III-SAMPAGUITA','2025-08-09 08:26:51');
INSERT INTO `class_sections` (`sectionID`,`sectionName`,`created_at`) VALUES ('4','IV-RIZAL','2025-08-09 08:26:57');

DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `studentID` varchar(20) NOT NULL,
  `RFID` varbinary(255) NOT NULL,
  `lastname` varchar(50) NOT NULL,
  `firstname` varchar(50) NOT NULL,
  `middlename` varchar(50) DEFAULT NULL,
  `birthdate` date NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `classSection` varchar(50) DEFAULT NULL,
  `parentsname` varchar(100) DEFAULT NULL,
  `picturePath` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `is_active` varchar(3) DEFAULT 'YES',
  PRIMARY KEY (`studentID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `students` (`studentID`,`RFID`,`lastname`,`firstname`,`middlename`,`birthdate`,`address`,`classSection`,`parentsname`,`picturePath`,`created_at`,`is_active`) VALUES ('12345','0095357541','RIÑON','JAIRA MITCH','BUEN','2025-08-20','CABAROAN BACNOTAN LA UNION','2','MARILYN RIÑON','uploads/1755687326_321301752_824254161993001_7507509076558124910_n.jpg','2025-08-20 13:55:26','YES');
INSERT INTO `students` (`studentID`,`RFID`,`lastname`,`firstname`,`middlename`,`birthdate`,`address`,`classSection`,`parentsname`,`picturePath`,`created_at`,`is_active`) VALUES ('221-0111-1','0095242745','CALICA','DELWIN','','2025-09-01','NAGUILIAN','1','TEODORA ALONZO','uploads/1756707373_8e8018e19dfd6902163744b474228751.jpg','2025-09-01 09:16:13','YES');
INSERT INTO `students` (`studentID`,`RFID`,`lastname`,`firstname`,`middlename`,`birthdate`,`address`,`classSection`,`parentsname`,`picturePath`,`created_at`,`is_active`) VALUES ('221-0178-1','0095371739','MARCELLA','ARIANE YESHA','MONES','2009-08-27','LISQUEB','4','LIZA RIÑON','uploads/1756273119_8e8018e19dfd6902163744b474228751.jpg','2025-08-27 08:38:39','YES');
INSERT INTO `students` (`studentID`,`RFID`,`lastname`,`firstname`,`middlename`,`birthdate`,`address`,`classSection`,`parentsname`,`picturePath`,`created_at`,`is_active`) VALUES ('221-0180-1','0095106302','RIÑON','IRISH JINGLE','ADER','2004-05-08','CABAROAN WEST, BACNOTAN, LA UNION','4','DELIA ADER RIÑON','uploads/1756118605_191.png','2025-08-25 13:43:25','YES');
INSERT INTO `students` (`studentID`,`RFID`,`lastname`,`firstname`,`middlename`,`birthdate`,`address`,`classSection`,`parentsname`,`picturePath`,`created_at`,`is_active`) VALUES ('221-0181-1','0095126105','RIÑON','RENALIE','BALMEO','2003-09-24','CABAROAN WEST, BACNOTAN, LA UNION','4','LIZA RIÑON','uploads/1756118764_146-1466755_nearby-transparent-background-address-icon-hd-png-download.png','2025-08-25 13:46:04','YES');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `userID` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `passwordHash` varchar(255) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `role` enum('admin','staff') DEFAULT 'staff',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`userID`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`userID`,`username`,`passwordHash`,`fullname`,`role`,`created_at`) VALUES ('2','admin','$2y$10$ZLbKhfjyxHSKCpUy8CImpOFeXNyqcyDpH3usDRpsQje1SBWzvthgK','Administrator','admin','2025-08-09 08:52:26');
INSERT INTO `users` (`userID`,`username`,`passwordHash`,`fullname`,`role`,`created_at`) VALUES ('3','user1','$2y$10$ZLbKhfjyxHSKCpUy8CImpOFeXNyqcyDpH3usDRpsQje1SBWzvthgK','User1','staff','2025-08-09 16:42:17');

