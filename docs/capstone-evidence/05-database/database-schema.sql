-- Actual migrated dtc_testing schema; no data; read-only SHOW CREATE TABLE extraction
CREATE TABLE `academic_import_batches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(32) NOT NULL,
  `import_type` varchar(20) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'previewed',
  `imported_by` bigint(20) unsigned DEFAULT NULL,
  `source_path` varchar(255) NOT NULL,
  `source_sha256` varchar(64) NOT NULL,
  `report_path` varchar(255) DEFAULT NULL,
  `total_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `valid_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `invalid_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `existing_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `created_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `skipped_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `failed_rows` int(10) unsigned NOT NULL DEFAULT 0,
  `expires_at` timestamp NULL DEFAULT NULL,
  `previewed_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `academic_import_batches_reference_unique` (`reference`),
  KEY `academic_import_batches_imported_by_foreign` (`imported_by`),
  KEY `academic_import_batches_status_expires_at_index` (`status`,`expires_at`),
  KEY `academic_import_batches_import_type_created_at_index` (`import_type`,`created_at`),
  CONSTRAINT `academic_import_batches_imported_by_foreign` FOREIGN KEY (`imported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `academic_import_batch_profiles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `academic_import_batch_id` bigint(20) unsigned NOT NULL,
  `student_profile_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `import_batch_profile_pair_unique` (`academic_import_batch_id`,`student_profile_id`),
  UNIQUE KEY `academic_import_batch_profiles_student_profile_id_unique` (`student_profile_id`),
  CONSTRAINT `academic_import_batch_profiles_academic_import_batch_id_foreign` FOREIGN KEY (`academic_import_batch_id`) REFERENCES `academic_import_batches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `academic_import_batch_profiles_student_profile_id_foreign` FOREIGN KEY (`student_profile_id`) REFERENCES `student_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `applications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference_no` varchar(255) NOT NULL,
  `program_id` bigint(20) unsigned NOT NULL,
  `academic_status` enum('new_student','transferee','shiftee','returnee','cross_enrollee') NOT NULL DEFAULT 'new_student',
  `first_name` varchar(255) NOT NULL,
  `last_name` varchar(255) NOT NULL,
  `middle_name` varchar(255) DEFAULT NULL,
  `gender` enum('male','female') DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `current_address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `province` varchar(255) DEFAULT NULL,
  `postal_code` varchar(255) DEFAULT NULL,
  `country` varchar(255) DEFAULT 'Philippines',
  `birthdate` date DEFAULT NULL,
  `birth_place` varchar(255) DEFAULT NULL,
  `religion` varchar(255) DEFAULT NULL,
  `nationality` varchar(255) DEFAULT 'Filipino',
  `lrn` varchar(255) DEFAULT NULL,
  `marital_status` enum('single','married','divorced','widowed') DEFAULT NULL,
  `guardian_name` varchar(255) DEFAULT NULL,
  `guardian_contact` varchar(255) DEFAULT NULL,
  `father_name` varchar(255) DEFAULT NULL,
  `father_occupation` varchar(255) DEFAULT NULL,
  `mother_name` varchar(255) DEFAULT NULL,
  `mother_occupation` varchar(255) DEFAULT NULL,
  `parent_address` varchar(255) DEFAULT NULL,
  `parent_contact` varchar(255) DEFAULT NULL,
  `spouse_name` varchar(255) DEFAULT NULL,
  `occupation` varchar(255) DEFAULT NULL,
  `disability` varchar(255) DEFAULT NULL,
  `pwd_id` varchar(255) DEFAULT NULL,
  `status` enum('submitted','under_review','revision_required','approved','rejected','cancelled') NOT NULL DEFAULT 'submitted',
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `duplicate_review_outcome` varchar(30) DEFAULT NULL,
  `duplicate_reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `duplicate_reviewed_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `confirmation_token_hash` char(64) DEFAULT NULL,
  `confirmation_token_expires_at` timestamp NULL DEFAULT NULL,
  `submission_token_hash` varchar(64) DEFAULT NULL,
  `education_level` varchar(100) DEFAULT NULL,
  `education_status` varchar(100) DEFAULT NULL,
  `most_recent_school` varchar(255) DEFAULT NULL,
  `school_year_completed` varchar(30) DEFAULT NULL,
  `school_location` varchar(255) DEFAULT NULL,
  `shs_strand` varchar(100) DEFAULT NULL,
  `previous_program` varchar(255) DEFAULT NULL,
  `last_year_level` varchar(100) DEFAULT NULL,
  `home_institution` varchar(255) DEFAULT NULL,
  `home_program` varchar(255) DEFAULT NULL,
  `honorific` varchar(20) DEFAULT NULL,
  `suffix` varchar(20) DEFAULT NULL,
  `region` varchar(255) DEFAULT NULL,
  `barangay` varchar(255) DEFAULT NULL,
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `region_code` varchar(10) DEFAULT NULL,
  `province_code` varchar(10) DEFAULT NULL,
  `city_code` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `applications_reference_no_unique` (`reference_no`),
  UNIQUE KEY `applications_confirmation_token_hash_unique` (`confirmation_token_hash`),
  UNIQUE KEY `applications_submission_token_hash_unique` (`submission_token_hash`),
  KEY `applications_program_id_foreign` (`program_id`),
  KEY `applications_reviewed_by_foreign` (`reviewed_by`),
  KEY `applications_user_id_foreign` (`user_id`),
  KEY `applications_status_index` (`status`),
  KEY `applications_email_index` (`email`),
  KEY `applications_duplicate_reviewed_by_foreign` (`duplicate_reviewed_by`),
  CONSTRAINT `applications_duplicate_reviewed_by_foreign` FOREIGN KEY (`duplicate_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `applications_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`),
  CONSTRAINT `applications_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `applications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `application_cancellation_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `requested_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `previous_status` varchar(32) NOT NULL,
  `status` varchar(16) NOT NULL DEFAULT 'pending',
  `reason` varchar(500) NOT NULL,
  `review_remarks` varchar(500) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `application_cancellation_requests_requested_by_foreign` (`requested_by`),
  KEY `application_cancellation_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `app_cancel_requests_app_status_idx` (`application_id`,`status`),
  CONSTRAINT `application_cancellation_requests_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`),
  CONSTRAINT `application_cancellation_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `application_cancellation_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `application_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `document_type` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(255) DEFAULT NULL,
  `size_bytes` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `application_documents_application_id_document_type_index` (`application_id`,`document_type`),
  CONSTRAINT `application_documents_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `application_email_changes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `application_id` bigint(20) unsigned NOT NULL,
  `old_email` varchar(255) NOT NULL,
  `new_email` varchar(255) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `verified_at` timestamp NULL DEFAULT NULL,
  `previous_remarks` text DEFAULT NULL,
  `previous_reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `previous_reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `application_email_changes_token_hash_unique` (`token_hash`),
  KEY `application_email_changes_previous_reviewed_by_foreign` (`previous_reviewed_by`),
  KEY `application_email_changes_application_id_created_at_index` (`application_id`,`created_at`),
  CONSTRAINT `application_email_changes_application_id_foreign` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `application_email_changes_previous_reviewed_by_foreign` FOREIGN KEY (`previous_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `appointment_service_id` bigint(20) unsigned DEFAULT NULL,
  `appointment_slot_id` bigint(20) unsigned NOT NULL,
  `document_type` varchar(255) NOT NULL,
  `purpose` text DEFAULT NULL,
  `status` enum('pending','confirmed','checked_in','completed','cancelled','rejected','no_show') NOT NULL DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `visit_type` varchar(20) NOT NULL DEFAULT 'legacy',
  `completed_at` timestamp NULL DEFAULT NULL,
  `completed_by` bigint(20) unsigned DEFAULT NULL,
  `lifecycle_version` bigint(20) unsigned NOT NULL DEFAULT 0,
  `previous_appointment_id` bigint(20) unsigned DEFAULT NULL,
  `reference_number` varchar(50) DEFAULT NULL,
  `confirmed_by` bigint(20) unsigned DEFAULT NULL,
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `checked_in_by` bigint(20) unsigned DEFAULT NULL,
  `checked_in_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `rejection_reason` varchar(255) DEFAULT NULL,
  `staff_remarks` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointments_previous_appointment_id_unique` (`previous_appointment_id`),
  UNIQUE KEY `appointments_reference_number_unique` (`reference_number`),
  KEY `appointments_user_id_foreign` (`user_id`),
  KEY `appointments_appointment_slot_id_foreign` (`appointment_slot_id`),
  KEY `appointments_completed_by_foreign` (`completed_by`),
  KEY `appointments_visit_type_status_index` (`visit_type`,`status`),
  KEY `appointments_appointment_service_id_foreign` (`appointment_service_id`),
  KEY `appointments_confirmed_by_foreign` (`confirmed_by`),
  KEY `appointments_checked_in_by_foreign` (`checked_in_by`),
  CONSTRAINT `appointments_appointment_service_id_foreign` FOREIGN KEY (`appointment_service_id`) REFERENCES `appointment_services` (`id`),
  CONSTRAINT `appointments_appointment_slot_id_foreign` FOREIGN KEY (`appointment_slot_id`) REFERENCES `appointment_slots` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_checked_in_by_foreign` FOREIGN KEY (`checked_in_by`) REFERENCES `users` (`id`),
  CONSTRAINT `appointments_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `appointments_confirmed_by_foreign` FOREIGN KEY (`confirmed_by`) REFERENCES `users` (`id`),
  CONSTRAINT `appointments_previous_appointment_id_foreign` FOREIGN KEY (`previous_appointment_id`) REFERENCES `appointments` (`id`),
  CONSTRAINT `appointments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_disruptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `office_closure_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `notification_key` varchar(120) NOT NULL,
  `notification_status` varchar(20) NOT NULL DEFAULT 'pending',
  `notification_attempts` int(10) unsigned NOT NULL DEFAULT 0,
  `notification_available_at` timestamp NULL DEFAULT NULL,
  `notification_last_error` text DEFAULT NULL,
  `notified_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `resolved_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_disruptions_visit_closure_unique` (`appointment_id`,`office_closure_id`),
  UNIQUE KEY `appointment_disruptions_notification_key_unique` (`notification_key`),
  KEY `appointment_disruptions_office_closure_id_foreign` (`office_closure_id`),
  KEY `appointment_disruptions_resolved_by_foreign` (`resolved_by`),
  KEY `appointment_disruptions_notification_retry_index` (`notification_status`,`notification_available_at`),
  CONSTRAINT `appointment_disruptions_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`),
  CONSTRAINT `appointment_disruptions_office_closure_id_foreign` FOREIGN KEY (`office_closure_id`) REFERENCES `office_closures` (`id`),
  CONSTRAINT `appointment_disruptions_resolved_by_foreign` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_document_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `document_request_id` bigint(20) unsigned NOT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `released_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `resolution` varchar(20) DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `resolved_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_document_items_visit_document_unique` (`appointment_id`,`document_request_id`),
  KEY `appointment_document_items_document_request_id_foreign` (`document_request_id`),
  KEY `appointment_document_items_released_by_foreign` (`released_by`),
  KEY `appointment_document_items_resolved_by_foreign` (`resolved_by`),
  CONSTRAINT `appointment_document_items_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`),
  CONSTRAINT `appointment_document_items_document_request_id_foreign` FOREIGN KEY (`document_request_id`) REFERENCES `document_requests` (`id`),
  CONSTRAINT `appointment_document_items_released_by_foreign` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`),
  CONSTRAINT `appointment_document_items_resolved_by_foreign` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_lifecycle_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `actor_id` bigint(20) unsigned NOT NULL,
  `operation_key` char(36) NOT NULL,
  `request_fingerprint` char(64) NOT NULL,
  `action` varchar(60) NOT NULL,
  `previous_version` bigint(20) unsigned DEFAULT NULL,
  `resulting_version` bigint(20) unsigned NOT NULL,
  `document_item_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`document_item_ids`)),
  `before` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`before`)),
  `after` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`after`)),
  `outcome` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`outcome`)),
  `reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_lifecycle_events_operation_key_unique` (`operation_key`),
  KEY `appointment_lifecycle_events_actor_id_foreign` (`actor_id`),
  KEY `appointment_lifecycle_events_appointment_id_id_index` (`appointment_id`,`id`),
  CONSTRAINT `appointment_lifecycle_events_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `appointment_lifecycle_events_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` bigint(20) unsigned NOT NULL,
  `is_document_bundle` tinyint(1) NOT NULL DEFAULT 0,
  `payment_method` varchar(255) NOT NULL DEFAULT 'walk_in',
  `reference_number` varchar(255) DEFAULT NULL,
  `proof_of_payment` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `amount` decimal(8,2) NOT NULL DEFAULT 0.00,
  `receipt_no` varchar(255) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `appointment_payments_appointment_id_foreign` (`appointment_id`),
  KEY `appointment_payments_verified_by_foreign` (`verified_by`),
  CONSTRAINT `appointment_payments_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointment_payments_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `eligible_roles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`eligible_roles`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `requires_approval` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `appointment_services_slug_unique` (`slug`),
  UNIQUE KEY `appointment_services_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appointment_slots` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `max_bookings` int(11) NOT NULL DEFAULT 5,
  `source` varchar(20) NOT NULL DEFAULT 'manual',
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `appointment_slots_date_start_time_end_time_index` (`date`,`start_time`,`end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `backup_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `filename` varchar(255) NOT NULL,
  `size` bigint(20) NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL DEFAULT 'completed',
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `backup_logs_created_by_foreign` (`created_by`),
  CONSTRAINT `backup_logs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `certificates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `class_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `course_subject_id` bigint(20) unsigned NOT NULL,
  `section_code` varchar(30) DEFAULT NULL,
  `school_year` varchar(20) DEFAULT NULL,
  `semester` tinyint(3) unsigned DEFAULT NULL,
  `capacity` smallint(5) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `requires_irregular` tinyint(1) DEFAULT NULL,
  `hosting_program_id` bigint(20) unsigned DEFAULT NULL,
  `day_pattern` varchar(255) NOT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `room` varchar(255) NOT NULL DEFAULT 'TBA',
  `instructor_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `timetable_draft_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `class_schedules_section_term_unique` (`course_subject_id`,`section_code`,`school_year`,`semester`),
  KEY `class_schedules_hosting_program_id_foreign` (`hosting_program_id`),
  KEY `class_schedules_course_subject_lookup_index` (`course_subject_id`),
  KEY `class_schedules_term_active_index` (`school_year`,`semester`,`is_active`),
  KEY `class_schedules_timetable_draft_id_foreign` (`timetable_draft_id`),
  CONSTRAINT `class_schedules_course_subject_id_foreign` FOREIGN KEY (`course_subject_id`) REFERENCES `course_subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_schedules_hosting_program_id_foreign` FOREIGN KEY (`hosting_program_id`) REFERENCES `programs` (`id`),
  CONSTRAINT `class_schedules_timetable_draft_id_foreign` FOREIGN KEY (`timetable_draft_id`) REFERENCES `timetable_drafts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_subjects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_id` bigint(20) unsigned NOT NULL,
  `subject_code` varchar(255) NOT NULL,
  `subject_name` varchar(255) NOT NULL,
  `classification` varchar(255) NOT NULL DEFAULT 'unclassified',
  `units` decimal(3,1) NOT NULL DEFAULT 3.0,
  `year_level` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `course_subjects_program_id_foreign` (`program_id`),
  CONSTRAINT `course_subjects_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_subject_equivalencies` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `source_subject_id` bigint(20) unsigned NOT NULL,
  `equivalent_subject_id` bigint(20) unsigned NOT NULL,
  `approved_by` bigint(20) unsigned NOT NULL,
  `approval_reason` text NOT NULL,
  `requires_irregular` tinyint(1) NOT NULL,
  `approved_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_subject_equivalencies_pair_unique` (`source_subject_id`,`equivalent_subject_id`),
  KEY `course_subject_equivalencies_equivalent_subject_id_foreign` (`equivalent_subject_id`),
  KEY `course_subject_equivalencies_approved_by_foreign` (`approved_by`),
  CONSTRAINT `course_subject_equivalencies_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `course_subject_equivalencies_equivalent_subject_id_foreign` FOREIGN KEY (`equivalent_subject_id`) REFERENCES `course_subjects` (`id`),
  CONSTRAINT `course_subject_equivalencies_source_subject_id_foreign` FOREIGN KEY (`source_subject_id`) REFERENCES `course_subjects` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `credited_subjects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `enrollment_id` bigint(20) unsigned NOT NULL,
  `course_subject_id` bigint(20) unsigned NOT NULL,
  `equivalent_subject` varchar(255) DEFAULT NULL,
  `equivalent_school` varchar(255) DEFAULT NULL,
  `credited_units` decimal(3,1) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `credited_subjects_enrollment_id_course_subject_id_unique` (`enrollment_id`,`course_subject_id`),
  KEY `credited_subjects_course_subject_id_foreign` (`course_subject_id`),
  KEY `credited_subjects_approved_by_foreign` (`approved_by`),
  CONSTRAINT `credited_subjects_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `credited_subjects_course_subject_id_foreign` FOREIGN KEY (`course_subject_id`) REFERENCES `course_subjects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `credited_subjects_enrollment_id_foreign` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `document_payment_notification_outbox` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_key` varchar(120) NOT NULL,
  `document_request_id` bigint(20) unsigned NOT NULL,
  `recipient_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`recipient_ids`)),
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'success',
  `link` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `max_attempts` tinyint(3) unsigned NOT NULL DEFAULT 8,
  `available_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `delivered_at` timestamp NULL DEFAULT NULL,
  `last_error` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `document_payment_notification_outbox_event_key_unique` (`event_key`),
  KEY `document_payment_notification_outbox_document_request_id_index` (`document_request_id`),
  KEY `document_payment_notification_outbox_status_index` (`status`),
  KEY `document_payment_notification_outbox_available_at_index` (`available_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `document_payment_proofs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_request_id` bigint(20) unsigned DEFAULT NULL,
  `appointment_payment_id` bigint(20) unsigned DEFAULT NULL,
  `path` varchar(255) NOT NULL,
  `reference_number` varchar(255) DEFAULT NULL,
  `submitted_by` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `document_payment_proofs_submitted_by_foreign` (`submitted_by`),
  KEY `document_payment_proofs_reviewed_by_foreign` (`reviewed_by`),
  KEY `document_payment_proofs_document_request_id_status_index` (`document_request_id`,`status`),
  KEY `document_payment_proofs_appointment_payment_id_status_index` (`appointment_payment_id`,`status`),
  CONSTRAINT `document_payment_proofs_appointment_payment_id_foreign` FOREIGN KEY (`appointment_payment_id`) REFERENCES `appointment_payments` (`id`),
  CONSTRAINT `document_payment_proofs_document_request_id_foreign` FOREIGN KEY (`document_request_id`) REFERENCES `document_requests` (`id`),
  CONSTRAINT `document_payment_proofs_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `document_payment_proofs_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `document_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `appointment_id` bigint(20) unsigned DEFAULT NULL,
  `document_type` varchar(255) NOT NULL,
  `copies` int(11) NOT NULL DEFAULT 1,
  `purpose` text DEFAULT NULL,
  `status` enum('submitted','processing','ready','released','cancelled') NOT NULL DEFAULT 'submitted',
  `fee` decimal(8,2) NOT NULL DEFAULT 0.00,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `payment_method` varchar(255) NOT NULL DEFAULT 'walk_in',
  `payment_status` varchar(255) NOT NULL DEFAULT 'unpaid',
  `amount_received` decimal(8,2) DEFAULT NULL,
  `reference_number` varchar(255) DEFAULT NULL,
  `proof_of_payment` varchar(255) DEFAULT NULL,
  `receipt_no` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `payment_submitted_at` timestamp NULL DEFAULT NULL,
  `payment_rejection_reason` text DEFAULT NULL,
  `rejected_by` bigint(20) unsigned DEFAULT NULL,
  `rejected_at` timestamp NULL DEFAULT NULL,
  `payment_appointment_id` bigint(20) unsigned DEFAULT NULL,
  `pending_claim_appointment_id` bigint(20) unsigned DEFAULT NULL,
  `released_at` timestamp NULL DEFAULT NULL,
  `released_by` bigint(20) unsigned DEFAULT NULL,
  `assessment_required` tinyint(1) NOT NULL DEFAULT 0,
  `assessment_status` varchar(20) DEFAULT NULL,
  `requirements_notes` text DEFAULT NULL,
  `assessed_fee` decimal(10,2) DEFAULT NULL,
  `assessed_by` bigint(20) unsigned DEFAULT NULL,
  `assessed_at` timestamp NULL DEFAULT NULL,
  `assessment_version` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `document_requests_user_id_foreign` (`user_id`),
  KEY `document_requests_appointment_id_foreign` (`appointment_id`),
  KEY `document_requests_verified_by_foreign` (`verified_by`),
  KEY `document_requests_rejected_by_foreign` (`rejected_by`),
  KEY `document_requests_payment_appointment_id_foreign` (`payment_appointment_id`),
  KEY `document_requests_pending_claim_appointment_id_foreign` (`pending_claim_appointment_id`),
  KEY `document_requests_released_by_foreign` (`released_by`),
  KEY `document_requests_assessed_by_foreign` (`assessed_by`),
  CONSTRAINT `document_requests_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `document_requests_assessed_by_foreign` FOREIGN KEY (`assessed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `document_requests_payment_appointment_id_foreign` FOREIGN KEY (`payment_appointment_id`) REFERENCES `appointments` (`id`),
  CONSTRAINT `document_requests_pending_claim_appointment_id_foreign` FOREIGN KEY (`pending_claim_appointment_id`) REFERENCES `appointments` (`id`),
  CONSTRAINT `document_requests_rejected_by_foreign` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `document_requests_released_by_foreign` FOREIGN KEY (`released_by`) REFERENCES `users` (`id`),
  CONSTRAINT `document_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `document_requests_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `document_workflow_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` bigint(20) unsigned NOT NULL,
  `operation_key` char(36) NOT NULL,
  `request_fingerprint` char(64) NOT NULL,
  `action` varchar(60) NOT NULL,
  `document_request_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`document_request_ids`)),
  `before` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`before`)),
  `after` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`after`)),
  `outcome` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`outcome`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `document_workflow_events_operation_key_unique` (`operation_key`),
  KEY `document_workflow_events_actor_id_foreign` (`actor_id`),
  KEY `document_workflow_events_action_id_index` (`action`,`id`),
  CONSTRAINT `document_workflow_events_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enrollments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `program_id` bigint(20) unsigned NOT NULL,
  `year_level` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `school_year` varchar(20) DEFAULT NULL,
  `is_irregular` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'True if the student is taking subjects outside their normal year-level curriculum this semester.',
  `subject_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`subject_ids`)),
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `requires_section_assignment` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `enrollments_user_id_foreign` (`user_id`),
  KEY `enrollments_program_id_foreign` (`program_id`),
  CONSTRAINT `enrollments_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`),
  CONSTRAINT `enrollments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enrollment_replacement_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned NOT NULL,
  `original_subject_id` bigint(20) unsigned NOT NULL,
  `original_schedule_id` bigint(20) unsigned DEFAULT NULL,
  `selected_schedule_id` bigint(20) unsigned DEFAULT NULL,
  `equivalency_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `enrollment_replacement_items_subject_unique` (`request_id`,`original_subject_id`),
  KEY `enrollment_replacement_items_original_subject_id_foreign` (`original_subject_id`),
  KEY `enrollment_replacement_items_original_schedule_id_foreign` (`original_schedule_id`),
  KEY `enrollment_replacement_items_selected_schedule_id_foreign` (`selected_schedule_id`),
  KEY `enrollment_replacement_items_equivalency_id_foreign` (`equivalency_id`),
  CONSTRAINT `enrollment_replacement_items_equivalency_id_foreign` FOREIGN KEY (`equivalency_id`) REFERENCES `course_subject_equivalencies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `enrollment_replacement_items_original_schedule_id_foreign` FOREIGN KEY (`original_schedule_id`) REFERENCES `class_schedules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `enrollment_replacement_items_original_subject_id_foreign` FOREIGN KEY (`original_subject_id`) REFERENCES `course_subjects` (`id`),
  CONSTRAINT `enrollment_replacement_items_request_id_foreign` FOREIGN KEY (`request_id`) REFERENCES `enrollment_replacement_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `enrollment_replacement_items_selected_schedule_id_foreign` FOREIGN KEY (`selected_schedule_id`) REFERENCES `class_schedules` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enrollment_replacement_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `enrollment_id` bigint(20) unsigned NOT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'open',
  `reason` text NOT NULL,
  `baseline_is_irregular` tinyint(1) DEFAULT NULL,
  `student_reason` text DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `enrollment_replacement_requests_requested_by_foreign` (`requested_by`),
  KEY `enrollment_replacement_requests_state_index` (`enrollment_id`,`status`),
  CONSTRAINT `enrollment_replacement_requests_enrollment_id_foreign` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`),
  CONSTRAINT `enrollment_replacement_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enrollment_subject_offerings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `enrollment_id` bigint(20) unsigned NOT NULL,
  `curriculum_subject_id` bigint(20) unsigned NOT NULL,
  `class_schedule_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `enrollment_subject_offerings_subject_unique` (`enrollment_id`,`curriculum_subject_id`),
  KEY `enrollment_subject_offerings_curriculum_subject_id_foreign` (`curriculum_subject_id`),
  KEY `enrollment_subject_offerings_capacity_index` (`class_schedule_id`,`enrollment_id`),
  CONSTRAINT `enrollment_subject_offerings_class_schedule_id_foreign` FOREIGN KEY (`class_schedule_id`) REFERENCES `class_schedules` (`id`),
  CONSTRAINT `enrollment_subject_offerings_curriculum_subject_id_foreign` FOREIGN KEY (`curriculum_subject_id`) REFERENCES `course_subjects` (`id`),
  CONSTRAINT `enrollment_subject_offerings_enrollment_id_foreign` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_roles` (
  `role_id` bigint(20) unsigned NOT NULL,
  `model_type` varchar(255) NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `office_closures` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `type` varchar(40) NOT NULL,
  `reason` text DEFAULT NULL,
  `is_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `office_closures_created_by_foreign` (`created_by`),
  KEY `office_closures_updated_by_foreign` (`updated_by`),
  KEY `office_closures_start_date_end_date_is_confirmed_is_active_index` (`start_date`,`end_date`,`is_confirmed`,`is_active`),
  CONSTRAINT `office_closures_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `office_closures_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_resets` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `enrollment_id` bigint(20) unsigned NOT NULL,
  `payment_method` varchar(255) NOT NULL DEFAULT 'walk_in',
  `reference_number` varchar(255) DEFAULT NULL,
  `proof_of_payment` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `refund_status` varchar(255) NOT NULL DEFAULT 'not_required',
  `refund_reference` varchar(255) DEFAULT NULL,
  `refund_amount` decimal(8,2) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `amount` decimal(8,2) NOT NULL DEFAULT 500.00,
  `receipt_no` varchar(255) DEFAULT NULL,
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `processed_by` bigint(20) unsigned DEFAULT NULL,
  `refunded_by` bigint(20) unsigned DEFAULT NULL,
  `refunded_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_receipt_no_unique` (`receipt_no`),
  KEY `payments_enrollment_id_foreign` (`enrollment_id`),
  KEY `payments_verified_by_foreign` (`verified_by`),
  KEY `payments_processed_by_foreign` (`processed_by`),
  KEY `payments_refunded_by_foreign` (`refunded_by`),
  CONSTRAINT `payments_enrollment_id_foreign` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_refunded_by_foreign` FOREIGN KEY (`refunded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `portal_account_invitations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_profile_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `invited_by` bigint(20) unsigned NOT NULL,
  `token_hash` char(64) DEFAULT NULL,
  `status` varchar(24) NOT NULL DEFAULT 'pending',
  `failure_category` varchar(64) DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `consumed_at` timestamp NULL DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `portal_account_invitations_student_profile_id_unique` (`student_profile_id`),
  UNIQUE KEY `portal_account_invitations_user_id_unique` (`user_id`),
  KEY `portal_account_invitations_invited_by_foreign` (`invited_by`),
  KEY `portal_account_invitations_token_hash_index` (`token_hash`),
  CONSTRAINT `portal_account_invitations_invited_by_foreign` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`),
  CONSTRAINT `portal_account_invitations_student_profile_id_foreign` FOREIGN KEY (`student_profile_id`) REFERENCES `student_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `portal_account_invitations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `programs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `guard_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_has_permissions` (
  `permission_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `student_profiles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `student_number` varchar(255) DEFAULT NULL,
  `lrn` varchar(255) DEFAULT NULL,
  `admission_type` enum('new_student','transferee','shiftee','returnee','cross_enrollee','imported') NOT NULL DEFAULT 'new_student',
  `gender` varchar(255) DEFAULT NULL,
  `birthdate` date DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `program_id` bigint(20) unsigned DEFAULT NULL,
  `enrolled_ay` varchar(20) DEFAULT NULL,
  `graduation_year` smallint(5) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `first_name` varchar(255) DEFAULT NULL,
  `middle_name` varchar(255) DEFAULT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  `suffix` varchar(30) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `year_level` tinyint(3) unsigned DEFAULT NULL,
  `academic_status` varchar(20) NOT NULL DEFAULT 'active',
  `graduation_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_profiles_user_id_unique` (`user_id`),
  UNIQUE KEY `student_profiles_student_number_unique` (`student_number`),
  KEY `student_profiles_program_id_foreign` (`program_id`),
  KEY `student_profiles_student_number_index` (`student_number`),
  KEY `student_profiles_academic_status_index` (`academic_status`),
  KEY `student_profiles_graduation_year_index` (`graduation_year`),
  CONSTRAINT `student_profiles_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `student_welcomes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `promoted_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `claim_token` char(36) DEFAULT NULL,
  `claimed_until` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_welcomes_user_id_unique` (`user_id`),
  CONSTRAINT `student_welcomes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `timetable_drafts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `program_id` bigint(20) unsigned NOT NULL,
  `year_level` tinyint(3) unsigned NOT NULL,
  `group_code` varchar(30) NOT NULL,
  `capacity` smallint(5) unsigned NOT NULL,
  `school_year` varchar(20) NOT NULL,
  `semester` tinyint(3) unsigned NOT NULL,
  `is_demo` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `configuration` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`configuration`)),
  `proposals` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`proposals`)),
  `created_by` bigint(20) unsigned NOT NULL,
  `published_by` bigint(20) unsigned DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `timetable_drafts_program_id_foreign` (`program_id`),
  KEY `timetable_drafts_created_by_foreign` (`created_by`),
  KEY `timetable_drafts_published_by_foreign` (`published_by`),
  CONSTRAINT `timetable_drafts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `timetable_drafts_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`),
  CONSTRAINT `timetable_drafts_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `timetable_locks` (
  `id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `timetable_resources` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kind` varchar(20) NOT NULL,
  `name` varchar(50) NOT NULL,
  `configuration` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`configuration`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `timetable_resources_kind_name_unique` (`kind`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `preferred_language` varchar(3) DEFAULT NULL,
  `status` enum('active','pending','locked') NOT NULL DEFAULT 'active',
  `avatar` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `auth_session_token` varchar(64) DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `email_verification_required` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'info',
  `link` varchar(255) DEFAULT NULL,
  `event_key` varchar(120) DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `email_status` varchar(32) DEFAULT NULL,
  `email_sent_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_notifications_user_event_unique` (`user_id`,`event_key`),
  CONSTRAINT `user_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

