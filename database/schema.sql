USE ashford_university_v2;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Advisor_Department_Alias` (
  `major_ID` int NOT NULL,
  `dept_ID` int NOT NULL,
  `source_File` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_Row` int NOT NULL,
  `authorization_Basis` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`major_ID`,`dept_ID`),
  KEY `fk_advisor_program_department_department` (`dept_ID`),
  CONSTRAINT `fk_advisor_program_department_department` FOREIGN KEY (`dept_ID`) REFERENCES `Department` (`dept_ID`),
  CONSTRAINT `fk_advisor_program_department_major` FOREIGN KEY (`major_ID`) REFERENCES `Major` (`major_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Advisor_Repair_Archive` (
  `archive_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prior_faculty_ID` int NOT NULL,
  `student_ID` int NOT NULL,
  `prior_date_Of_Appnt` date NOT NULL,
  `replacement_faculty_ID` int DEFAULT NULL,
  `reason` varchar(255) NOT NULL,
  `archived_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`archive_ID`),
  KEY `idx_advisor_repair_student` (`student_ID`),
  KEY `idx_advisor_repair_prior_faculty` (`prior_faculty_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=420 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Change_Event` (
  `event_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `change_ID` char(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `actor_User_ID` int DEFAULT NULL,
  `action` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `entity_Type` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `entity_ID` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `before_Payload` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `after_Payload` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `source_Reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `decided_At` datetime DEFAULT NULL,
  `created_At` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`event_ID`),
  UNIQUE KEY `ux_change_ID` (`change_ID`),
  KEY `idx_entity` (`entity_Type`,`entity_ID`),
  KEY `idx_actor` (`actor_User_ID`),
  KEY `idx_created` (`created_At`),
  CONSTRAINT `academic_change_event_actor_fk` FOREIGN KEY (`actor_User_ID`) REFERENCES `User` (`user_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=913 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Degree_Audit_Snapshot` (
  `snapshot_date` date NOT NULL,
  `student_ID` int NOT NULL,
  `student_Type` enum('Undergraduate','Graduate') NOT NULL,
  `requirement_type` varchar(40) NOT NULL,
  `requirement_code` varchar(100) NOT NULL,
  `course_ID` varchar(40) DEFAULT NULL,
  `status` enum('COMPLETED','IN_PROGRESS','OUTSTANDING') NOT NULL,
  `required_credits` smallint unsigned NOT NULL,
  `completed_credits` smallint unsigned NOT NULL,
  `in_progress_credits` smallint unsigned NOT NULL,
  `outstanding_credits` smallint unsigned NOT NULL,
  `basis` text NOT NULL,
  PRIMARY KEY (`snapshot_date`,`student_ID`,`requirement_code`),
  KEY `fk_ads_student` (`student_ID`),
  CONSTRAINT `fk_ads_student` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Degree_Credit_Requirement` (
  `degree_type` enum('Undergraduate','Graduate') NOT NULL,
  `program_name` varchar(100) NOT NULL DEFAULT '',
  `minimum_credits` smallint unsigned NOT NULL,
  `rule_code` varchar(50) NOT NULL,
  PRIMARY KEY (`degree_type`,`program_name`),
  KEY `fk_adcr_rule` (`rule_code`),
  CONSTRAINT `fk_adcr_rule` FOREIGN KEY (`rule_code`) REFERENCES `Academic_Mapping_Rule` (`rule_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Enrollment_Repair_Archive` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `course_ID` varchar(10) NOT NULL,
  `Grade` varchar(5) DEFAULT NULL,
  `midterm_Grade` varchar(5) DEFAULT NULL,
  `midterm_Submitted_At` datetime DEFAULT NULL,
  `reason` varchar(255) NOT NULL,
  `attendance_rows` int NOT NULL DEFAULT '0',
  `history_rows` int NOT NULL DEFAULT '0',
  `archived_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_ID`,`CRN`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Enrollment_Repair_Log` (
  `log_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `action` enum('RESTORE','ADD','REMOVE','TRANSFER') NOT NULL,
  `course_ID` varchar(10) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=1291 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Faculty_Assignment_Repair_Archive` (
  `archive_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `prior_faculty_ID` int NOT NULL,
  `replacement_faculty_ID` int NOT NULL,
  `course_ID` varchar(10) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `archived_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`archive_ID`),
  KEY `idx_faculty_assignment_repair` (`CRN`,`semester_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=337 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Faculty_Department_Repair_Archive` (
  `archive_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `faculty_ID` int NOT NULL,
  `dept_ID` int NOT NULL,
  `prior_percent_Time` decimal(5,2) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `archived_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`archive_ID`),
  KEY `idx_faculty_department_archive` (`faculty_ID`,`dept_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Faculty_Specialty_Repair_Archive` (
  `archive_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `faculty_ID` int NOT NULL,
  `prior_Specialty` varchar(100) NOT NULL,
  `corrected_Specialty` varchar(100) NOT NULL,
  `evidence_credit_share` decimal(6,4) NOT NULL,
  `evidence_credits` int NOT NULL,
  `evidence_total_credits` int NOT NULL,
  `reason` varchar(255) NOT NULL,
  `archived_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`archive_ID`),
  KEY `idx_faculty_specialty_archive` (`faculty_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Free_Elective_Course` (
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rule_code` varchar(50) NOT NULL,
  PRIMARY KEY (`course_ID`),
  KEY `fk_afec_rule` (`rule_code`),
  CONSTRAINT `fk_afec_course` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`),
  CONSTRAINT `fk_afec_rule` FOREIGN KEY (`rule_code`) REFERENCES `Academic_Mapping_Rule` (`rule_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_General_Education_Area` (
  `area_code` varchar(40) NOT NULL,
  `area_name` varchar(120) NOT NULL,
  `minimum_courses` tinyint unsigned NOT NULL DEFAULT '1',
  `minimum_credits` tinyint unsigned NOT NULL DEFAULT '4',
  `rule_code` varchar(50) NOT NULL,
  PRIMARY KEY (`area_code`),
  KEY `fk_age_rule` (`rule_code`),
  CONSTRAINT `fk_age_rule` FOREIGN KEY (`rule_code`) REFERENCES `Academic_Mapping_Rule` (`rule_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_General_Education_Course` (
  `area_code` varchar(40) NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rule_code` varchar(50) NOT NULL,
  PRIMARY KEY (`area_code`,`course_ID`),
  KEY `fk_agec_course` (`course_ID`),
  KEY `fk_agec_rule` (`rule_code`),
  CONSTRAINT `fk_agec_area` FOREIGN KEY (`area_code`) REFERENCES `Academic_General_Education_Area` (`area_code`),
  CONSTRAINT `fk_agec_course` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`),
  CONSTRAINT `fk_agec_rule` FOREIGN KEY (`rule_code`) REFERENCES `Academic_Mapping_Rule` (`rule_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Grade_Event_Archive` (
  `archive_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_ID` bigint unsigned NOT NULL,
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `field` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `before_Value` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `after_Value` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `submission_Timestamp` datetime DEFAULT NULL,
  PRIMARY KEY (`archive_ID`),
  UNIQUE KEY `ux_grade_event_field` (`event_ID`,`field`),
  KEY `idx_student_crn` (`student_ID`,`CRN`),
  KEY `idx_semester` (`semester_ID`),
  CONSTRAINT `academic_grade_event_enrollment_fk` FOREIGN KEY (`student_ID`, `CRN`) REFERENCES `Enrollment` (`student_ID`, `CRN`),
  CONSTRAINT `academic_grade_event_event_fk` FOREIGN KEY (`event_ID`) REFERENCES `Academic_Change_Event` (`event_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Grade_Window` (
  `semester_ID` int NOT NULL,
  `opens_at` datetime NOT NULL,
  `closes_at` datetime NOT NULL,
  `time_zone` varchar(64) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`semester_ID`),
  CONSTRAINT `academic_grade_window_ibfk_1` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Graduate_Program_Course` (
  `program_name` varchar(100) NOT NULL,
  `dept_ID` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `program_course_role` enum('PERMITTED_PROGRAM_COURSE','FOUNDATION','ADVANCED') NOT NULL DEFAULT 'PERMITTED_PROGRAM_COURSE',
  `rule_code` varchar(50) NOT NULL,
  PRIMARY KEY (`program_name`,`dept_ID`,`course_ID`),
  KEY `fk_agpc_dept` (`dept_ID`),
  KEY `fk_agpc_course` (`course_ID`),
  KEY `fk_agpc_rule` (`rule_code`),
  CONSTRAINT `fk_agpc_course` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`),
  CONSTRAINT `fk_agpc_dept` FOREIGN KEY (`dept_ID`) REFERENCES `Department` (`dept_ID`),
  CONSTRAINT `fk_agpc_rule` FOREIGN KEY (`rule_code`) REFERENCES `Academic_Mapping_Rule` (`rule_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Major_Consolidation_Archive` (
  `old_major_ID` int NOT NULL,
  `old_name` varchar(255) DEFAULT NULL,
  `dept_ID` int DEFAULT NULL,
  `requirements_json` longtext,
  `primary_students_json` longtext,
  `additional_students_json` longtext,
  `mapped_major_ID` int DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`old_major_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Major_Elective_Course` (
  `major_ID` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rule_code` varchar(50) NOT NULL,
  PRIMARY KEY (`major_ID`,`course_ID`),
  KEY `fk_amec_course` (`course_ID`),
  KEY `fk_amec_rule` (`rule_code`),
  CONSTRAINT `fk_amec_course` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`),
  CONSTRAINT `fk_amec_major` FOREIGN KEY (`major_ID`) REFERENCES `Major` (`major_ID`),
  CONSTRAINT `fk_amec_rule` FOREIGN KEY (`rule_code`) REFERENCES `Academic_Mapping_Rule` (`rule_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Major_History_Event_Archive` (
  `archive_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_ID` bigint unsigned NOT NULL,
  `student_ID` int NOT NULL,
  `before_major_ID` int DEFAULT NULL,
  `after_major_ID` int DEFAULT NULL,
  `effective_Date` date DEFAULT NULL,
  `recorded_By_User_ID` int DEFAULT NULL,
  PRIMARY KEY (`archive_ID`),
  KEY `idx_student_date` (`student_ID`,`effective_Date`),
  KEY `academic_major_history_event_fk` (`event_ID`),
  KEY `academic_major_history_before_major_fk` (`before_major_ID`),
  KEY `academic_major_history_after_major_fk` (`after_major_ID`),
  KEY `academic_major_history_recorded_by_fk` (`recorded_By_User_ID`),
  CONSTRAINT `academic_major_history_after_major_fk` FOREIGN KEY (`after_major_ID`) REFERENCES `Major` (`major_ID`),
  CONSTRAINT `academic_major_history_before_major_fk` FOREIGN KEY (`before_major_ID`) REFERENCES `Major` (`major_ID`),
  CONSTRAINT `academic_major_history_event_fk` FOREIGN KEY (`event_ID`) REFERENCES `Academic_Change_Event` (`event_ID`),
  CONSTRAINT `academic_major_history_recorded_by_fk` FOREIGN KEY (`recorded_By_User_ID`) REFERENCES `User` (`user_ID`),
  CONSTRAINT `academic_major_history_student_fk` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=262 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Mapping_Rule` (
  `rule_code` varchar(50) NOT NULL,
  `rule_name` varchar(160) NOT NULL,
  `provenance` enum('EXISTING_RECORD','SYNTHETIC_RULE','INFERENCE') NOT NULL,
  `rule_text` text NOT NULL,
  `rule_version` varchar(20) NOT NULL DEFAULT '2026.12',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`rule_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Minor_Elective_Course` (
  `minor_ID` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rule_code` varchar(50) NOT NULL,
  PRIMARY KEY (`minor_ID`,`course_ID`),
  KEY `fk_amiec_course` (`course_ID`),
  KEY `fk_amiec_rule` (`rule_code`),
  CONSTRAINT `fk_amiec_course` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`),
  CONSTRAINT `fk_amiec_minor` FOREIGN KEY (`minor_ID`) REFERENCES `Minor` (`minor_ID`),
  CONSTRAINT `fk_amiec_rule` FOREIGN KEY (`rule_code`) REFERENCES `Academic_Mapping_Rule` (`rule_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Section_Schedule_Repair` (
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `old_time_Slot_ID` int NOT NULL,
  `old_time_Slot_ID_2` int DEFAULT NULL,
  `new_time_Slot_ID` int NOT NULL,
  `new_time_Slot_ID_2` int DEFAULT NULL,
  `reason` varchar(255) NOT NULL,
  `repaired_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`CRN`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Section_Seat_Repair_Archive` (
  `archive_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `prior_available_Seats` int NOT NULL,
  `reconciled_available_Seats` int NOT NULL,
  `reason` varchar(255) NOT NULL,
  `archived_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`archive_ID`),
  KEY `idx_seat_repair` (`CRN`,`semester_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=69 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Section_Status_Repair` (
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `previous_is_Cancelled` tinyint(1) NOT NULL,
  `new_is_Cancelled` tinyint(1) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `repaired_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`CRN`),
  CONSTRAINT `fk_assr_section` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Section_Transfer_Event_Archive` (
  `archive_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_ID` bigint unsigned NOT NULL,
  `student_ID` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester_ID` int NOT NULL,
  `from_CRN` int NOT NULL,
  `to_CRN` int NOT NULL,
  `before_seats_from` int NOT NULL,
  `after_seats_from` int NOT NULL,
  `before_seats_to` int NOT NULL,
  `after_seats_to` int NOT NULL,
  PRIMARY KEY (`archive_ID`),
  KEY `idx_student_term` (`student_ID`,`semester_ID`),
  KEY `academic_section_transfer_event_fk` (`event_ID`),
  KEY `academic_section_transfer_enrollment_fk` (`student_ID`,`from_CRN`),
  KEY `academic_section_transfer_target_fk` (`student_ID`,`to_CRN`),
  CONSTRAINT `academic_section_transfer_enrollment_fk` FOREIGN KEY (`student_ID`, `from_CRN`) REFERENCES `Enrollment` (`student_ID`, `CRN`),
  CONSTRAINT `academic_section_transfer_event_fk` FOREIGN KEY (`event_ID`) REFERENCES `Academic_Change_Event` (`event_ID`),
  CONSTRAINT `academic_section_transfer_target_fk` FOREIGN KEY (`student_ID`, `to_CRN`) REFERENCES `Enrollment` (`student_ID`, `CRN`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Student_Operational_Status` (
  `student_ID` int NOT NULL,
  `operational_Status` enum('Operational','Excluded') COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_File` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_Row` int DEFAULT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recorded_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `recorded_By_User_ID` int DEFAULT NULL,
  PRIMARY KEY (`student_ID`),
  KEY `fk_student_operational_status_actor` (`recorded_By_User_ID`),
  CONSTRAINT `fk_student_operational_status_actor` FOREIGN KEY (`recorded_By_User_ID`) REFERENCES `User` (`user_ID`),
  CONSTRAINT `fk_student_operational_status_student` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Student_Program_Sync_Archive` (
  `student_ID` int NOT NULL,
  `prior_major_ID` int DEFAULT NULL,
  `prior_major_name` varchar(255) DEFAULT NULL,
  `replacement_major_ID` int DEFAULT NULL,
  `replacement_major_name` varchar(255) DEFAULT NULL,
  `prior_major_declaration_date` date DEFAULT NULL,
  `prior_graduate_dept_ID` int DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Student_Program_Sync_Event_Archive` (
  `event_ID` bigint NOT NULL AUTO_INCREMENT,
  `student_ID` int DEFAULT NULL,
  `prior_major_ID` int DEFAULT NULL,
  `prior_major_name` varchar(255) DEFAULT NULL,
  `replacement_major_ID` int DEFAULT NULL,
  `replacement_major_name` varchar(255) DEFAULT NULL,
  `prior_dept_ID` int DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`event_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Subtype_Repair_Archive` (
  `student_ID` int NOT NULL,
  `source_student_type` varchar(20) NOT NULL,
  `source_undergraduate_type` varchar(20) NOT NULL,
  `source_undergraduate_dept_ID` int NOT NULL,
  `source_major_ID` int DEFAULT NULL,
  `source_major_dept_ID` int DEFAULT NULL,
  `source_ft_min_credits` int DEFAULT NULL,
  `source_ft_max_credits` int DEFAULT NULL,
  `source_ft_credits_earned` int DEFAULT NULL,
  `source_pt_min_credits` int DEFAULT NULL,
  `source_pt_max_credits` int DEFAULT NULL,
  `source_pt_credits_earned` int DEFAULT NULL,
  `inferred_graduate_type` varchar(20) NOT NULL,
  `inferred_program` varchar(100) NOT NULL,
  `inference_basis` text NOT NULL,
  `archived_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_ID`),
  CONSTRAINT `fk_asra_student` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Academic_Synthetic_Grade_Log` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `component` varchar(16) NOT NULL,
  `grade` varchar(2) NOT NULL,
  `generation_rule` varchar(255) NOT NULL,
  `generated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_ID`,`CRN`,`component`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Active_Registration_Guard` (
  `student_ID` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester_ID` int NOT NULL,
  `registrations` bigint unsigned NOT NULL,
  PRIMARY KEY (`student_ID`,`course_ID`,`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `active_guard_no_growth` BEFORE UPDATE ON `active_registration_guard` FOR EACH ROW BEGIN
    IF NEW.registrations > OLD.registrations THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Duplicate active course registration';
    END IF;
END
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Admin` (
  `user_ID` int NOT NULL,
  `security_Level` enum('Full-Access','Read-Only') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Read-Only',
  `is_full_time` tinyint(1) NOT NULL DEFAULT '1',
  `employment_Status` enum('Full-Time','Part-Time') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Full-Time',
  `lock_manager` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`user_ID`),
  CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`user_ID`) REFERENCES `User` (`user_ID`),
  CONSTRAINT `chk_admin_fulltime` CHECK (((`is_full_time` = 1) and (`employment_Status` = _utf8mb4'Full-Time')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Advising_Activity` (
  `activity_ID` int NOT NULL AUTO_INCREMENT,
  `appointment_ID` int NOT NULL,
  `actor_ID` int NOT NULL,
  `recipient_ID` int NOT NULL,
  `message` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_At` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `seen_At` datetime DEFAULT NULL,
  PRIMARY KEY (`activity_ID`),
  KEY `recipient_ID` (`recipient_ID`,`created_At`),
  KEY `appointment_ID` (`appointment_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Advising_Appointment` (
  `appointment_ID` int NOT NULL AUTO_INCREMENT,
  `student_ID` int NOT NULL,
  `faculty_ID` int NOT NULL,
  `requested_DateTime` datetime NOT NULL,
  `status` enum('Pending','Scheduled','Denied','Cancelled','Completed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `student_Reason` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `advisor_Response` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_At` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`appointment_ID`),
  KEY `idx_student_status` (`student_ID`,`status`),
  KEY `idx_faculty_status` (`faculty_ID`,`status`),
  CONSTRAINT `advising_appointment_faculty_fk` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`),
  CONSTRAINT `advising_appointment_student_fk` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Advising_Reschedule_Proposal` (
  `proposal_ID` int NOT NULL AUTO_INCREMENT,
  `appointment_ID` int NOT NULL,
  `proposed_By_ID` int NOT NULL,
  `proposed_DateTime` datetime NOT NULL,
  `reason` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Pending','Accepted','Declined') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `created_At` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_At` datetime DEFAULT NULL,
  PRIMARY KEY (`proposal_ID`),
  KEY `appointment_ID` (`appointment_ID`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Advisor` (
  `faculty_ID` int NOT NULL,
  `student_ID` int NOT NULL,
  `date_Of_Appnt` date NOT NULL,
  PRIMARY KEY (`faculty_ID`,`student_ID`),
  KEY `student_ID` (`student_ID`),
  CONSTRAINT `advisor_ibfk_1` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`),
  CONSTRAINT `advisor_ibfk_2` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_advisor_full_time_capacity_insert` BEFORE INSERT ON `advisor` FOR EACH ROW BEGIN
    DECLARE v_faculty_type VARCHAR(20);
    DECLARE v_current_load INT;
    SET v_faculty_type = (
        SELECT faculty_Type FROM Faculty WHERE faculty_ID = NEW.faculty_ID LIMIT 1 FOR UPDATE
    );
    IF v_faculty_type <> 'Full-Time' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'New advisor assignments require full-time faculty.';
    END IF;
    SELECT COUNT(*) INTO v_current_load
    FROM Advisor WHERE faculty_ID = NEW.faculty_ID;
    IF v_current_load >= 15 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Full-time faculty may have at most 15 advisees.';
    END IF;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_advisor_full_time_capacity_update` BEFORE UPDATE ON `advisor` FOR EACH ROW BEGIN
    DECLARE v_faculty_type VARCHAR(20);
    DECLARE v_current_load INT;
    IF NEW.faculty_ID <> OLD.faculty_ID THEN
        SET v_faculty_type = (
            SELECT faculty_Type FROM Faculty WHERE faculty_ID = NEW.faculty_ID LIMIT 1 FOR UPDATE
        );
        IF v_faculty_type <> 'Full-Time' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'New advisor assignments require full-time faculty.';
        END IF;
        SELECT COUNT(*) INTO v_current_load
        FROM Advisor WHERE faculty_ID = NEW.faculty_ID;
        IF v_current_load >= 15 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Full-time faculty may have at most 15 advisees.';
        END IF;
    END IF;
END
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Appointment` (
  `appointment_ID` int NOT NULL AUTO_INCREMENT,
  `student_ID` int NOT NULL,
  `faculty_ID` int NOT NULL,
  `slot_start` datetime NOT NULL,
  `slot_end` datetime NOT NULL,
  `topic` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('Pending','Accepted','Denied','Rescheduled','Completed','Cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_At` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`appointment_ID`),
  KEY `student_ID` (`student_ID`),
  KEY `faculty_ID` (`faculty_ID`),
  CONSTRAINT `appointment_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `appointment_ibfk_2` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Appointment_Activity` (
  `activity_ID` int NOT NULL AUTO_INCREMENT,
  `appointment_ID` int NOT NULL,
  `actor_ID` int NOT NULL,
  `recipient_ID` int NOT NULL,
  `message` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_At` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `seen_At` datetime DEFAULT NULL,
  PRIMARY KEY (`activity_ID`),
  KEY `recipient_ID` (`recipient_ID`,`created_At`),
  KEY `appointment_ID` (`appointment_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Appointment_Proposal` (
  `proposal_ID` int NOT NULL AUTO_INCREMENT,
  `appointment_ID` int NOT NULL,
  `proposed_By_ID` int NOT NULL,
  `proposed_DateTime` datetime NOT NULL,
  `reason` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Pending','Accepted','Declined') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `created_At` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `resolved_At` datetime DEFAULT NULL,
  PRIMARY KEY (`proposal_ID`),
  KEY `appointment_ID` (`appointment_ID`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Attendance` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attendance_Date` date NOT NULL,
  `Present_Absent` enum('Present','Absent','Late','Excused') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`student_ID`,`CRN`,`attendance_Date`),
  KEY `CRN` (`CRN`),
  KEY `course_ID` (`course_ID`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`),
  CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_attendance_current_day` BEFORE INSERT ON `attendance` FOR EACH ROW BEGIN
    DECLARE local_now DATETIME;
    DECLARE utc_now DATETIME;
    DECLARE dst_start_utc DATETIME;
    DECLARE dst_end_utc DATETIME;
    DECLARE semester_start DATE;
    DECLARE semester_end DATE;
    DECLARE last_instructional_day DATE;
    DECLARE calendar_confirmed TINYINT;
    DECLARE section_cancelled TINYINT;
    DECLARE slot_one INT;
    DECLARE slot_two INT;
    DECLARE class_start TIME;
    DECLARE class_end TIME;
    DECLARE closure_count INT DEFAULT 0;
    DECLARE closure_allows_makeup TINYINT DEFAULT 0;
    DECLARE makeup_start TIME;
    DECLARE makeup_end TIME;

    SET utc_now = UTC_TIMESTAMP();
    SET dst_start_utc = TIMESTAMPADD(HOUR, 7, TIMESTAMPADD(DAY,
        MOD(8 - DAYOFWEEK(DATE(CONCAT(YEAR(utc_now), '-03-01'))), 7) + 7,
        DATE(CONCAT(YEAR(utc_now), '-03-01'))));
    SET dst_end_utc = TIMESTAMPADD(HOUR, 6, TIMESTAMPADD(DAY,
        MOD(8 - DAYOFWEEK(DATE(CONCAT(YEAR(utc_now), '-11-01'))), 7),
        DATE(CONCAT(YEAR(utc_now), '-11-01'))));
    SET local_now = TIMESTAMPADD(HOUR, IF(utc_now >= dst_start_utc AND utc_now < dst_end_utc, -4, -5), utc_now);

    IF NEW.attendance_Date <> DATE(local_now) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance can only be recorded today.';
    END IF;
    IF NEW.Present_Absent NOT IN ('Present', 'Absent', 'Late') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'New attendance must be Present, Absent, or Late.';
    END IF;

    SELECT s.semester_Start, s.semester_End, s.last_instructional_day,
           s.attendance_calendar_confirmed, cs.is_Cancelled, cs.time_Slot_ID, cs.time_Slot_ID_2
      INTO semester_start, semester_end, last_instructional_day,
           calendar_confirmed, section_cancelled, slot_one, slot_two
      FROM Course_Section cs JOIN Semester s ON s.semester_ID = cs.semester_ID
     WHERE cs.CRN = NEW.CRN;

    IF section_cancelled <> 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance cannot be recorded for a cancelled section.';
    END IF;
    IF semester_start IS NULL OR semester_end IS NULL OR last_instructional_day IS NULL OR calendar_confirmed <> 1
       OR NEW.attendance_Date < semester_start OR NEW.attendance_Date > semester_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance calendar is not verified or date is outside the semester.';
    END IF;

    SELECT COUNT(*), COALESCE(MAX(n.allows_makeup), 0)
      INTO closure_count, closure_allows_makeup
      FROM Semester_No_Class_Period n JOIN Course_Section cs ON cs.semester_ID = n.semester_ID
     WHERE cs.CRN = NEW.CRN AND NEW.attendance_Date BETWEEN n.period_Start AND n.period_End;
    SELECT ms.start_Time, ms.end_Time INTO makeup_start, makeup_end
      FROM Course_Section_Makeup_Session ms WHERE ms.CRN = NEW.CRN AND ms.session_Date = NEW.attendance_Date;
    IF closure_count > 0 AND (closure_allows_makeup <> 1 OR makeup_start IS NULL OR makeup_end IS NULL) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance is unavailable during this academic closure.';
    END IF;
    IF NEW.attendance_Date > last_instructional_day AND makeup_start IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Regular attendance has ended for this semester.';
    END IF;

    IF makeup_start IS NOT NULL THEN
        SET class_start = makeup_start;
        SET class_end = makeup_end;
    ELSE
        SELECT MIN(p.start_Time), MAX(p.end_Time) INTO class_start, class_end
          FROM Time_Slot_Day tsd JOIN Day d ON d.day_ID = tsd.day_ID
          JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID = tsd.time_Slot_ID
          JOIN Period p ON p.period_ID = tsp.period_ID
         WHERE tsd.time_Slot_ID IN (slot_one, slot_two)
           AND d.day_Of_Week = DAYNAME(NEW.attendance_Date);
    END IF;
    IF class_start IS NULL OR class_end IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Section has no scheduled meeting on this date.';
    END IF;
    IF TIME(local_now) < class_start OR TIME(local_now) >= class_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance is only available during scheduled class time.';
    END IF;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_attendance_update_current_session` BEFORE UPDATE ON `attendance` FOR EACH ROW BEGIN
    DECLARE local_now DATETIME;
    DECLARE utc_now DATETIME;
    DECLARE dst_start_utc DATETIME;
    DECLARE dst_end_utc DATETIME;
    DECLARE semester_start DATE;
    DECLARE semester_end DATE;
    DECLARE last_instructional_day DATE;
    DECLARE calendar_confirmed TINYINT;
    DECLARE section_cancelled TINYINT;
    DECLARE slot_one INT;
    DECLARE slot_two INT;
    DECLARE class_start TIME;
    DECLARE class_end TIME;
    DECLARE closure_count INT DEFAULT 0;
    DECLARE closure_allows_makeup TINYINT DEFAULT 0;
    DECLARE makeup_start TIME;
    DECLARE makeup_end TIME;

    IF NEW.attendance_Date <> OLD.attendance_Date OR NEW.CRN <> OLD.CRN OR NEW.student_ID <> OLD.student_ID THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance identity fields cannot be changed.';
    END IF;
    IF NEW.Present_Absent NOT IN ('Present', 'Absent', 'Late') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance updates must be Present, Absent, or Late.';
    END IF;

    SET utc_now = UTC_TIMESTAMP();
    SET dst_start_utc = TIMESTAMPADD(HOUR, 7, TIMESTAMPADD(DAY,
        MOD(8 - DAYOFWEEK(DATE(CONCAT(YEAR(utc_now), '-03-01'))), 7) + 7,
        DATE(CONCAT(YEAR(utc_now), '-03-01'))));
    SET dst_end_utc = TIMESTAMPADD(HOUR, 6, TIMESTAMPADD(DAY,
        MOD(8 - DAYOFWEEK(DATE(CONCAT(YEAR(utc_now), '-11-01'))), 7),
        DATE(CONCAT(YEAR(utc_now), '-11-01'))));
    SET local_now = TIMESTAMPADD(HOUR, IF(utc_now >= dst_start_utc AND utc_now < dst_end_utc, -4, -5), utc_now);
    IF NEW.attendance_Date <> DATE(local_now) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Past attendance is read-only.';
    END IF;

    SELECT s.semester_Start, s.semester_End, s.last_instructional_day,
           s.attendance_calendar_confirmed, cs.is_Cancelled, cs.time_Slot_ID, cs.time_Slot_ID_2
      INTO semester_start, semester_end, last_instructional_day,
           calendar_confirmed, section_cancelled, slot_one, slot_two
      FROM Course_Section cs JOIN Semester s ON s.semester_ID = cs.semester_ID
     WHERE cs.CRN = NEW.CRN;
    IF section_cancelled <> 0 OR semester_start IS NULL OR semester_end IS NULL OR last_instructional_day IS NULL
       OR calendar_confirmed <> 1 OR NEW.attendance_Date < semester_start OR NEW.attendance_Date > semester_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance calendar or section is not eligible.';
    END IF;
    SELECT COUNT(*), COALESCE(MAX(n.allows_makeup), 0)
      INTO closure_count, closure_allows_makeup
      FROM Semester_No_Class_Period n JOIN Course_Section cs ON cs.semester_ID = n.semester_ID
     WHERE cs.CRN = NEW.CRN AND NEW.attendance_Date BETWEEN n.period_Start AND n.period_End;
    SELECT ms.start_Time, ms.end_Time INTO makeup_start, makeup_end
      FROM Course_Section_Makeup_Session ms WHERE ms.CRN = NEW.CRN AND ms.session_Date = NEW.attendance_Date;
    IF closure_count > 0 AND (closure_allows_makeup <> 1 OR makeup_start IS NULL OR makeup_end IS NULL) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance is unavailable during this academic closure.';
    END IF;
    IF NEW.attendance_Date > last_instructional_day AND makeup_start IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Regular attendance has ended for this semester.';
    END IF;

    IF makeup_start IS NOT NULL THEN
        SET class_start = makeup_start;
        SET class_end = makeup_end;
    ELSE
        SELECT MIN(p.start_Time), MAX(p.end_Time) INTO class_start, class_end
          FROM Time_Slot_Day tsd JOIN Day d ON d.day_ID = tsd.day_ID
          JOIN Time_Slot_Period tsp ON tsp.time_Slot_ID = tsd.time_Slot_ID
          JOIN Period p ON p.period_ID = tsp.period_ID
         WHERE tsd.time_Slot_ID IN (slot_one, slot_two)
           AND d.day_Of_Week = DAYNAME(NEW.attendance_Date);
    END IF;
    IF class_start IS NULL OR class_end IS NULL OR TIME(local_now) < class_start OR TIME(local_now) >= class_end THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Attendance updates are only available during scheduled class time.';
    END IF;
END
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Attendance_Submission` (
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `attendance_Date` date NOT NULL,
  `submitted_By_Faculty_ID` int NOT NULL,
  `submitted_At` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`CRN`,`semester_ID`,`attendance_Date`),
  KEY `fk_attendance_submission_semester` (`semester_ID`),
  KEY `fk_attendance_submission_faculty` (`submitted_By_Faculty_ID`),
  CONSTRAINT `fk_attendance_submission_faculty` FOREIGN KEY (`submitted_By_Faculty_ID`) REFERENCES `Faculty` (`faculty_ID`),
  CONSTRAINT `fk_attendance_submission_section` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`),
  CONSTRAINT `fk_attendance_submission_semester` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Audit_Log` (
  `log_ID` int NOT NULL AUTO_INCREMENT,
  `actor_User_ID` int DEFAULT NULL,
  `action` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_Type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_ID` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ip_Address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_ID`),
  KEY `actor_User_ID` (`actor_User_ID`),
  CONSTRAINT `audit_log_ibfk_1` FOREIGN KEY (`actor_User_ID`) REFERENCES `User` (`user_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6517 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Building` (
  `Bldg_ID` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Bldg_Name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `building_Usage` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`Bldg_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Cancelled_Enrollment_Archive` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_Credits` int NOT NULL,
  `enrollment_Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enrollment_Midterm_Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `midterm_Submitted_At` datetime DEFAULT NULL,
  `midterm_Grade` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `midterm_is_Published` tinyint(1) DEFAULT NULL,
  `midterm_graded_By` int DEFAULT NULL,
  `final_Grade` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `final_is_Published` tinyint(1) DEFAULT NULL,
  `final_graded_By` int DEFAULT NULL,
  `overall_Grade` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `overall_is_Published` tinyint(1) DEFAULT NULL,
  `overall_graded_By` int DEFAULT NULL,
  `archived_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cancellation_Reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `cancelled_By_User_ID` int DEFAULT NULL,
  PRIMARY KEY (`student_ID`,`CRN`),
  KEY `idx_cancelled_enrollment_crn` (`CRN`),
  KEY `idx_cancelled_enrollment_term` (`semester_ID`,`student_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Course` (
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `dept_ID` int NOT NULL,
  `course_Name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_Credits` int NOT NULL,
  `course_DSC` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_Type` enum('Undergraduate','Graduate') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_level` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`course_ID`),
  KEY `dept_ID` (`dept_ID`),
  CONSTRAINT `course_ibfk_1` FOREIGN KEY (`dept_ID`) REFERENCES `Department` (`dept_ID`),
  CONSTRAINT `chk_course_credits` CHECK ((`course_Credits` between 1 and 4)),
  CONSTRAINT `chk_course_level` CHECK ((`course_level` between 1 and 9))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Course_Prerequisite` (
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prerequisite_course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_Grade_Req` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`course_ID`,`prerequisite_course_ID`),
  KEY `prerequisite_course_ID` (`prerequisite_course_ID`),
  CONSTRAINT `course_prerequisite_ibfk_1` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`),
  CONSTRAINT `course_prerequisite_ibfk_2` FOREIGN KEY (`prerequisite_course_ID`) REFERENCES `Course` (`course_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Course_Prerequisite_Group` (
  `group_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `group_Order` int NOT NULL,
  `group_Operator` enum('AND','OR') NOT NULL DEFAULT 'AND',
  `group_Label` varchar(120) DEFAULT NULL,
  PRIMARY KEY (`group_ID`),
  UNIQUE KEY `uq_prereq_group_order` (`course_ID`,`group_Order`),
  CONSTRAINT `fk_prereq_group_course` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=190 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Course_Prerequisite_Group_Member` (
  `group_ID` bigint unsigned NOT NULL,
  `prerequisite_course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_Grade_Req` varchar(5) NOT NULL DEFAULT 'C-',
  PRIMARY KEY (`group_ID`,`prerequisite_course_ID`),
  KEY `fk_prereq_member_course` (`prerequisite_course_ID`),
  CONSTRAINT `fk_prereq_member_course` FOREIGN KEY (`prerequisite_course_ID`) REFERENCES `Course` (`course_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_prereq_member_group` FOREIGN KEY (`group_ID`) REFERENCES `Course_Prerequisite_Group` (`group_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Course_Prerequisite_Repair_Archive` (
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prerequisite_course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `min_Grade_Req` varchar(5) DEFAULT NULL,
  `repair_reason` varchar(160) DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Course_Section` (
  `CRN` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `section_No` int NOT NULL,
  `faculty_ID` int NOT NULL,
  `time_Slot_ID` int NOT NULL,
  `lecture_ID` int DEFAULT NULL,
  `lab_ID` int DEFAULT NULL,
  `semester_ID` int NOT NULL,
  `available_Seats` int NOT NULL,
  `is_Cancelled` tinyint(1) NOT NULL DEFAULT '0',
  `time_Slot_ID_2` int DEFAULT NULL,
  PRIMARY KEY (`CRN`),
  KEY `course_ID` (`course_ID`),
  KEY `faculty_ID` (`faculty_ID`),
  KEY `lecture_ID` (`lecture_ID`),
  KEY `lab_ID` (`lab_ID`),
  KEY `time_Slot_ID` (`time_Slot_ID`),
  KEY `idx_section_semester_faculty` (`semester_ID`,`faculty_ID`),
  KEY `idx_section_cancelled` (`is_Cancelled`),
  KEY `fk_section_time_slot_2` (`time_Slot_ID_2`),
  CONSTRAINT `course_section_ibfk_1` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`),
  CONSTRAINT `course_section_ibfk_2` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`),
  CONSTRAINT `course_section_ibfk_3` FOREIGN KEY (`lecture_ID`) REFERENCES `Lecture` (`lecture_ID`),
  CONSTRAINT `course_section_ibfk_4` FOREIGN KEY (`lab_ID`) REFERENCES `Lab` (`lab_ID`),
  CONSTRAINT `course_section_ibfk_5` FOREIGN KEY (`time_Slot_ID`) REFERENCES `Time_Slot` (`time_Slot_ID`),
  CONSTRAINT `course_section_ibfk_6` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`),
  CONSTRAINT `fk_section_time_slot_2` FOREIGN KEY (`time_Slot_ID_2`) REFERENCES `Time_Slot` (`time_Slot_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_course_section_operational_assignment_insert` BEFORE INSERT ON `course_section` FOR EACH ROW BEGIN
    CALL validate_fall_course_section_assignment(
        NEW.CRN, NEW.course_ID, NEW.faculty_ID, NEW.semester_ID,
        NEW.time_Slot_ID, NEW.time_Slot_ID_2, NEW.is_Cancelled
    );
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_course_section_faculty_cap_insert` BEFORE INSERT ON `course_section` FOR EACH ROW BEGIN
    DECLARE v_faculty_type VARCHAR(20);
    DECLARE v_cap INT;
    DECLARE v_load INT;
    IF NEW.is_Cancelled = 0 THEN
        SELECT faculty_Type INTO v_faculty_type
        FROM Faculty WHERE faculty_ID=NEW.faculty_ID LIMIT 1 FOR UPDATE;
        IF v_faculty_type IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Section instructor is not a valid faculty record.';
        END IF;
        SET v_cap = IF(v_faculty_type='Full-Time',2,1);
        SELECT COUNT(*) INTO v_load
        FROM Course_Section
        WHERE faculty_ID=NEW.faculty_ID AND semester_ID=NEW.semester_ID AND is_Cancelled=0;
        IF v_load >= v_cap THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Faculty section assignment exceeds the per-semester workload cap.';
        END IF;
    END IF;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_course_section_operational_assignment_update` BEFORE UPDATE ON `course_section` FOR EACH ROW BEGIN
    IF NOT (NEW.CRN <=> OLD.CRN)
       OR NOT (NEW.course_ID <=> OLD.course_ID)
       OR NOT (NEW.faculty_ID <=> OLD.faculty_ID)
       OR NOT (NEW.semester_ID <=> OLD.semester_ID)
       OR NOT (NEW.time_Slot_ID <=> OLD.time_Slot_ID)
       OR NOT (NEW.time_Slot_ID_2 <=> OLD.time_Slot_ID_2)
       OR NOT (NEW.is_Cancelled <=> OLD.is_Cancelled) THEN
        CALL validate_fall_course_section_assignment(
            NEW.CRN, NEW.course_ID, NEW.faculty_ID, NEW.semester_ID,
            NEW.time_Slot_ID, NEW.time_Slot_ID_2, NEW.is_Cancelled
        );
    END IF;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_course_section_faculty_cap_update` BEFORE UPDATE ON `course_section` FOR EACH ROW BEGIN
    DECLARE v_faculty_type VARCHAR(20);
    DECLARE v_cap INT;
    DECLARE v_load INT;
    IF NEW.is_Cancelled = 0 AND (
        NOT (NEW.faculty_ID <=> OLD.faculty_ID)
        OR NOT (NEW.semester_ID <=> OLD.semester_ID)
        OR OLD.is_Cancelled <> 0
    ) THEN
        SELECT faculty_Type INTO v_faculty_type
        FROM Faculty WHERE faculty_ID=NEW.faculty_ID LIMIT 1 FOR UPDATE;
        IF v_faculty_type IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Section instructor is not a valid faculty record.';
        END IF;
        SET v_cap = IF(v_faculty_type='Full-Time',2,1);
        SELECT COUNT(*) INTO v_load
        FROM Course_Section
        WHERE faculty_ID=NEW.faculty_ID AND semester_ID=NEW.semester_ID
          AND is_Cancelled=0 AND CRN<>OLD.CRN;
        IF v_load >= v_cap THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Faculty section assignment exceeds the per-semester workload cap.';
        END IF;
    END IF;
END
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Course_Section_Demo_Enrollment` (
  `CRN` int NOT NULL,
  `demo_enrolled` tinyint unsigned NOT NULL,
  PRIMARY KEY (`CRN`),
  CONSTRAINT `fk_section_demo_crn` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`) ON DELETE CASCADE,
  CONSTRAINT `chk_section_demo_count` CHECK ((`demo_enrolled` between 0 and 10))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Course_Section_Makeup_Session` (
  `CRN` int NOT NULL,
  `session_Date` date NOT NULL,
  `start_Time` time NOT NULL,
  `end_Time` time NOT NULL,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_By_User_ID` int DEFAULT NULL,
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`CRN`,`session_Date`),
  KEY `fk_makeup_session_creator` (`created_By_User_ID`),
  CONSTRAINT `fk_makeup_session_creator` FOREIGN KEY (`created_By_User_ID`) REFERENCES `User` (`user_ID`) ON DELETE SET NULL,
  CONSTRAINT `fk_makeup_session_section` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`) ON DELETE CASCADE,
  CONSTRAINT `chk_makeup_session_time` CHECK ((`end_Time` > `start_Time`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `CS2007_Attendance_Archive` (
  `case_ID` bigint unsigned NOT NULL,
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `course_ID` varchar(10) NOT NULL,
  `attendance_Date` date NOT NULL,
  `Present_Absent` enum('Present','Absent') NOT NULL,
  PRIMARY KEY (`case_ID`,`CRN`,`attendance_Date`),
  CONSTRAINT `cs2007_attendance_archive_ibfk_1` FOREIGN KEY (`case_ID`, `CRN`) REFERENCES `CS2007_Enrollment_Archive` (`case_ID`, `CRN`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `cs2007_att_no_update` BEFORE UPDATE ON `cs2007_attendance_archive` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Immutable CS2007 attendance'
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `cs2007_att_no_delete` BEFORE DELETE ON `cs2007_attendance_archive` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Immutable CS2007 attendance'
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `CS2007_Case` (
  `case_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_ID` int NOT NULL,
  `semester_ID` int NOT NULL,
  `retained_CRN` int NOT NULL,
  `registrar` varchar(255) NOT NULL,
  `authority_ref` varchar(255) NOT NULL,
  `decision_date` date NOT NULL,
  `final_source_CRN` int NOT NULL,
  `midterm_source_CRN` int NOT NULL,
  `review_sha256` char(64) NOT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`case_ID`),
  UNIQUE KEY `student_ID` (`student_ID`,`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `cs2007_case_no_update` BEFORE UPDATE ON `cs2007_case` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Immutable CS2007 case'
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `cs2007_case_no_delete` BEFORE DELETE ON `cs2007_case` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Immutable CS2007 case'
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `CS2007_Enrollment_Archive` (
  `case_ID` bigint unsigned NOT NULL,
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `Grade` varchar(5) DEFAULT NULL,
  `midterm_Grade` varchar(5) DEFAULT NULL,
  `midterm_Submitted_At` datetime DEFAULT NULL,
  `disposition` enum('retained','superseded') NOT NULL,
  PRIMARY KEY (`case_ID`,`CRN`),
  CONSTRAINT `cs2007_enrollment_archive_ibfk_1` FOREIGN KEY (`case_ID`) REFERENCES `CS2007_Case` (`case_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `cs2007_enr_no_update` BEFORE UPDATE ON `cs2007_enrollment_archive` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Immutable CS2007 enrollment'
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `cs2007_enr_no_delete` BEFORE DELETE ON `cs2007_enrollment_archive` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Immutable CS2007 enrollment'
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Day` (
  `day_ID` int NOT NULL,
  `day_Of_Week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`day_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Demo_Attendance_Backup_20261119` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attendance_Date` date NOT NULL,
  `Present_Absent` enum('Present','Absent') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`student_ID`,`CRN`,`attendance_Date`),
  KEY `CRN` (`CRN`),
  KEY `course_ID` (`course_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Demo_Enrollment_Backup_20261119` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `midterm_Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `midterm_Submitted_At` datetime DEFAULT NULL,
  PRIMARY KEY (`student_ID`,`CRN`),
  KEY `CRN` (`CRN`),
  KEY `semester_ID` (`semester_ID`),
  KEY `idx_enrollment_student_semester` (`student_ID`,`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Department` (
  `dept_ID` int NOT NULL,
  `dept_Name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `office_ID` int NOT NULL,
  `Email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Phone_No` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `chair_ID` int NOT NULL,
  `dept_Manager` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`dept_ID`),
  UNIQUE KEY `Email` (`Email`),
  KEY `office_ID` (`office_ID`),
  KEY `chair_ID` (`chair_ID`),
  CONSTRAINT `department_ibfk_1` FOREIGN KEY (`office_ID`) REFERENCES `Office` (`office_ID`),
  CONSTRAINT `department_ibfk_2` FOREIGN KEY (`chair_ID`) REFERENCES `Faculty` (`faculty_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Enrollment` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `midterm_Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `midterm_Submitted_At` datetime DEFAULT NULL,
  PRIMARY KEY (`student_ID`,`CRN`),
  KEY `CRN` (`CRN`),
  KEY `semester_ID` (`semester_ID`),
  KEY `idx_enrollment_student_semester` (`student_ID`,`semester_ID`),
  CONSTRAINT `enrollment_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `enrollment_ibfk_2` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`),
  CONSTRAINT `enrollment_ibfk_3` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_enrollment_eligibility_insert` BEFORE INSERT ON `enrollment` FOR EACH ROW BEGIN
    CALL validate_enrollment_eligibility(
        NEW.student_ID, NEW.CRN, NEW.semester_ID, NULL
    );
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_enrollment_operational_student_insert` BEFORE INSERT ON `enrollment` FOR EACH ROW BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM Academic_Student_Operational_Status x
        WHERE x.student_ID = NEW.student_ID
          AND x.operational_Status = 'Operational'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Student is not approved in the operational population.';
    END IF;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_enrollment_credit_limit_insert` BEFORE INSERT ON `enrollment` FOR EACH ROW BEGIN
    DECLARE v_student_type VARCHAR(20);
    DECLARE v_undergraduate_type VARCHAR(20);
    DECLARE v_graduate_type VARCHAR(20);
    DECLARE v_max_credits INT;
    DECLARE v_existing_credits INT DEFAULT 0;
    DECLARE v_course_credits INT;
    DECLARE v_cancelled TINYINT;

    SELECT student_Type INTO v_student_type
    FROM Student WHERE student_ID=NEW.student_ID LIMIT 1;
    SELECT cs.is_Cancelled,c.course_Credits INTO v_cancelled,v_course_credits
    FROM Course_Section cs JOIN Course c ON c.course_ID=cs.course_ID
    WHERE cs.CRN=NEW.CRN AND cs.semester_ID=NEW.semester_ID LIMIT 1;
    IF v_student_type IS NULL OR v_course_credits IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Student, course, and semester must be valid before enrollment.';
    END IF;
    IF v_cancelled<>0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Students cannot enroll in a cancelled section.';
    END IF;

    IF v_student_type='Undergraduate' THEN
        SELECT undergraduate_student_Type INTO v_undergraduate_type
        FROM Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
        IF v_undergraduate_type='Full-Time' THEN
            SELECT max_Credits INTO v_max_credits FROM Full_Time_Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
        ELSEIF v_undergraduate_type='Part-Time' THEN
            SELECT max_Credits INTO v_max_credits FROM Part_Time_Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
        END IF;
        IF v_max_credits IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Undergraduate subtype and credit limit must be recorded before enrollment.';
        END IF;
    ELSEIF v_student_type='Graduate' THEN
        SELECT graduate_Student_Type INTO v_graduate_type
        FROM Graduate_Student WHERE student_ID=NEW.student_ID LIMIT 1;
        IF v_graduate_type='Full-Time' THEN
            SET v_max_credits=12;
        ELSEIF v_graduate_type='Part-Time' THEN
            SET v_max_credits=6;
        ELSE
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Graduate subtype and credit limit must be recorded before enrollment.';
        END IF;
    ELSE
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Student academic level is not supported for enrollment.';
    END IF;

    SELECT COALESCE(SUM(c.course_Credits),0) INTO v_existing_credits
    FROM Enrollment e
    JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID AND cs.is_Cancelled=0
    JOIN Course c ON c.course_ID=cs.course_ID
    WHERE e.student_ID=NEW.student_ID AND e.semester_ID=NEW.semester_ID;
    IF v_existing_credits+v_course_credits>v_max_credits THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Enrollment would exceed the student per-semester credit limit.';
    END IF;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_enrollment_seat_decrement` AFTER INSERT ON `enrollment` FOR EACH ROW BEGIN
    UPDATE Course_Section
    SET available_Seats = GREATEST(available_Seats - 1, 0)
    WHERE CRN = NEW.CRN;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_enrollment_grade_deadline` BEFORE UPDATE ON `enrollment` FOR EACH ROW BEGIN
    DECLARE deadline DATETIME;
    IF NEW.Grade IS NOT NULL AND NEW.Grade <> OLD.Grade THEN
        SELECT s.grade_Deadline INTO deadline
        FROM Semester s WHERE s.semester_ID = NEW.semester_ID;
        IF deadline IS NOT NULL AND NOW() > deadline THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Grade submission deadline has passed for this semester.';
        END IF;
    END IF;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_enrollment_eligibility_update` BEFORE UPDATE ON `enrollment` FOR EACH ROW BEGIN
    IF NOT (NEW.student_ID <=> OLD.student_ID)
       OR NOT (NEW.CRN <=> OLD.CRN)
       OR NOT (NEW.semester_ID <=> OLD.semester_ID) THEN
        CALL validate_enrollment_eligibility(
            NEW.student_ID, NEW.CRN, NEW.semester_ID, OLD.CRN
        );
    END IF;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_enrollment_operational_student_update` BEFORE UPDATE ON `enrollment` FOR EACH ROW BEGIN
    IF (NEW.student_ID <> OLD.student_ID OR NEW.CRN <> OLD.CRN
        OR NEW.semester_ID <> OLD.semester_ID) AND NOT EXISTS (
        SELECT 1 FROM Academic_Student_Operational_Status x
        WHERE x.student_ID = NEW.student_ID
          AND x.operational_Status = 'Operational'
    ) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Student is not approved in the operational population.';
    END IF;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_enrollment_credit_limit_update` BEFORE UPDATE ON `enrollment` FOR EACH ROW BEGIN
    DECLARE v_student_type VARCHAR(20);
    DECLARE v_undergraduate_type VARCHAR(20);
    DECLARE v_graduate_type VARCHAR(20);
    DECLARE v_max_credits INT;
    DECLARE v_existing_credits INT DEFAULT 0;
    DECLARE v_course_credits INT;
    DECLARE v_cancelled TINYINT;

    IF NOT (NEW.student_ID <=> OLD.student_ID)
       OR NOT (NEW.CRN <=> OLD.CRN)
       OR NOT (NEW.semester_ID <=> OLD.semester_ID) THEN
        SELECT student_Type INTO v_student_type
        FROM Student WHERE student_ID=NEW.student_ID LIMIT 1;
        SELECT cs.is_Cancelled,c.course_Credits INTO v_cancelled,v_course_credits
        FROM Course_Section cs JOIN Course c ON c.course_ID=cs.course_ID
        WHERE cs.CRN=NEW.CRN AND cs.semester_ID=NEW.semester_ID LIMIT 1;
        IF v_student_type IS NULL OR v_course_credits IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Student, course, and semester must be valid before enrollment.';
        END IF;
        IF v_cancelled<>0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Students cannot enroll in a cancelled section.';
        END IF;

        IF v_student_type='Undergraduate' THEN
            SELECT undergraduate_student_Type INTO v_undergraduate_type
            FROM Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
            IF v_undergraduate_type='Full-Time' THEN
                SELECT max_Credits INTO v_max_credits FROM Full_Time_Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
            ELSEIF v_undergraduate_type='Part-Time' THEN
                SELECT max_Credits INTO v_max_credits FROM Part_Time_Undergraduate WHERE student_ID=NEW.student_ID LIMIT 1;
            END IF;
        ELSEIF v_student_type='Graduate' THEN
            SELECT graduate_Student_Type INTO v_graduate_type
            FROM Graduate_Student WHERE student_ID=NEW.student_ID LIMIT 1;
            IF v_graduate_type='Full-Time' THEN
                SET v_max_credits=12;
            ELSEIF v_graduate_type='Part-Time' THEN
                SET v_max_credits=6;
            END IF;
        END IF;
        IF v_max_credits IS NULL THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Student subtype and credit limit must be recorded before enrollment.';
        END IF;

        SELECT COALESCE(SUM(c.course_Credits),0) INTO v_existing_credits
        FROM Enrollment e
        JOIN Course_Section cs ON cs.CRN=e.CRN AND cs.semester_ID=e.semester_ID AND cs.is_Cancelled=0
        JOIN Course c ON c.course_ID=cs.course_ID
        WHERE e.student_ID=NEW.student_ID AND e.semester_ID=NEW.semester_ID
          AND NOT (e.student_ID=OLD.student_ID AND e.CRN=OLD.CRN);
        IF v_existing_credits+v_course_credits>v_max_credits THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Enrollment would exceed the student per-semester credit limit.';
        END IF;
    END IF;
END
*/;;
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
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_enrollment_seat_increment` AFTER DELETE ON `enrollment` FOR EACH ROW BEGIN
    UPDATE Course_Section
    SET available_Seats = available_Seats + 1
    WHERE CRN = OLD.CRN;
END
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Enrollment_backup_20261117_085820` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`student_ID`,`CRN`),
  KEY `CRN` (`CRN`),
  KEY `semester_ID` (`semester_ID`),
  KEY `idx_enrollment_student_semester` (`student_ID`,`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Enrollment_Overload_Backup_20261119` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `midterm_Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `midterm_Submitted_At` datetime DEFAULT NULL,
  PRIMARY KEY (`student_ID`,`CRN`),
  KEY `CRN` (`CRN`),
  KEY `semester_ID` (`semester_ID`),
  KEY `idx_enrollment_student_semester` (`student_ID`,`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Faculty` (
  `faculty_ID` int NOT NULL,
  `office_ID` int NOT NULL,
  `Specialty` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `faculty_Rank` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `faculty_Type` enum('Full-Time','Part-Time') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_of_Classes` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`faculty_ID`),
  KEY `office_ID` (`office_ID`),
  CONSTRAINT `faculty_ibfk_1` FOREIGN KEY (`faculty_ID`) REFERENCES `User` (`user_ID`),
  CONSTRAINT `faculty_ibfk_2` FOREIGN KEY (`office_ID`) REFERENCES `Office` (`office_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_faculty_type_section_cap_update` BEFORE UPDATE ON `faculty` FOR EACH ROW BEGIN
    DECLARE v_cap INT;
    DECLARE v_overloaded_terms INT;
    IF NEW.faculty_Type <> OLD.faculty_Type THEN
        SET v_cap = IF(NEW.faculty_Type='Full-Time',2,1);
        SELECT COUNT(*) INTO v_overloaded_terms
        FROM (
            SELECT semester_ID
            FROM Course_Section
            WHERE faculty_ID=OLD.faculty_ID AND is_Cancelled=0
            GROUP BY semester_ID
            HAVING COUNT(*) > v_cap
        ) current_loads;
        IF v_overloaded_terms > 0 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Faculty employment change would exceed the per-semester section cap.';
        END IF;
    END IF;
END
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Faculty_Availability` (
  `availability_ID` int NOT NULL AUTO_INCREMENT,
  `faculty_ID` int NOT NULL,
  `semester_ID` int DEFAULT NULL,
  `day_ID` int NOT NULL,
  `start_Time` time NOT NULL,
  `end_Time` time NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`availability_ID`),
  UNIQUE KEY `uq_faculty_availability_term` (`faculty_ID`,`semester_ID`,`day_ID`,`start_Time`),
  KEY `day_ID` (`day_ID`),
  KEY `idx_faculty_availability_active` (`faculty_ID`,`is_active`,`day_ID`),
  KEY `idx_faculty_availability_term_active` (`faculty_ID`,`semester_ID`,`is_active`,`day_ID`,`start_Time`,`end_Time`),
  KEY `fk_faculty_availability_semester` (`semester_ID`),
  CONSTRAINT `faculty_availability_ibfk_1` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`),
  CONSTRAINT `faculty_availability_ibfk_2` FOREIGN KEY (`day_ID`) REFERENCES `Day` (`day_ID`),
  CONSTRAINT `fk_faculty_availability_semester` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Faculty_Availability_backup_20261120_084344` (
  `availability_ID` int NOT NULL AUTO_INCREMENT,
  `faculty_ID` int NOT NULL,
  `day_ID` int NOT NULL,
  `start_Time` time NOT NULL,
  `end_Time` time NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`availability_ID`),
  UNIQUE KEY `uq_faculty_availability` (`faculty_ID`,`day_ID`,`start_Time`),
  KEY `day_ID` (`day_ID`),
  KEY `idx_faculty_availability_active` (`faculty_ID`,`is_active`,`day_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Faculty_Department` (
  `faculty_ID` int NOT NULL,
  `dept_ID` int NOT NULL,
  `percent_Time` decimal(5,2) NOT NULL,
  `date_Of_Appointment` date NOT NULL,
  PRIMARY KEY (`faculty_ID`,`dept_ID`),
  KEY `dept_ID` (`dept_ID`),
  CONSTRAINT `faculty_department_ibfk_1` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`),
  CONSTRAINT `faculty_department_ibfk_2` FOREIGN KEY (`dept_ID`) REFERENCES `Department` (`dept_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_faculty_max_departments` BEFORE INSERT ON `faculty_department` FOR EACH ROW BEGIN
    DECLARE dept_count INT;
    SELECT COUNT(*) INTO dept_count
    FROM Faculty_Department
    WHERE faculty_ID = NEW.faculty_ID;
    IF dept_count >= 3 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Faculty may belong to at most 3 departments.';
    END IF;
END
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Faculty_History` (
  `faculty_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester_ID` int NOT NULL,
  PRIMARY KEY (`faculty_ID`,`CRN`),
  KEY `CRN` (`CRN`),
  KEY `course_ID` (`course_ID`),
  KEY `semester_ID` (`semester_ID`),
  CONSTRAINT `faculty_history_ibfk_1` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`),
  CONSTRAINT `faculty_history_ibfk_2` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`),
  CONSTRAINT `faculty_history_ibfk_3` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`),
  CONSTRAINT `faculty_history_ibfk_4` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Faculty_Operational_Affiliation` (
  `faculty_ID` int NOT NULL,
  `dept_ID` int NOT NULL,
  `semester_ID` int NOT NULL,
  `affiliation_Role` enum('Primary','Secondary','Tertiary') COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_File` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_Row` int NOT NULL,
  `authorization_Basis` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_Active` tinyint(1) NOT NULL DEFAULT '1',
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`faculty_ID`,`dept_ID`,`semester_ID`),
  UNIQUE KEY `uq_faculty_operational_affiliation_role` (`faculty_ID`,`semester_ID`,`affiliation_Role`),
  KEY `idx_faculty_operational_department` (`semester_ID`,`dept_ID`,`is_Active`),
  KEY `fk_foa_department` (`dept_ID`),
  CONSTRAINT `fk_foa_department` FOREIGN KEY (`dept_ID`) REFERENCES `Department` (`dept_ID`),
  CONSTRAINT `fk_foa_faculty` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`),
  CONSTRAINT `fk_foa_semester` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`),
  CONSTRAINT `chk_foa_active` CHECK ((`is_Active` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Faculty_Operational_Teaching_Level` (
  `faculty_ID` int NOT NULL,
  `semester_ID` int NOT NULL,
  `teaching_Level` enum('Undergraduate','Graduate','Both') COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_File` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_Row` int NOT NULL,
  `authorization_Basis` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_Active` tinyint(1) NOT NULL DEFAULT '1',
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`faculty_ID`,`semester_ID`),
  KEY `idx_fotl_semester_level` (`semester_ID`,`teaching_Level`,`is_Active`),
  CONSTRAINT `fk_fotl_faculty` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`),
  CONSTRAINT `fk_fotl_semester` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`),
  CONSTRAINT `chk_fotl_active` CHECK ((`is_Active` in (0,1)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Final_Grade` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `final_Grade` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_Published` tinyint(1) NOT NULL DEFAULT '0',
  `graded_By` int DEFAULT NULL,
  `updated_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_ID`,`CRN`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Final_Grade_Correction_Request` (
  `request_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `grade_component` enum('Midterm','Final') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requested_By` int NOT NULL,
  `original_Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `requested_action` enum('Change','Remove') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `requested_grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Pending','Approved','Rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `reviewed_By` int DEFAULT NULL,
  `reviewed_At` datetime DEFAULT NULL,
  `review_notes` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_At` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`request_ID`),
  KEY `idx_status` (`status`,`created_At`),
  KEY `idx_enrollment` (`student_ID`,`CRN`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Full_Time_Faculty` (
  `faculty_ID` int NOT NULL,
  `no_of_Classes` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`faculty_ID`),
  CONSTRAINT `full_time_faculty_ibfk_1` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Full_Time_Graduate` (
  `student_ID` int NOT NULL,
  `year` int NOT NULL,
  `credits_Earned` int NOT NULL DEFAULT '0',
  `Thesis` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`student_ID`),
  CONSTRAINT `full_time_graduate_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Graduate_Student` (`student_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Full_Time_Undergraduate` (
  `student_ID` int NOT NULL,
  `Status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_Credits` int NOT NULL,
  `max_Credits` int NOT NULL,
  `credits_Earned` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`student_ID`),
  CONSTRAINT `full_time_undergraduate_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Undergraduate` (`student_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Grade_Exception` (
  `exception_ID` int NOT NULL AUTO_INCREMENT,
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `approved_By_User_ID` int DEFAULT NULL,
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`exception_ID`),
  KEY `student_ID` (`student_ID`),
  KEY `CRN` (`CRN`),
  KEY `approved_By_User_ID` (`approved_By_User_ID`),
  CONSTRAINT `grade_exception_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `grade_exception_ibfk_2` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`),
  CONSTRAINT `grade_exception_ibfk_3` FOREIGN KEY (`approved_By_User_ID`) REFERENCES `User` (`user_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Graduate_Student` (
  `student_ID` int NOT NULL,
  `dept_ID` int NOT NULL,
  `Program` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `graduate_Student_Type` enum('Full-Time','Part-Time') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`student_ID`),
  KEY `dept_ID` (`dept_ID`),
  CONSTRAINT `graduate_student_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `graduate_student_ibfk_2` FOREIGN KEY (`dept_ID`) REFERENCES `Department` (`dept_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Hold` (
  `hold_ID` int NOT NULL,
  `hold_Type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`hold_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Lab` (
  `lab_ID` int NOT NULL,
  `no_Of_Workstations` int NOT NULL,
  PRIMARY KEY (`lab_ID`),
  CONSTRAINT `lab_ibfk_1` FOREIGN KEY (`lab_ID`) REFERENCES `Room` (`room_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Lecture` (
  `lecture_ID` int NOT NULL,
  `avail_Seats` int NOT NULL,
  PRIMARY KEY (`lecture_ID`),
  CONSTRAINT `lecture_ibfk_1` FOREIGN KEY (`lecture_ID`) REFERENCES `Room` (`room_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Login` (
  `user_ID` int NOT NULL,
  `user_Email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_Password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_Of_Tries` int NOT NULL DEFAULT '0',
  `lock_var` tinyint(1) NOT NULL DEFAULT '0',
  `user_Type` enum('Student','Faculty','Admin','StatStaff') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`user_ID`),
  UNIQUE KEY `user_Email` (`user_Email`),
  CONSTRAINT `login_ibfk_1` FOREIGN KEY (`user_ID`) REFERENCES `User` (`user_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Login_Verification` (
  `user_ID` int NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `expires_At` datetime NOT NULL,
  `requested_At` datetime NOT NULL,
  `attempts` tinyint unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`user_ID`),
  CONSTRAINT `fk_login_verification_user` FOREIGN KEY (`user_ID`) REFERENCES `Login` (`user_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Mail_Account` (
  `user_ID` int NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_At` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Major` (
  `major_ID` int NOT NULL,
  `major_Name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `dept_ID` int NOT NULL,
  PRIMARY KEY (`major_ID`),
  KEY `dept_ID` (`dept_ID`),
  CONSTRAINT `major_ibfk_1` FOREIGN KEY (`dept_ID`) REFERENCES `Department` (`dept_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Major_Requirement` (
  `major_ID` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_Grade_Req` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`major_ID`,`course_ID`),
  KEY `course_ID` (`course_ID`),
  CONSTRAINT `major_requirement_ibfk_1` FOREIGN KEY (`major_ID`) REFERENCES `Major` (`major_ID`),
  CONSTRAINT `major_requirement_ibfk_2` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Master_Schedule` (
  `semester_ID` int NOT NULL,
  `status` enum('Draft','Published') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `version` int NOT NULL DEFAULT '1',
  `created_By_User_ID` int DEFAULT NULL,
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_By_User_ID` int DEFAULT NULL,
  `updated_At` timestamp NULL DEFAULT NULL,
  `published_By_User_ID` int DEFAULT NULL,
  `published_At` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`semester_ID`),
  KEY `created_By_User_ID` (`created_By_User_ID`),
  KEY `updated_By_User_ID` (`updated_By_User_ID`),
  KEY `published_By_User_ID` (`published_By_User_ID`),
  CONSTRAINT `master_schedule_ibfk_1` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`),
  CONSTRAINT `master_schedule_ibfk_2` FOREIGN KEY (`created_By_User_ID`) REFERENCES `User` (`user_ID`),
  CONSTRAINT `master_schedule_ibfk_3` FOREIGN KEY (`updated_By_User_ID`) REFERENCES `User` (`user_ID`),
  CONSTRAINT `master_schedule_ibfk_4` FOREIGN KEY (`published_By_User_ID`) REFERENCES `User` (`user_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Midterm_Grade` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `midterm_Grade` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_Published` tinyint(1) NOT NULL DEFAULT '0',
  `graded_By` int DEFAULT NULL,
  `updated_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_ID`,`CRN`),
  KEY `fk_midterm_faculty` (`graded_By`),
  CONSTRAINT `fk_midterm_enrollment` FOREIGN KEY (`student_ID`, `CRN`) REFERENCES `Enrollment` (`student_ID`, `CRN`) ON DELETE CASCADE,
  CONSTRAINT `fk_midterm_faculty` FOREIGN KEY (`graded_By`) REFERENCES `Faculty` (`faculty_ID`),
  CONSTRAINT `chk_midterm_letter` CHECK (((`midterm_Grade` is null) or (`midterm_Grade` in (_utf8mb4'A',_utf8mb4'A-',_utf8mb4'B+',_utf8mb4'B',_utf8mb4'B-',_utf8mb4'C+',_utf8mb4'C',_utf8mb4'C-',_utf8mb4'D+',_utf8mb4'D',_utf8mb4'D-',_utf8mb4'F'))))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Minor` (
  `minor_ID` int NOT NULL,
  `minor_Name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `dept_ID` int NOT NULL,
  PRIMARY KEY (`minor_ID`),
  KEY `dept_ID` (`dept_ID`),
  CONSTRAINT `minor_ibfk_1` FOREIGN KEY (`dept_ID`) REFERENCES `Department` (`dept_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Minor_Requirement` (
  `minor_ID` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_Grade_Req` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`minor_ID`,`course_ID`),
  KEY `course_ID` (`course_ID`),
  CONSTRAINT `minor_requirement_ibfk_1` FOREIGN KEY (`minor_ID`) REFERENCES `Minor` (`minor_ID`),
  CONSTRAINT `minor_requirement_ibfk_2` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Notification` (
  `notification_ID` int NOT NULL AUTO_INCREMENT,
  `sender_user_ID` int NOT NULL,
  `recipient_user_ID` int NOT NULL,
  `subject` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sent_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `read_At` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`notification_ID`),
  KEY `sender_user_ID` (`sender_user_ID`),
  KEY `recipient_user_ID` (`recipient_user_ID`),
  CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`sender_user_ID`) REFERENCES `User` (`user_ID`) ON DELETE CASCADE,
  CONSTRAINT `notification_ibfk_2` FOREIGN KEY (`recipient_user_ID`) REFERENCES `User` (`user_ID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Office` (
  `office_ID` int NOT NULL,
  `No_Of_Desks` int NOT NULL,
  PRIMARY KEY (`office_ID`),
  CONSTRAINT `office_ibfk_1` FOREIGN KEY (`office_ID`) REFERENCES `Room` (`room_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Overall_Grade` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `overall_Grade` varchar(2) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_Published` tinyint(1) NOT NULL DEFAULT '0',
  `graded_By` int DEFAULT NULL,
  `updated_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`student_ID`,`CRN`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Part_Time_Faculty` (
  `faculty_ID` int NOT NULL,
  `no_of_Classes` int NOT NULL DEFAULT '0',
  `DOA` date NOT NULL,
  PRIMARY KEY (`faculty_ID`),
  CONSTRAINT `part_time_faculty_ibfk_1` FOREIGN KEY (`faculty_ID`) REFERENCES `Faculty` (`faculty_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Part_Time_Graduate` (
  `student_ID` int NOT NULL,
  PRIMARY KEY (`student_ID`),
  CONSTRAINT `part_time_graduate_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Graduate_Student` (`student_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Part_Time_Undergraduate` (
  `student_ID` int NOT NULL,
  `Status` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_Credits` int NOT NULL,
  `max_Credits` int NOT NULL,
  `credits_Earned` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`student_ID`),
  CONSTRAINT `part_time_undergraduate_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Undergraduate` (`student_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Password_History` (
  `history_ID` int NOT NULL AUTO_INCREMENT,
  `user_ID` int NOT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `changed_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_ID`),
  KEY `user_ID` (`user_ID`),
  CONSTRAINT `password_history_ibfk_1` FOREIGN KEY (`user_ID`) REFERENCES `User` (`user_ID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Password_Reset` (
  `reset_ID` int NOT NULL AUTO_INCREMENT,
  `user_ID` int NOT NULL,
  `token_Hash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_At` datetime NOT NULL,
  `used_At` datetime DEFAULT NULL,
  `requested_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reset_ID`),
  UNIQUE KEY `uq_password_reset_token` (`token_Hash`),
  KEY `user_ID` (`user_ID`),
  CONSTRAINT `password_reset_ibfk_1` FOREIGN KEY (`user_ID`) REFERENCES `User` (`user_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Password_Reset_Code` (
  `user_ID` int NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `requested_At` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_At` datetime NOT NULL,
  `attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `used_At` datetime DEFAULT NULL,
  PRIMARY KEY (`user_ID`),
  KEY `idx_reset_code_expiry` (`expires_At`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Period` (
  `period_ID` int NOT NULL,
  `start_Time` time NOT NULL,
  `end_Time` time NOT NULL,
  PRIMARY KEY (`period_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Prerequisite_Demo_Reserve` (
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`course_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Prerequisite_Review` (
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prerequisite_course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_Grade_Req` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'C',
  `review_Status` enum('Pending','Approved','Rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  PRIMARY KEY (`course_ID`,`prerequisite_course_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Room` (
  `room_ID` int NOT NULL,
  `Bldg_ID` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_Number` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_Type` enum('Lecture','Office','Lab') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`room_ID`),
  KEY `Bldg_ID` (`Bldg_ID`),
  CONSTRAINT `room_ibfk_1` FOREIGN KEY (`Bldg_ID`) REFERENCES `Building` (`Bldg_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Section_Cancellation` (
  `cancellation_ID` int NOT NULL AUTO_INCREMENT,
  `CRN` int NOT NULL,
  `enrolled_Count` int NOT NULL,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `cancelled_By_User_ID` int DEFAULT NULL,
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cancellation_ID`),
  KEY `CRN` (`CRN`),
  KEY `cancelled_By_User_ID` (`cancelled_By_User_ID`),
  CONSTRAINT `section_cancellation_ibfk_1` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`),
  CONSTRAINT `section_cancellation_ibfk_2` FOREIGN KEY (`cancelled_By_User_ID`) REFERENCES `User` (`user_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=822 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Semester` (
  `semester_ID` int NOT NULL,
  `semester_Name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester_Start` date DEFAULT NULL,
  `semester_End` date DEFAULT NULL,
  `last_instructional_day` date DEFAULT NULL,
  `attendance_calendar_confirmed` tinyint(1) NOT NULL DEFAULT '0',
  `registration_Start` date DEFAULT NULL,
  `registration_End` date DEFAULT NULL,
  `drop_Deadline` date DEFAULT NULL,
  `grade_Deadline` datetime DEFAULT NULL,
  PRIMARY KEY (`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Semester_No_Class_Period` (
  `no_Class_Period_ID` int NOT NULL AUTO_INCREMENT,
  `semester_ID` int NOT NULL,
  `period_Start` date NOT NULL,
  `period_End` date NOT NULL,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `allows_makeup` tinyint(1) NOT NULL DEFAULT '0',
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`no_Class_Period_ID`),
  KEY `idx_no_class_period_semester_dates` (`semester_ID`,`period_Start`,`period_End`),
  CONSTRAINT `fk_no_class_period_semester` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`) ON DELETE CASCADE,
  CONSTRAINT `chk_no_class_period_dates` CHECK ((`period_End` >= `period_Start`))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Stat_Aggregate` (
  `aggregate_ID` int NOT NULL AUTO_INCREMENT,
  `semester_ID` int NOT NULL,
  `metric_Name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `metric_Value` int NOT NULL,
  `computed_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`aggregate_ID`),
  KEY `semester_ID` (`semester_ID`),
  CONSTRAINT `stat_aggregate_ibfk_1` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `StatStaff` (
  `user_ID` int NOT NULL,
  `employment_Type` enum('Full-Time','Part-Time') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `access_Level` enum('Read-Only','Full-Access') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Read-Only',
  PRIMARY KEY (`user_ID`),
  CONSTRAINT `statstaff_ibfk_1` FOREIGN KEY (`user_ID`) REFERENCES `User` (`user_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Student` (
  `student_ID` int NOT NULL,
  `major_ID` int DEFAULT NULL,
  `student_Year` int NOT NULL,
  `student_Type` enum('Undergraduate','Graduate') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`student_ID`),
  KEY `major_ID` (`major_ID`),
  CONSTRAINT `student_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `User` (`user_ID`),
  CONSTRAINT `student_ibfk_2` FOREIGN KEY (`major_ID`) REFERENCES `Major` (`major_ID`),
  CONSTRAINT `chk_student_year` CHECK ((`student_Year` between 1 and 10))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Student_History` (
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `course_ID` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester_ID` int NOT NULL,
  `Grade` varchar(5) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`student_ID`,`CRN`),
  KEY `CRN` (`CRN`),
  KEY `course_ID` (`course_ID`),
  KEY `semester_ID` (`semester_ID`),
  CONSTRAINT `student_history_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `student_history_ibfk_2` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`),
  CONSTRAINT `student_history_ibfk_3` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`),
  CONSTRAINT `student_history_ibfk_4` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Student_Hold` (
  `hold_ID` int NOT NULL,
  `student_ID` int NOT NULL,
  `hold_Date` date NOT NULL,
  PRIMARY KEY (`student_ID`,`hold_ID`),
  KEY `hold_ID` (`hold_ID`),
  CONSTRAINT `student_hold_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `student_hold_ibfk_2` FOREIGN KEY (`hold_ID`) REFERENCES `Hold` (`hold_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Student_Major` (
  `student_ID` int NOT NULL,
  `major_ID` int NOT NULL,
  `date_Of_Choice` date NOT NULL,
  PRIMARY KEY (`student_ID`,`major_ID`),
  KEY `major_ID` (`major_ID`),
  CONSTRAINT `student_major_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `student_major_ibfk_2` FOREIGN KEY (`major_ID`) REFERENCES `Major` (`major_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_student_major_minor_cap` BEFORE INSERT ON `student_major` FOR EACH ROW BEGIN DECLARE n INT; SELECT (SELECT COUNT(*) FROM Student_Major sm JOIN Student s ON s.student_ID=sm.student_ID WHERE sm.student_ID=NEW.student_ID AND sm.major_ID<>s.major_ID)+(SELECT COUNT(*) FROM Student_Minor mn WHERE mn.student_ID=NEW.student_ID) INTO n; IF NEW.major_ID<>(SELECT major_ID FROM Student WHERE student_ID=NEW.student_ID) AND n+1>2 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Students may declare at most 2 additional majors and minors combined.'; END IF; END
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Student_Minor` (
  `student_ID` int NOT NULL,
  `minor_ID` int NOT NULL,
  `date_Of_Choice` date NOT NULL,
  PRIMARY KEY (`student_ID`,`minor_ID`),
  KEY `minor_ID` (`minor_ID`),
  CONSTRAINT `student_minor_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `student_minor_ibfk_2` FOREIGN KEY (`minor_ID`) REFERENCES `Minor` (`minor_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50003 TRIGGER `trg_student_minor_cap` BEFORE INSERT ON `student_minor` FOR EACH ROW BEGIN DECLARE n INT; SELECT (SELECT COUNT(*) FROM Student_Major sm JOIN Student s ON s.student_ID=sm.student_ID WHERE sm.student_ID=NEW.student_ID AND sm.major_ID<>s.major_ID)+(SELECT COUNT(*) FROM Student_Minor mn WHERE mn.student_ID=NEW.student_ID) INTO n; IF n+1>2 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Students may declare at most 2 additional majors and minors combined.'; END IF; END
*/;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Student_Transfer_Credit` (
  `transfer_Credit_ID` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_ID` int NOT NULL,
  `course_ID` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_Term` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_Credits` smallint unsigned NOT NULL,
  `transfer_Grade` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_Record_No` int NOT NULL,
  `source_File` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_Synthetic` tinyint(1) NOT NULL DEFAULT '0',
  `is_Approved` tinyint(1) NOT NULL DEFAULT '0',
  `approval_Basis` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transfer_Credit_ID`),
  UNIQUE KEY `uq_transfer_credit_student_course_term` (`student_ID`,`course_ID`,`source_Term`),
  KEY `idx_transfer_credit_student_approved` (`student_ID`,`is_Approved`),
  KEY `idx_transfer_credit_course` (`course_ID`),
  CONSTRAINT `fk_transfer_credit_course` FOREIGN KEY (`course_ID`) REFERENCES `Course` (`course_ID`),
  CONSTRAINT `fk_transfer_credit_student` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `chk_transfer_credit_credits` CHECK ((`course_Credits` > 0)),
  CONSTRAINT `chk_transfer_credit_flags` CHECK (((`is_Synthetic` in (0,1)) and (`is_Approved` in (0,1))))
) ENGINE=InnoDB AUTO_INCREMENT=1201 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `System_Field_Restriction` (
  `restriction_ID` int NOT NULL AUTO_INCREMENT,
  `table_Name` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `column_Name` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `restriction_Level` enum('identifiable','unsafe','restricted') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `editable_By_Role` enum('Student','Faculty','Admin','StatStaff','None') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'None',
  PRIMARY KEY (`restriction_ID`),
  UNIQUE KEY `uq_field_restriction` (`table_Name`,`column_Name`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Time_Slot` (
  `time_Slot_ID` int NOT NULL,
  PRIMARY KEY (`time_Slot_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Time_Slot_Day` (
  `time_Slot_ID` int NOT NULL,
  `day_ID` int NOT NULL,
  PRIMARY KEY (`time_Slot_ID`,`day_ID`),
  KEY `day_ID` (`day_ID`),
  CONSTRAINT `time_slot_day_ibfk_1` FOREIGN KEY (`time_Slot_ID`) REFERENCES `Time_Slot` (`time_Slot_ID`),
  CONSTRAINT `time_slot_day_ibfk_2` FOREIGN KEY (`day_ID`) REFERENCES `Day` (`day_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Time_Slot_Period` (
  `time_Slot_ID` int NOT NULL,
  `period_ID` int NOT NULL,
  PRIMARY KEY (`time_Slot_ID`,`period_ID`),
  KEY `period_ID` (`period_ID`),
  CONSTRAINT `time_slot_period_ibfk_1` FOREIGN KEY (`time_Slot_ID`) REFERENCES `Time_Slot` (`time_Slot_ID`),
  CONSTRAINT `time_slot_period_ibfk_2` FOREIGN KEY (`period_ID`) REFERENCES `Period` (`period_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Undergraduate` (
  `student_ID` int NOT NULL,
  `dept_ID` int NOT NULL,
  `undergraduate_student_Type` enum('Full-Time','Part-Time') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`student_ID`),
  KEY `dept_ID` (`dept_ID`),
  CONSTRAINT `undergraduate_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `undergraduate_ibfk_2` FOREIGN KEY (`dept_ID`) REFERENCES `Department` (`dept_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `User` (
  `user_ID` int NOT NULL,
  `first_Name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `middle_Name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_Name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `gender` enum('Male','Female','Other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `DOB` date NOT NULL,
  `street` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `state` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `zip_Code` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_Type` enum('Student','Faculty','Admin','StatStaff') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`user_ID`),
  CONSTRAINT `chk_user_type` CHECK ((`user_Type` in (_utf8mb4'Student',_utf8mb4'Faculty',_utf8mb4'Admin',_utf8mb4'StatStaff')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `User_Update_Log` (
  `update_ID` int NOT NULL AUTO_INCREMENT,
  `user_ID` int NOT NULL,
  `changed_By_User_ID` int DEFAULT NULL,
  `changed_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `changed_Field` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_Value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `new_Value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `user_Request_Reference` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`update_ID`),
  KEY `user_ID` (`user_ID`),
  KEY `changed_By_User_ID` (`changed_By_User_ID`),
  CONSTRAINT `user_update_log_ibfk_1` FOREIGN KEY (`user_ID`) REFERENCES `User` (`user_ID`),
  CONSTRAINT `user_update_log_ibfk_2` FOREIGN KEY (`changed_By_User_ID`) REFERENCES `User` (`user_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_section_seats` AS SELECT
 NULL AS `CRN`,
 NULL AS `semester_ID`,
 NULL AS `capacity`,
 NULL AS `enrolled`,
 NULL AS `seats_Remaining` */;
SET character_set_client = @saved_cs_client;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_student_official_grade_points` AS SELECT
 NULL AS `student_ID`,
 NULL AS `course_ID`,
 NULL AS `CRN`,
 NULL AS `Grade`,
 NULL AS `semester_ID`,
 NULL AS `semester_Name`,
 NULL AS `semester_Start`,
 NULL AS `grade_points` */;
SET character_set_client = @saved_cs_client;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Waitlist` (
  `waitlist_ID` int NOT NULL AUTO_INCREMENT,
  `student_ID` int NOT NULL,
  `CRN` int NOT NULL,
  `semester_ID` int NOT NULL,
  `position` int NOT NULL DEFAULT '0',
  `enrolled_At` datetime DEFAULT NULL,
  `created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`waitlist_ID`),
  UNIQUE KEY `uq_waitlist_student_crn_semester` (`student_ID`,`CRN`,`semester_ID`),
  KEY `semester_ID` (`semester_ID`),
  KEY `idx_waitlist_crn_semester` (`CRN`,`semester_ID`),
  KEY `idx_waitlist_student_active` (`student_ID`,`enrolled_At`),
  CONSTRAINT `waitlist_ibfk_1` FOREIGN KEY (`student_ID`) REFERENCES `Student` (`student_ID`),
  CONSTRAINT `waitlist_ibfk_2` FOREIGN KEY (`CRN`) REFERENCES `Course_Section` (`CRN`),
  CONSTRAINT `waitlist_ibfk_3` FOREIGN KEY (`semester_ID`) REFERENCES `Semester` (`semester_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE FUNCTION `academic_grade_points`(p_grade VARCHAR(5)) RETURNS decimal(3,1)
    NO SQL
    DETERMINISTIC
BEGIN
    RETURN CASE UPPER(TRIM(COALESCE(p_grade, '')))
        WHEN 'A' THEN 4.0
        WHEN 'A-' THEN 3.7
        WHEN 'B+' THEN 3.3
        WHEN 'B' THEN 3.0
        WHEN 'B-' THEN 2.7
        WHEN 'C+' THEN 2.3
        WHEN 'C' THEN 2.0
        WHEN 'C-' THEN 1.7
        WHEN 'D+' THEN 1.3
        WHEN 'D' THEN 1.0
        WHEN 'F' THEN 0.0
        ELSE NULL
    END;
END
;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
DELIMITER ;;
CREATE PROCEDURE `active_registration_change`(p_student INT, p_course VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                                            p_term INT, p_claim BOOLEAN)
BEGIN
    IF p_claim THEN
        INSERT INTO Active_Registration_Guard VALUES (p_student, p_course, p_term, 1)
        ON DUPLICATE KEY UPDATE registrations = registrations + 1;
    ELSE
        UPDATE Active_Registration_Guard SET registrations = registrations - 1
        WHERE student_ID = p_student AND course_ID = p_course AND semester_ID = p_term;
        IF ROW_COUNT() <> 1 THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Missing active registration guard';
        END IF;
        DELETE FROM Active_Registration_Guard WHERE student_ID = p_student
            AND course_ID = p_course AND semester_ID = p_term AND registrations = 0;
    END IF;
END
;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
DELIMITER ;;
CREATE PROCEDURE `active_registration_move`(p_old_student INT, p_old_crn INT,
                                           p_student INT, p_crn INT, p_term INT)
BEGIN
    DECLARE old_course, new_course VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    DECLARE old_term, new_term INT;
    DECLARE EXIT HANDLER FOR NOT FOUND SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Missing registration section';
    IF p_old_crn IS NOT NULL THEN
        SELECT IF(is_Cancelled = 0, course_ID, NULL), semester_ID INTO old_course, old_term
        FROM Course_Section WHERE CRN = p_old_crn FOR SHARE;
    END IF;
    IF p_crn IS NOT NULL THEN
        SELECT IF(is_Cancelled = 0, course_ID, NULL), semester_ID INTO new_course, new_term
        FROM Course_Section WHERE CRN = p_crn FOR SHARE;
        IF new_term <> p_term THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Enrollment term differs from section';
        END IF;
    END IF;
    IF NOT ((old_course <=> new_course) AND (old_term <=> new_term) AND (p_old_student <=> p_student)) THEN
        IF old_course IS NOT NULL THEN
            CALL active_registration_change(p_old_student, old_course, old_term, FALSE);
        END IF;
        IF new_course IS NOT NULL THEN
            CALL active_registration_change(p_student, new_course, new_term, TRUE);
        END IF;
    END IF;
END
;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
DELIMITER ;;
CREATE PROCEDURE `record_academic_event`(
    IN p_change_id CHAR(32),
    IN p_actor INT,
    IN p_action VARCHAR(32),
    IN p_entity_type VARCHAR(64),
    IN p_entity_id VARCHAR(64),
    IN p_before_payload MEDIUMTEXT,
    IN p_after_payload MEDIUMTEXT,
    IN p_source_reference VARCHAR(255),
    IN p_decided_at DATETIME,
    OUT p_event_id BIGINT UNSIGNED
)
BEGIN
    INSERT INTO Academic_Change_Event
        (change_ID, actor_User_ID, action, entity_Type, entity_ID,
         before_Payload, after_Payload, source_Reference, decided_At)
    VALUES (p_change_id, p_actor, p_action, p_entity_type, p_entity_id,
            p_before_payload, p_after_payload, p_source_reference, p_decided_at);
    SET p_event_id = LAST_INSERT_ID();
END
;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
DELIMITER ;;
CREATE PROCEDURE `validate_enrollment_eligibility`(
    IN p_student_ID INT,
    IN p_CRN INT,
    IN p_semester_ID INT,
    IN p_excluded_CRN INT
)
check_fall_2026: BEGIN
    DECLARE v_student_type VARCHAR(20);
    DECLARE v_student_year INT;
    DECLARE v_undergraduate_type VARCHAR(20);
    DECLARE v_course_ID VARCHAR(10);
    DECLARE v_course_type VARCHAR(20);
    DECLARE v_course_level TINYINT;
    DECLARE v_course_credits INT;
    DECLARE v_section_semester INT;
    DECLARE v_section_cancelled TINYINT;
    DECLARE v_max_credits INT;
    DECLARE v_existing_credits INT;
    DECLARE v_semester_name VARCHAR(50);
    DECLARE v_locked_student_ID INT;
    DECLARE v_prerequisite_failure TINYINT DEFAULT 0;

    SET v_semester_name = (
        SELECT semester_Name FROM Semester WHERE semester_ID = p_semester_ID LIMIT 1
    );
    IF v_semester_name NOT IN ('Fall 2026', 'Spring 2027') THEN
        LEAVE check_fall_2026;
    END IF;

    SELECT student_ID INTO v_locked_student_ID
    FROM Student WHERE student_ID = p_student_ID
    FOR UPDATE;
    SET v_student_type = (
        SELECT student_Type FROM Student WHERE student_ID = p_student_ID LIMIT 1
    );
    SET v_student_year = (
        SELECT student_Year FROM Student WHERE student_ID = p_student_ID LIMIT 1
    );
    SET v_course_ID = (
        SELECT course_ID FROM Course_Section WHERE CRN = p_CRN LIMIT 1
    );
    SET v_section_semester = (
        SELECT semester_ID FROM Course_Section WHERE CRN = p_CRN LIMIT 1
    );
    SET v_section_cancelled = (
        SELECT is_Cancelled FROM Course_Section WHERE CRN = p_CRN LIMIT 1
    );
    SET v_course_type = (
        SELECT course_Type FROM Course WHERE course_ID = v_course_ID LIMIT 1
    );
    SET v_course_level = (
        SELECT course_level FROM Course WHERE course_ID = v_course_ID LIMIT 1
    );
    SET v_course_credits = (
        SELECT course_Credits FROM Course WHERE course_ID = v_course_ID LIMIT 1
    );

    IF v_student_type IS NULL OR v_course_ID IS NULL
       OR v_section_semester IS NULL OR v_section_semester <> p_semester_ID THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Enrollment student, section, and semester must match existing records.';
    END IF;
    IF v_section_cancelled <> 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Students cannot enroll in a cancelled section.';
    END IF;
    IF v_student_type = 'Undergraduate' AND v_course_type = 'Graduate' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Undergraduate students cannot register for graduate courses.';
    END IF;
    IF v_student_type = 'Graduate' AND v_course_type = 'Undergraduate' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Graduate students cannot register for undergraduate courses.';
    END IF;
    IF v_student_type = 'Undergraduate' AND v_student_year < v_course_level THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Student year insufficient for this course level.';
    END IF;

    SELECT
        EXISTS (
            SELECT 1
            FROM Course_Prerequisite_Group pg
            JOIN Course_Prerequisite_Group_Member pm ON pm.group_ID = pg.group_ID
            WHERE pg.course_ID = v_course_ID
              AND (
                (pg.group_Operator = 'AND' AND NOT EXISTS (
                    SELECT 1
                    FROM v_student_official_grade_points g
                    JOIN Semester target ON target.semester_ID = p_semester_ID
                    WHERE g.student_ID = p_student_ID
                      AND g.course_ID = pm.prerequisite_course_ID
                      AND g.grade_points >= COALESCE(academic_grade_points(pm.min_Grade_Req), 99)
                      AND (
                        CASE
                          WHEN TRIM(g.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                           AND TRIM(target.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                          THEN
                            (CAST(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                              + IF(LOWER(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', 1)) = 'fall', 1, 0)
                            <
                            (CAST(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                              + IF(LOWER(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', 1)) = 'fall', 1, 0)
                          ELSE g.semester_Start IS NOT NULL
                               AND target.semester_Start IS NOT NULL
                               AND g.semester_Start < target.semester_Start
                        END
                      )
                ))
                OR
                (pg.group_Operator = 'OR' AND NOT EXISTS (
                    SELECT 1
                    FROM Course_Prerequisite_Group_Member pm_or
                    JOIN v_student_official_grade_points g
                      ON g.course_ID = pm_or.prerequisite_course_ID
                     AND g.student_ID = p_student_ID
                     AND g.grade_points >= COALESCE(academic_grade_points(pm_or.min_Grade_Req), 99)
                    JOIN Semester target ON target.semester_ID = p_semester_ID
                    WHERE pm_or.group_ID = pg.group_ID
                      AND (
                        CASE
                          WHEN TRIM(g.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                           AND TRIM(target.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                          THEN
                            (CAST(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                              + IF(LOWER(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', 1)) = 'fall', 1, 0)
                            <
                            (CAST(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                              + IF(LOWER(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', 1)) = 'fall', 1, 0)
                          ELSE g.semester_Start IS NOT NULL
                               AND target.semester_Start IS NOT NULL
                               AND g.semester_Start < target.semester_Start
                        END
                      )
                ))
              )
        )
        OR EXISTS (
            SELECT 1
            FROM Course_Prerequisite p
            WHERE p.course_ID = v_course_ID
              AND NOT EXISTS (
                  SELECT 1
                  FROM Course_Prerequisite_Group pg
                  JOIN Course_Prerequisite_Group_Member pm
                    ON pm.group_ID = pg.group_ID
                   AND pm.prerequisite_course_ID = p.prerequisite_course_ID
                  WHERE pg.course_ID = p.course_ID
              )
              AND NOT EXISTS (
                  SELECT 1
                  FROM v_student_official_grade_points g
                  JOIN Semester target ON target.semester_ID = p_semester_ID
                  WHERE g.student_ID = p_student_ID
                    AND g.course_ID = p.prerequisite_course_ID
                    AND g.grade_points >= COALESCE(academic_grade_points(p.min_Grade_Req), 99)
                    AND (
                      CASE
                        WHEN TRIM(g.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                         AND TRIM(target.semester_Name) REGEXP '^(Spring|Fall) [0-9][0-9][0-9][0-9]$'
                        THEN
                          (CAST(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                            + IF(LOWER(SUBSTRING_INDEX(TRIM(g.semester_Name), ' ', 1)) = 'fall', 1, 0)
                          <
                          (CAST(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', -1) AS UNSIGNED) * 2)
                            + IF(LOWER(SUBSTRING_INDEX(TRIM(target.semester_Name), ' ', 1)) = 'fall', 1, 0)
                        ELSE g.semester_Start IS NOT NULL
                             AND target.semester_Start IS NOT NULL
                             AND g.semester_Start < target.semester_Start
                      END
                    )
              )
        )
    INTO v_prerequisite_failure;

    IF v_prerequisite_failure = 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Required prerequisite or minimum grade has not been met.';
    END IF;

    IF v_student_type = 'Undergraduate' THEN
        SET v_undergraduate_type = (
            SELECT undergraduate_student_Type
            FROM Undergraduate
            WHERE student_ID = p_student_ID
            LIMIT 1
        );
        IF v_undergraduate_type = 'Full-Time' THEN
            SET v_max_credits = (
                SELECT max_Credits FROM Full_Time_Undergraduate
                WHERE student_ID = p_student_ID LIMIT 1
            );
        ELSEIF v_undergraduate_type = 'Part-Time' THEN
            SET v_max_credits = (
                SELECT max_Credits FROM Part_Time_Undergraduate
                WHERE student_ID = p_student_ID LIMIT 1
            );
        ELSE
            SET v_max_credits = NULL;
        END IF;

        IF v_max_credits IS NULL THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Undergraduate subtype and credit limit must be recorded before enrollment.';
        END IF;

        SELECT COALESCE(SUM(c.course_Credits), 0) INTO v_existing_credits
        FROM Enrollment e
        JOIN Course_Section cs ON cs.CRN = e.CRN AND cs.semester_ID = e.semester_ID
        JOIN Course c ON c.course_ID = cs.course_ID
        WHERE e.student_ID = p_student_ID
          AND e.semester_ID = p_semester_ID
          AND cs.is_Cancelled = 0
          AND e.CRN <> p_CRN
          AND (p_excluded_CRN IS NULL OR e.CRN <> p_excluded_CRN);

        IF v_existing_credits + v_course_credits > v_max_credits THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Enrollment would exceed the undergraduate semester credit limit.';
        END IF;
    END IF;
END
;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE PROCEDURE `validate_fall_course_section_assignment`(
    IN p_CRN INT,
    IN p_course_ID VARCHAR(10),
    IN p_faculty_ID INT,
    IN p_semester_ID INT,
    IN p_time_Slot_ID INT,
    IN p_time_Slot_ID_2 INT,
    IN p_is_Cancelled TINYINT
)
BEGIN
    DECLARE v_semester_name VARCHAR(50);
    DECLARE v_course_type VARCHAR(20);
    DECLARE v_course_dept INT;
    DECLARE v_faculty_type VARCHAR(20);
    DECLARE v_teaching_level VARCHAR(20);
    DECLARE v_user_type VARCHAR(20);
    DECLARE v_user_active TINYINT;
    DECLARE v_dept_match INT DEFAULT 0;
    DECLARE v_limit INT;
    DECLARE v_current_load INT;
    DECLARE v_conflicts INT;

    SET v_semester_name = (
        SELECT semester_Name FROM Semester WHERE semester_ID = p_semester_ID LIMIT 1
    );
    IF v_semester_name = 'Fall 2026' AND p_is_Cancelled = 0 THEN
        SET v_course_type = (
            SELECT course_Type FROM Course WHERE course_ID = p_course_ID LIMIT 1
        );
        SET v_course_dept = (
            SELECT dept_ID FROM Course WHERE course_ID = p_course_ID LIMIT 1
        );
        SET v_faculty_type = (
            SELECT faculty_Type FROM Faculty WHERE faculty_ID = p_faculty_ID LIMIT 1 FOR UPDATE
        );
        SET v_teaching_level = (
            SELECT teaching_Level
            FROM Faculty_Operational_Teaching_Level
            WHERE faculty_ID = p_faculty_ID AND semester_ID = p_semester_ID
              AND is_Active = 1
            LIMIT 1
        );
        SET v_user_type = (
            SELECT user_Type FROM User WHERE user_ID = p_faculty_ID LIMIT 1
        );
        SET v_user_active = (
            SELECT is_active FROM User WHERE user_ID = p_faculty_ID LIMIT 1
        );
        SET v_dept_match = EXISTS (
            SELECT 1
            FROM Faculty_Operational_Affiliation o
            WHERE o.faculty_ID = p_faculty_ID
              AND o.semester_ID = p_semester_ID
              AND o.dept_ID = v_course_dept
              AND o.is_Active = 1
        );

        IF v_course_type IS NULL OR v_faculty_type IS NULL
           OR v_user_type <> 'Faculty' OR v_user_active <> 1 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Fall 2026 section must have an active faculty account and valid course.';
        END IF;
        IF v_teaching_level IS NULL
           OR (v_teaching_level <> 'Both' AND v_teaching_level <> v_course_type) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Faculty is not approved to teach this Fall 2026 course level.';
        END IF;
        IF v_dept_match = 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Faculty lacks an approved Fall 2026 affiliation with the course department.';
        END IF;

        SET v_limit = IF(v_faculty_type = 'Full-Time', 2, 1);
        SELECT COUNT(*) INTO v_current_load
        FROM Course_Section cs
        WHERE cs.semester_ID = p_semester_ID
          AND cs.faculty_ID = p_faculty_ID
          AND cs.is_Cancelled = 0
          AND cs.CRN <> p_CRN;
        IF v_current_load >= v_limit THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Faculty section assignment exceeds the Fall 2026 workload cap.';
        END IF;

        SELECT COUNT(*) INTO v_conflicts
        FROM Course_Section existing
        JOIN Time_Slot_Day existing_day
          ON existing_day.time_Slot_ID IN (existing.time_Slot_ID, existing.time_Slot_ID_2)
        JOIN Time_Slot_Period existing_slot_period
          ON existing_slot_period.time_Slot_ID = existing_day.time_Slot_ID
        JOIN Period existing_period
          ON existing_period.period_ID = existing_slot_period.period_ID
        JOIN Time_Slot_Day proposed_day
          ON proposed_day.time_Slot_ID IN (p_time_Slot_ID, p_time_Slot_ID_2)
        JOIN Time_Slot_Period proposed_slot_period
          ON proposed_slot_period.time_Slot_ID = proposed_day.time_Slot_ID
        JOIN Period proposed_period
          ON proposed_period.period_ID = proposed_slot_period.period_ID
        WHERE existing.semester_ID = p_semester_ID
          AND existing.faculty_ID = p_faculty_ID
          AND existing.is_Cancelled = 0
          AND existing.CRN <> p_CRN
          AND existing_day.day_ID = proposed_day.day_ID
          AND existing_period.start_Time < proposed_period.end_Time
          AND existing_period.end_Time > proposed_period.start_Time;
        IF v_conflicts > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Faculty has an overlapping Fall 2026 section.';
        END IF;
    END IF;
END
;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50001 DROP VIEW IF EXISTS `v_section_seats`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY DEFINER */
/*!50001 VIEW `v_section_seats` AS select `cs`.`CRN` AS `CRN`,`cs`.`semester_ID` AS `semester_ID`,coalesce(`l`.`avail_Seats`,`b`.`no_Of_Workstations`,0) AS `capacity`,(select count(0) from `enrollment` `e` where (`e`.`CRN` = `cs`.`CRN`)) AS `enrolled`,greatest((coalesce(`l`.`avail_Seats`,`b`.`no_Of_Workstations`,0) - (select count(0) from `enrollment` `e` where (`e`.`CRN` = `cs`.`CRN`))),0) AS `seats_Remaining` from ((`course_section` `cs` left join `lecture` `l` on((`l`.`lecture_ID` = `cs`.`lecture_ID`))) left join `lab` `b` on((`b`.`lab_ID` = `cs`.`lab_ID`))) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!50001 DROP VIEW IF EXISTS `v_student_official_grade_points`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 SQL SECURITY INVOKER */
/*!50001 VIEW `v_student_official_grade_points` AS select `sh`.`student_ID` AS `student_ID`,`sh`.`course_ID` AS `course_ID`,`sh`.`CRN` AS `CRN`,`sh`.`Grade` AS `Grade`,`sh`.`semester_ID` AS `semester_ID`,`s`.`semester_Name` AS `semester_Name`,`s`.`semester_Start` AS `semester_Start`,`academic_grade_points`(`sh`.`Grade`) AS `grade_points` from (`student_history` `sh` join `semester` `s` on((`s`.`semester_ID` = `sh`.`semester_ID`))) where exists(select 1 from `overall_grade` `og` where ((`og`.`student_ID` = `sh`.`student_ID`) and (`og`.`CRN` = `sh`.`CRN`) and (`og`.`is_Published` = 1))) is false union all select `og`.`student_ID` AS `student_ID`,`cs`.`course_ID` AS `course_ID`,`og`.`CRN` AS `CRN`,`og`.`overall_Grade` AS `Grade`,`cs`.`semester_ID` AS `semester_ID`,`s`.`semester_Name` AS `semester_Name`,`s`.`semester_Start` AS `semester_Start`,`academic_grade_points`(`og`.`overall_Grade`) AS `grade_points` from ((`overall_grade` `og` join `course_section` `cs` on((`cs`.`CRN` = `og`.`CRN`))) join `semester` `s` on((`s`.`semester_ID` = `cs`.`semester_ID`))) where ((`og`.`is_Published` = 1) and (`og`.`overall_Grade` is not null)) union all select `tc`.`student_ID` AS `student_ID`,`tc`.`course_ID` AS `course_ID`,NULL AS `CRN`,`tc`.`transfer_Grade` AS `Grade`,`s`.`semester_ID` AS `semester_ID`,`s`.`semester_Name` AS `semester_Name`,`s`.`semester_Start` AS `semester_Start`,`academic_grade_points`(`tc`.`transfer_Grade`) AS `grade_points` from (`student_transfer_credit` `tc` join `semester` `s` on((`s`.`semester_Name` = `tc`.`source_Term`))) where (`tc`.`is_Approved` = 1) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;
