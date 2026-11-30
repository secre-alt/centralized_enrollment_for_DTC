# Actual migrated testing schema dictionary

Source: read-only information_schema and SHOW CREATE TABLE from dtc_testing; no operational records. Composite indexes require all members in order; membership does not imply an individually unique column. Missing database comments are not invented field descriptions. Consult source for business semantics.

|Table|Column|Type|Length/precision|Nullable|Default|Primary key|Foreign key|Referenced table.column|Unique index membership|Index membership/position|Description|
|---|---|---|---|---|---|---|---|---|---|---|---|
|academic_import_batches|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|academic_import_batches|reference|varchar(32)|32|NO||false|||academic_import_batches_reference_unique|academic_import_batches_reference_unique[1]|No database comment; business meaning requires source/policy review.|
|academic_import_batches|import_type|varchar(20)|20|NO||false||||academic_import_batches_import_type_created_at_index[1]|No database comment; business meaning requires source/policy review.|
|academic_import_batches|status|varchar(20)|20|NO|'previewed'|false||||academic_import_batches_status_expires_at_index[1]|No database comment; business meaning requires source/policy review.|
|academic_import_batches|imported_by|bigint(20) unsigned|20,0|YES|NULL|false|academic_import_batches_imported_by_foreign|users.id||academic_import_batches_imported_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|academic_import_batches|source_path|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|source_sha256|varchar(64)|64|NO||false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|report_path|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|total_rows|int(10) unsigned|10,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|valid_rows|int(10) unsigned|10,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|invalid_rows|int(10) unsigned|10,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|existing_rows|int(10) unsigned|10,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|created_rows|int(10) unsigned|10,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|skipped_rows|int(10) unsigned|10,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|failed_rows|int(10) unsigned|10,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|expires_at|timestamp||YES|NULL|false||||academic_import_batches_status_expires_at_index[2]|No database comment; business meaning requires source/policy review.|
|academic_import_batches|previewed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|completed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batches|created_at|timestamp||YES|NULL|false||||academic_import_batches_import_type_created_at_index[2]|No database comment; business meaning requires source/policy review.|
|academic_import_batches|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batch_profiles|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|academic_import_batch_profiles|academic_import_batch_id|bigint(20) unsigned|20,0|NO||false|academic_import_batch_profiles_academic_import_batch_id_foreign|academic_import_batches.id|import_batch_profile_pair_unique|import_batch_profile_pair_unique[1]|No database comment; business meaning requires source/policy review.|
|academic_import_batch_profiles|student_profile_id|bigint(20) unsigned|20,0|NO||false|academic_import_batch_profiles_student_profile_id_foreign|student_profiles.id|academic_import_batch_profiles_student_profile_id_unique;import_batch_profile_pair_unique|academic_import_batch_profiles_student_profile_id_unique[1];import_batch_profile_pair_unique[2]|No database comment; business meaning requires source/policy review.|
|academic_import_batch_profiles|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|academic_import_batch_profiles|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|applications|reference_no|varchar(255)|255|NO||false|||applications_reference_no_unique|applications_reference_no_unique[1]|No database comment; business meaning requires source/policy review.|
|applications|program_id|bigint(20) unsigned|20,0|NO||false|applications_program_id_foreign|programs.id||applications_program_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|applications|academic_status|enum('new_student','transferee','shiftee','returnee','cross_enrollee')|14|NO|'new_student'|false|||||No database comment; business meaning requires source/policy review.|
|applications|first_name|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|applications|last_name|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|applications|middle_name|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|gender|enum('male','female')|6|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|email|varchar(255)|255|NO||false||||applications_email_index[1]|No database comment; business meaning requires source/policy review.|
|applications|phone|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|address|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|current_address|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|city|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|province|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|postal_code|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|country|varchar(255)|255|YES|'Philippines'|false|||||No database comment; business meaning requires source/policy review.|
|applications|birthdate|date||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|birth_place|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|religion|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|nationality|varchar(255)|255|YES|'Filipino'|false|||||No database comment; business meaning requires source/policy review.|
|applications|lrn|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|marital_status|enum('single','married','divorced','widowed')|8|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|guardian_name|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|guardian_contact|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|father_name|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|father_occupation|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|mother_name|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|mother_occupation|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|parent_address|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|parent_contact|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|spouse_name|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|occupation|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|disability|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|pwd_id|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|status|enum('submitted','under_review','revision_required','approved','rejected','cancelled')|17|NO|'submitted'|false||||applications_status_index[1]|No database comment; business meaning requires source/policy review.|
|applications|reviewed_by|bigint(20) unsigned|20,0|YES|NULL|false|applications_reviewed_by_foreign|users.id||applications_reviewed_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|applications|reviewed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|remarks|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|duplicate_review_outcome|varchar(30)|30|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|duplicate_reviewed_by|bigint(20) unsigned|20,0|YES|NULL|false|applications_duplicate_reviewed_by_foreign|users.id||applications_duplicate_reviewed_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|applications|duplicate_reviewed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|user_id|bigint(20) unsigned|20,0|YES|NULL|false|applications_user_id_foreign|users.id||applications_user_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|applications|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|confirmation_token_hash|char(64)|64|YES|NULL|false|||applications_confirmation_token_hash_unique|applications_confirmation_token_hash_unique[1]|No database comment; business meaning requires source/policy review.|
|applications|confirmation_token_expires_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|submission_token_hash|varchar(64)|64|YES|NULL|false|||applications_submission_token_hash_unique|applications_submission_token_hash_unique[1]|No database comment; business meaning requires source/policy review.|
|applications|education_level|varchar(100)|100|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|education_status|varchar(100)|100|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|most_recent_school|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|school_year_completed|varchar(30)|30|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|school_location|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|shs_strand|varchar(100)|100|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|previous_program|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|last_year_level|varchar(100)|100|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|home_institution|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|home_program|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|honorific|varchar(20)|20|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|suffix|varchar(20)|20|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|region|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|barangay|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|acknowledged_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|region_code|varchar(10)|10|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|province_code|varchar(10)|10|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|applications|city_code|varchar(10)|10|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|application_id|bigint(20) unsigned|20,0|NO||false|application_cancellation_requests_application_id_foreign|applications.id||app_cancel_requests_app_status_idx[1]|No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|requested_by|bigint(20) unsigned|20,0|YES|NULL|false|application_cancellation_requests_requested_by_foreign|users.id||application_cancellation_requests_requested_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|reviewed_by|bigint(20) unsigned|20,0|YES|NULL|false|application_cancellation_requests_reviewed_by_foreign|users.id||application_cancellation_requests_reviewed_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|previous_status|varchar(32)|32|NO||false|||||No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|status|varchar(16)|16|NO|'pending'|false||||app_cancel_requests_app_status_idx[2]|No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|reason|varchar(500)|500|NO||false|||||No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|review_remarks|varchar(500)|500|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|reviewed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_cancellation_requests|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_documents|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|application_documents|application_id|bigint(20) unsigned|20,0|NO||false|application_documents_application_id_foreign|applications.id||application_documents_application_id_document_type_index[1]|No database comment; business meaning requires source/policy review.|
|application_documents|document_type|varchar(255)|255|NO||false||||application_documents_application_id_document_type_index[2]|No database comment; business meaning requires source/policy review.|
|application_documents|file_path|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|application_documents|original_name|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|application_documents|mime_type|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_documents|size_bytes|bigint(20) unsigned|20,0|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_documents|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_documents|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_email_changes|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|application_email_changes|application_id|bigint(20) unsigned|20,0|NO||false|application_email_changes_application_id_foreign|applications.id||application_email_changes_application_id_created_at_index[1]|No database comment; business meaning requires source/policy review.|
|application_email_changes|old_email|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|application_email_changes|new_email|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|application_email_changes|token_hash|char(64)|64|NO||false|||application_email_changes_token_hash_unique|application_email_changes_token_hash_unique[1]|No database comment; business meaning requires source/policy review.|
|application_email_changes|expires_at|timestamp||NO|current_timestamp()|false|||||No database comment; business meaning requires source/policy review.|
|application_email_changes|verified_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_email_changes|previous_remarks|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_email_changes|previous_reviewed_by|bigint(20) unsigned|20,0|YES|NULL|false|application_email_changes_previous_reviewed_by_foreign|users.id||application_email_changes_previous_reviewed_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|application_email_changes|previous_reviewed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|application_email_changes|created_at|timestamp||YES|NULL|false||||application_email_changes_application_id_created_at_index[2]|No database comment; business meaning requires source/policy review.|
|application_email_changes|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointments|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|appointments|user_id|bigint(20) unsigned|20,0|NO||false|appointments_user_id_foreign|users.id||appointments_user_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointments|appointment_service_id|bigint(20) unsigned|20,0|YES|NULL|false|appointments_appointment_service_id_foreign|appointment_services.id||appointments_appointment_service_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointments|appointment_slot_id|bigint(20) unsigned|20,0|NO||false|appointments_appointment_slot_id_foreign|appointment_slots.id||appointments_appointment_slot_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointments|document_type|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|appointments|purpose|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointments|status|enum('pending','confirmed','checked_in','completed','cancelled','rejected','no_show')|10|NO|'pending'|false||||appointments_visit_type_status_index[2]|No database comment; business meaning requires source/policy review.|
|appointments|remarks|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointments|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointments|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointments|visit_type|varchar(20)|20|NO|'legacy'|false||||appointments_visit_type_status_index[1]|No database comment; business meaning requires source/policy review.|
|appointments|completed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointments|completed_by|bigint(20) unsigned|20,0|YES|NULL|false|appointments_completed_by_foreign|users.id||appointments_completed_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointments|lifecycle_version|bigint(20) unsigned|20,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|appointments|previous_appointment_id|bigint(20) unsigned|20,0|YES|NULL|false|appointments_previous_appointment_id_foreign|appointments.id|appointments_previous_appointment_id_unique|appointments_previous_appointment_id_unique[1]|No database comment; business meaning requires source/policy review.|
|appointments|reference_number|varchar(50)|50|YES|NULL|false|||appointments_reference_number_unique|appointments_reference_number_unique[1]|No database comment; business meaning requires source/policy review.|
|appointments|confirmed_by|bigint(20) unsigned|20,0|YES|NULL|false|appointments_confirmed_by_foreign|users.id||appointments_confirmed_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointments|confirmed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointments|checked_in_by|bigint(20) unsigned|20,0|YES|NULL|false|appointments_checked_in_by_foreign|users.id||appointments_checked_in_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointments|checked_in_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointments|cancellation_reason|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointments|rejection_reason|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointments|staff_remarks|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_disruptions|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|appointment_disruptions|appointment_id|bigint(20) unsigned|20,0|NO||false|appointment_disruptions_appointment_id_foreign|appointments.id|appointment_disruptions_visit_closure_unique|appointment_disruptions_visit_closure_unique[1]|No database comment; business meaning requires source/policy review.|
|appointment_disruptions|office_closure_id|bigint(20) unsigned|20,0|NO||false|appointment_disruptions_office_closure_id_foreign|office_closures.id|appointment_disruptions_visit_closure_unique|appointment_disruptions_office_closure_id_foreign[1];appointment_disruptions_visit_closure_unique[2]|No database comment; business meaning requires source/policy review.|
|appointment_disruptions|status|varchar(20)|20|NO|'open'|false|||||No database comment; business meaning requires source/policy review.|
|appointment_disruptions|notification_key|varchar(120)|120|NO||false|||appointment_disruptions_notification_key_unique|appointment_disruptions_notification_key_unique[1]|No database comment; business meaning requires source/policy review.|
|appointment_disruptions|notification_status|varchar(20)|20|NO|'pending'|false||||appointment_disruptions_notification_retry_index[1]|No database comment; business meaning requires source/policy review.|
|appointment_disruptions|notification_attempts|int(10) unsigned|10,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|appointment_disruptions|notification_available_at|timestamp||YES|NULL|false||||appointment_disruptions_notification_retry_index[2]|No database comment; business meaning requires source/policy review.|
|appointment_disruptions|notification_last_error|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_disruptions|notified_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_disruptions|resolved_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_disruptions|resolved_by|bigint(20) unsigned|20,0|YES|NULL|false|appointment_disruptions_resolved_by_foreign|users.id||appointment_disruptions_resolved_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointment_disruptions|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_disruptions|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_document_items|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|appointment_document_items|appointment_id|bigint(20) unsigned|20,0|NO||false|appointment_document_items_appointment_id_foreign|appointments.id|appointment_document_items_visit_document_unique|appointment_document_items_visit_document_unique[1]|No database comment; business meaning requires source/policy review.|
|appointment_document_items|document_request_id|bigint(20) unsigned|20,0|NO||false|appointment_document_items_document_request_id_foreign|document_requests.id|appointment_document_items_visit_document_unique|appointment_document_items_document_request_id_foreign[1];appointment_document_items_visit_document_unique[2]|No database comment; business meaning requires source/policy review.|
|appointment_document_items|released_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_document_items|released_by|bigint(20) unsigned|20,0|YES|NULL|false|appointment_document_items_released_by_foreign|users.id||appointment_document_items_released_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointment_document_items|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_document_items|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_document_items|resolution|varchar(20)|20|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_document_items|resolved_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_document_items|resolved_by|bigint(20) unsigned|20,0|YES|NULL|false|appointment_document_items_resolved_by_foreign|users.id||appointment_document_items_resolved_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|appointment_lifecycle_events_appointment_id_id_index[2];PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|appointment_id|bigint(20) unsigned|20,0|NO||false|appointment_lifecycle_events_appointment_id_foreign|appointments.id||appointment_lifecycle_events_appointment_id_id_index[1]|No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|actor_id|bigint(20) unsigned|20,0|NO||false|appointment_lifecycle_events_actor_id_foreign|users.id||appointment_lifecycle_events_actor_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|operation_key|char(36)|36|NO||false|||appointment_lifecycle_events_operation_key_unique|appointment_lifecycle_events_operation_key_unique[1]|No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|request_fingerprint|char(64)|64|NO||false|||||No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|action|varchar(60)|60|NO||false|||||No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|previous_version|bigint(20) unsigned|20,0|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|resulting_version|bigint(20) unsigned|20,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|document_item_ids|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|before|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|after|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|outcome|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|reason|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_lifecycle_events|created_at|timestamp||NO|current_timestamp()|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|appointment_payments|appointment_id|bigint(20) unsigned|20,0|NO||false|appointment_payments_appointment_id_foreign|appointments.id||appointment_payments_appointment_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointment_payments|is_document_bundle|tinyint(1)|3,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|payment_method|varchar(255)|255|NO|'walk_in'|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|reference_number|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|proof_of_payment|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|status|varchar(255)|255|NO|'pending'|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|amount|decimal(8,2)|8,2|NO|0.00|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|receipt_no|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|rejection_reason|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|verified_by|bigint(20) unsigned|20,0|YES|NULL|false|appointment_payments_verified_by_foreign|users.id||appointment_payments_verified_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|appointment_payments|verified_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_payments|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_services|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|appointment_services|slug|varchar(255)|255|NO||false|||appointment_services_slug_unique|appointment_services_slug_unique[1]|No database comment; business meaning requires source/policy review.|
|appointment_services|name|varchar(255)|255|NO||false|||appointment_services_name_unique|appointment_services_name_unique[1]|No database comment; business meaning requires source/policy review.|
|appointment_services|description|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_services|instructions|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_services|eligible_roles|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|appointment_services|is_active|tinyint(1)|3,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|appointment_services|requires_approval|tinyint(1)|3,0|NO|1|false|||||No database comment; business meaning requires source/policy review.|
|appointment_services|sort_order|smallint(5) unsigned|5,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|appointment_services|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_services|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_slots|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|appointment_slots|date|date||NO||false||||appointment_slots_date_start_time_end_time_index[1]|No database comment; business meaning requires source/policy review.|
|appointment_slots|start_time|time||NO||false||||appointment_slots_date_start_time_end_time_index[2]|No database comment; business meaning requires source/policy review.|
|appointment_slots|end_time|time||NO||false||||appointment_slots_date_start_time_end_time_index[3]|No database comment; business meaning requires source/policy review.|
|appointment_slots|max_bookings|int(11)|10,0|NO|5|false|||||No database comment; business meaning requires source/policy review.|
|appointment_slots|source|varchar(20)|20|NO|'manual'|false|||||No database comment; business meaning requires source/policy review.|
|appointment_slots|status|varchar(20)|20|NO|'open'|false|||||No database comment; business meaning requires source/policy review.|
|appointment_slots|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|appointment_slots|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|audit_logs|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|audit_logs|user_id|bigint(20) unsigned|20,0|YES|NULL|false|audit_logs_user_id_foreign|users.id||audit_logs_user_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|audit_logs|action|varchar(50)|50|NO||false||||audit_logs_action_index[1]|No database comment; business meaning requires source/policy review.|
|audit_logs|description|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|audit_logs|ip_address|varchar(45)|45|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|audit_logs|user_agent|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|audit_logs|metadata|longtext|4294967295|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|audit_logs|created_at|timestamp||YES|NULL|false||||audit_logs_created_at_index[1]|No database comment; business meaning requires source/policy review.|
|audit_logs|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|backup_logs|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|backup_logs|filename|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|backup_logs|size|bigint(20)|19,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|backup_logs|status|varchar(255)|255|NO|'completed'|false|||||No database comment; business meaning requires source/policy review.|
|backup_logs|created_by|bigint(20) unsigned|20,0|NO||false|backup_logs_created_by_foreign|users.id||backup_logs_created_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|backup_logs|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|backup_logs|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|certificates|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|certificates|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|certificates|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|class_schedules|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|class_schedules|course_subject_id|bigint(20) unsigned|20,0|NO||false|class_schedules_course_subject_id_foreign|course_subjects.id|class_schedules_section_term_unique|class_schedules_course_subject_lookup_index[1];class_schedules_section_term_unique[1]|No database comment; business meaning requires source/policy review.|
|class_schedules|section_code|varchar(30)|30|YES|NULL|false|||class_schedules_section_term_unique|class_schedules_section_term_unique[2]|No database comment; business meaning requires source/policy review.|
|class_schedules|school_year|varchar(20)|20|YES|NULL|false|||class_schedules_section_term_unique|class_schedules_section_term_unique[3];class_schedules_term_active_index[1]|No database comment; business meaning requires source/policy review.|
|class_schedules|semester|tinyint(3) unsigned|3,0|YES|NULL|false|||class_schedules_section_term_unique|class_schedules_section_term_unique[4];class_schedules_term_active_index[2]|No database comment; business meaning requires source/policy review.|
|class_schedules|capacity|smallint(5) unsigned|5,0|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|class_schedules|is_active|tinyint(1)|3,0|NO|1|false||||class_schedules_term_active_index[3]|No database comment; business meaning requires source/policy review.|
|class_schedules|requires_irregular|tinyint(1)|3,0|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|class_schedules|hosting_program_id|bigint(20) unsigned|20,0|YES|NULL|false|class_schedules_hosting_program_id_foreign|programs.id||class_schedules_hosting_program_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|class_schedules|day_pattern|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|class_schedules|time_start|time||NO||false|||||No database comment; business meaning requires source/policy review.|
|class_schedules|time_end|time||NO||false|||||No database comment; business meaning requires source/policy review.|
|class_schedules|room|varchar(255)|255|NO|'TBA'|false|||||No database comment; business meaning requires source/policy review.|
|class_schedules|instructor_name|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|class_schedules|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|class_schedules|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|class_schedules|timetable_draft_id|bigint(20) unsigned|20,0|YES|NULL|false|class_schedules_timetable_draft_id_foreign|timetable_drafts.id||class_schedules_timetable_draft_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|course_subjects|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|course_subjects|program_id|bigint(20) unsigned|20,0|NO||false|course_subjects_program_id_foreign|programs.id||course_subjects_program_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|course_subjects|subject_code|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|course_subjects|subject_name|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|course_subjects|classification|varchar(255)|255|NO|'unclassified'|false|||||No database comment; business meaning requires source/policy review.|
|course_subjects|units|decimal(3,1)|3,1|NO|3.0|false|||||No database comment; business meaning requires source/policy review.|
|course_subjects|year_level|int(11)|10,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|course_subjects|semester|int(11)|10,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|course_subjects|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|course_subjects|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|course_subject_equivalencies|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|course_subject_equivalencies|source_subject_id|bigint(20) unsigned|20,0|NO||false|course_subject_equivalencies_source_subject_id_foreign|course_subjects.id|course_subject_equivalencies_pair_unique|course_subject_equivalencies_pair_unique[1]|No database comment; business meaning requires source/policy review.|
|course_subject_equivalencies|equivalent_subject_id|bigint(20) unsigned|20,0|NO||false|course_subject_equivalencies_equivalent_subject_id_foreign|course_subjects.id|course_subject_equivalencies_pair_unique|course_subject_equivalencies_equivalent_subject_id_foreign[1];course_subject_equivalencies_pair_unique[2]|No database comment; business meaning requires source/policy review.|
|course_subject_equivalencies|approved_by|bigint(20) unsigned|20,0|NO||false|course_subject_equivalencies_approved_by_foreign|users.id||course_subject_equivalencies_approved_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|course_subject_equivalencies|approval_reason|text|65535|NO||false|||||No database comment; business meaning requires source/policy review.|
|course_subject_equivalencies|requires_irregular|tinyint(1)|3,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|course_subject_equivalencies|approved_at|timestamp||NO|current_timestamp()|false|||||No database comment; business meaning requires source/policy review.|
|course_subject_equivalencies|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|course_subject_equivalencies|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|credited_subjects|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|credited_subjects|enrollment_id|bigint(20) unsigned|20,0|NO||false|credited_subjects_enrollment_id_foreign|enrollments.id|credited_subjects_enrollment_id_course_subject_id_unique|credited_subjects_enrollment_id_course_subject_id_unique[1]|No database comment; business meaning requires source/policy review.|
|credited_subjects|course_subject_id|bigint(20) unsigned|20,0|NO||false|credited_subjects_course_subject_id_foreign|course_subjects.id|credited_subjects_enrollment_id_course_subject_id_unique|credited_subjects_course_subject_id_foreign[1];credited_subjects_enrollment_id_course_subject_id_unique[2]|No database comment; business meaning requires source/policy review.|
|credited_subjects|equivalent_subject|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|credited_subjects|equivalent_school|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|credited_subjects|credited_units|decimal(3,1)|3,1|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|credited_subjects|remarks|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|credited_subjects|approved_by|bigint(20) unsigned|20,0|YES|NULL|false|credited_subjects_approved_by_foreign|users.id||credited_subjects_approved_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|credited_subjects|approved_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|credited_subjects|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|credited_subjects|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|event_key|varchar(120)|120|NO||false|||document_payment_notification_outbox_event_key_unique|document_payment_notification_outbox_event_key_unique[1]|No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|document_request_id|bigint(20) unsigned|20,0|NO||false||||document_payment_notification_outbox_document_request_id_index[1]|No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|recipient_ids|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|title|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|message|text|65535|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|type|varchar(20)|20|NO|'success'|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|link|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|status|varchar(20)|20|NO|'pending'|false||||document_payment_notification_outbox_status_index[1]|No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|attempts|tinyint(3) unsigned|3,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|max_attempts|tinyint(3) unsigned|3,0|NO|8|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|available_at|timestamp||NO|current_timestamp()|false||||document_payment_notification_outbox_available_at_index[1]|No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|delivered_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|last_error|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_notification_outbox|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_proofs|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|document_payment_proofs|document_request_id|bigint(20) unsigned|20,0|YES|NULL|false|document_payment_proofs_document_request_id_foreign|document_requests.id||document_payment_proofs_document_request_id_status_index[1]|No database comment; business meaning requires source/policy review.|
|document_payment_proofs|appointment_payment_id|bigint(20) unsigned|20,0|YES|NULL|false|document_payment_proofs_appointment_payment_id_foreign|appointment_payments.id||document_payment_proofs_appointment_payment_id_status_index[1]|No database comment; business meaning requires source/policy review.|
|document_payment_proofs|path|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_payment_proofs|reference_number|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_proofs|submitted_by|bigint(20) unsigned|20,0|YES|NULL|false|document_payment_proofs_submitted_by_foreign|users.id||document_payment_proofs_submitted_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_payment_proofs|submitted_at|timestamp||NO|current_timestamp()|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_proofs|status|varchar(255)|255|NO|'pending'|false||||document_payment_proofs_appointment_payment_id_status_index[2];document_payment_proofs_document_request_id_status_index[2]|No database comment; business meaning requires source/policy review.|
|document_payment_proofs|reviewed_by|bigint(20) unsigned|20,0|YES|NULL|false|document_payment_proofs_reviewed_by_foreign|users.id||document_payment_proofs_reviewed_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_payment_proofs|reviewed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_proofs|rejection_reason|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_proofs|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_payment_proofs|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|document_requests|user_id|bigint(20) unsigned|20,0|NO||false|document_requests_user_id_foreign|users.id||document_requests_user_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_requests|appointment_id|bigint(20) unsigned|20,0|YES|NULL|false|document_requests_appointment_id_foreign|appointments.id||document_requests_appointment_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_requests|document_type|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_requests|copies|int(11)|10,0|NO|1|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|purpose|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|status|enum('submitted','processing','ready','released','cancelled')|10|NO|'submitted'|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|fee|decimal(8,2)|8,2|NO|0.00|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|is_paid|tinyint(1)|3,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|payment_method|varchar(255)|255|NO|'walk_in'|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|payment_status|varchar(255)|255|NO|'unpaid'|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|amount_received|decimal(8,2)|8,2|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|reference_number|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|proof_of_payment|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|receipt_no|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|remarks|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|verified_by|bigint(20) unsigned|20,0|YES|NULL|false|document_requests_verified_by_foreign|users.id||document_requests_verified_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_requests|verified_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|payment_submitted_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|payment_rejection_reason|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|rejected_by|bigint(20) unsigned|20,0|YES|NULL|false|document_requests_rejected_by_foreign|users.id||document_requests_rejected_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_requests|rejected_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|payment_appointment_id|bigint(20) unsigned|20,0|YES|NULL|false|document_requests_payment_appointment_id_foreign|appointments.id||document_requests_payment_appointment_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_requests|pending_claim_appointment_id|bigint(20) unsigned|20,0|YES|NULL|false|document_requests_pending_claim_appointment_id_foreign|appointments.id||document_requests_pending_claim_appointment_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_requests|released_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|released_by|bigint(20) unsigned|20,0|YES|NULL|false|document_requests_released_by_foreign|users.id||document_requests_released_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_requests|assessment_required|tinyint(1)|3,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|assessment_status|varchar(20)|20|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|requirements_notes|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|assessed_fee|decimal(10,2)|10,2|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|assessed_by|bigint(20) unsigned|20,0|YES|NULL|false|document_requests_assessed_by_foreign|users.id||document_requests_assessed_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_requests|assessed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|document_requests|assessment_version|int(10) unsigned|10,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|document_workflow_events|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|document_workflow_events_action_id_index[2];PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|document_workflow_events|actor_id|bigint(20) unsigned|20,0|NO||false|document_workflow_events_actor_id_foreign|users.id||document_workflow_events_actor_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|document_workflow_events|operation_key|char(36)|36|NO||false|||document_workflow_events_operation_key_unique|document_workflow_events_operation_key_unique[1]|No database comment; business meaning requires source/policy review.|
|document_workflow_events|request_fingerprint|char(64)|64|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_workflow_events|action|varchar(60)|60|NO||false||||document_workflow_events_action_id_index[1]|No database comment; business meaning requires source/policy review.|
|document_workflow_events|document_request_ids|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_workflow_events|before|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_workflow_events|after|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_workflow_events|outcome|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|document_workflow_events|created_at|timestamp||NO|current_timestamp()|false|||||No database comment; business meaning requires source/policy review.|
|enrollments|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|enrollments|user_id|bigint(20) unsigned|20,0|NO||false|enrollments_user_id_foreign|users.id||enrollments_user_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|enrollments|program_id|bigint(20) unsigned|20,0|NO||false|enrollments_program_id_foreign|programs.id||enrollments_program_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|enrollments|year_level|int(11)|10,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|enrollments|semester|int(11)|10,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|enrollments|school_year|varchar(20)|20|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollments|is_irregular|tinyint(1)|3,0|NO|0|false|||||True if the student is taking subjects outside their normal year-level curriculum this semester.|
|enrollments|subject_ids|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|enrollments|status|enum('pending','approved','rejected')|8|NO|'pending'|false|||||No database comment; business meaning requires source/policy review.|
|enrollments|remarks|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollments|is_paid|tinyint(1)|3,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|enrollments|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollments|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollments|requires_section_assignment|tinyint(1)|3,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|enrollment_replacement_items|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|enrollment_replacement_items|request_id|bigint(20) unsigned|20,0|NO||false|enrollment_replacement_items_request_id_foreign|enrollment_replacement_requests.id|enrollment_replacement_items_subject_unique|enrollment_replacement_items_subject_unique[1]|No database comment; business meaning requires source/policy review.|
|enrollment_replacement_items|original_subject_id|bigint(20) unsigned|20,0|NO||false|enrollment_replacement_items_original_subject_id_foreign|course_subjects.id|enrollment_replacement_items_subject_unique|enrollment_replacement_items_original_subject_id_foreign[1];enrollment_replacement_items_subject_unique[2]|No database comment; business meaning requires source/policy review.|
|enrollment_replacement_items|original_schedule_id|bigint(20) unsigned|20,0|YES|NULL|false|enrollment_replacement_items_original_schedule_id_foreign|class_schedules.id||enrollment_replacement_items_original_schedule_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|enrollment_replacement_items|selected_schedule_id|bigint(20) unsigned|20,0|YES|NULL|false|enrollment_replacement_items_selected_schedule_id_foreign|class_schedules.id||enrollment_replacement_items_selected_schedule_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|enrollment_replacement_items|equivalency_id|bigint(20) unsigned|20,0|YES|NULL|false|enrollment_replacement_items_equivalency_id_foreign|course_subject_equivalencies.id||enrollment_replacement_items_equivalency_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|enrollment_replacement_items|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollment_replacement_items|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|enrollment_id|bigint(20) unsigned|20,0|NO||false|enrollment_replacement_requests_enrollment_id_foreign|enrollments.id||enrollment_replacement_requests_state_index[1]|No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|requested_by|bigint(20) unsigned|20,0|NO||false|enrollment_replacement_requests_requested_by_foreign|users.id||enrollment_replacement_requests_requested_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|status|varchar(30)|30|NO|'open'|false||||enrollment_replacement_requests_state_index[2]|No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|reason|text|65535|NO||false|||||No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|baseline_is_irregular|tinyint(1)|3,0|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|student_reason|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|submitted_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|resolved_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollment_replacement_requests|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollment_subject_offerings|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|enrollment_subject_offerings|enrollment_id|bigint(20) unsigned|20,0|NO||false|enrollment_subject_offerings_enrollment_id_foreign|enrollments.id|enrollment_subject_offerings_subject_unique|enrollment_subject_offerings_capacity_index[2];enrollment_subject_offerings_subject_unique[1]|No database comment; business meaning requires source/policy review.|
|enrollment_subject_offerings|curriculum_subject_id|bigint(20) unsigned|20,0|NO||false|enrollment_subject_offerings_curriculum_subject_id_foreign|course_subjects.id|enrollment_subject_offerings_subject_unique|enrollment_subject_offerings_curriculum_subject_id_foreign[1];enrollment_subject_offerings_subject_unique[2]|No database comment; business meaning requires source/policy review.|
|enrollment_subject_offerings|class_schedule_id|bigint(20) unsigned|20,0|NO||false|enrollment_subject_offerings_class_schedule_id_foreign|class_schedules.id||enrollment_subject_offerings_capacity_index[1]|No database comment; business meaning requires source/policy review.|
|enrollment_subject_offerings|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|enrollment_subject_offerings|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|failed_jobs|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|failed_jobs|uuid|varchar(255)|255|NO||false|||failed_jobs_uuid_unique|failed_jobs_uuid_unique[1]|No database comment; business meaning requires source/policy review.|
|failed_jobs|connection|text|65535|NO||false|||||No database comment; business meaning requires source/policy review.|
|failed_jobs|queue|text|65535|NO||false|||||No database comment; business meaning requires source/policy review.|
|failed_jobs|payload|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|failed_jobs|exception|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|failed_jobs|failed_at|timestamp||NO|current_timestamp()|false|||||No database comment; business meaning requires source/policy review.|
|jobs|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|jobs|queue|varchar(255)|255|NO||false||||jobs_queue_index[1]|No database comment; business meaning requires source/policy review.|
|jobs|payload|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|jobs|attempts|tinyint(3) unsigned|3,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|jobs|reserved_at|int(10) unsigned|10,0|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|jobs|available_at|int(10) unsigned|10,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|jobs|created_at|int(10) unsigned|10,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|migrations|id|int(10) unsigned|10,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|migrations|migration|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|migrations|batch|int(11)|10,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|model_has_permissions|permission_id|bigint(20) unsigned|20,0|NO||true|model_has_permissions_permission_id_foreign|permissions.id|PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|model_has_permissions|model_type|varchar(255)|255|NO||true|||PRIMARY|model_has_permissions_model_id_model_type_index[2];PRIMARY[3]|No database comment; business meaning requires source/policy review.|
|model_has_permissions|model_id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|model_has_permissions_model_id_model_type_index[1];PRIMARY[2]|No database comment; business meaning requires source/policy review.|
|model_has_roles|role_id|bigint(20) unsigned|20,0|NO||true|model_has_roles_role_id_foreign|roles.id|PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|model_has_roles|model_type|varchar(255)|255|NO||true|||PRIMARY|model_has_roles_model_id_model_type_index[2];PRIMARY[3]|No database comment; business meaning requires source/policy review.|
|model_has_roles|model_id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|model_has_roles_model_id_model_type_index[1];PRIMARY[2]|No database comment; business meaning requires source/policy review.|
|notifications|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|notifications|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|notifications|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|office_closures|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|office_closures|start_date|date||NO||false||||office_closures_start_date_end_date_is_confirmed_is_active_index[1]|No database comment; business meaning requires source/policy review.|
|office_closures|end_date|date||NO||false||||office_closures_start_date_end_date_is_confirmed_is_active_index[2]|No database comment; business meaning requires source/policy review.|
|office_closures|start_time|time||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|office_closures|end_time|time||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|office_closures|title|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|office_closures|type|varchar(40)|40|NO||false|||||No database comment; business meaning requires source/policy review.|
|office_closures|reason|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|office_closures|is_confirmed|tinyint(1)|3,0|NO|0|false||||office_closures_start_date_end_date_is_confirmed_is_active_index[3]|No database comment; business meaning requires source/policy review.|
|office_closures|is_active|tinyint(1)|3,0|NO|1|false||||office_closures_start_date_end_date_is_confirmed_is_active_index[4]|No database comment; business meaning requires source/policy review.|
|office_closures|created_by|bigint(20) unsigned|20,0|YES|NULL|false|office_closures_created_by_foreign|users.id||office_closures_created_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|office_closures|updated_by|bigint(20) unsigned|20,0|YES|NULL|false|office_closures_updated_by_foreign|users.id||office_closures_updated_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|office_closures|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|office_closures|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|password_resets|email|varchar(255)|255|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|password_resets|token|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|password_resets|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|payments|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|payments|enrollment_id|bigint(20) unsigned|20,0|NO||false|payments_enrollment_id_foreign|enrollments.id||payments_enrollment_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|payments|payment_method|varchar(255)|255|NO|'walk_in'|false|||||No database comment; business meaning requires source/policy review.|
|payments|reference_number|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|payments|proof_of_payment|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|payments|status|varchar(255)|255|NO|'pending'|false|||||No database comment; business meaning requires source/policy review.|
|payments|refund_status|varchar(255)|255|NO|'not_required'|false|||||No database comment; business meaning requires source/policy review.|
|payments|refund_reference|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|payments|refund_amount|decimal(8,2)|8,2|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|payments|rejection_reason|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|payments|amount|decimal(8,2)|8,2|NO|500.00|false|||||No database comment; business meaning requires source/policy review.|
|payments|receipt_no|varchar(255)|255|YES|NULL|false|||payments_receipt_no_unique|payments_receipt_no_unique[1]|No database comment; business meaning requires source/policy review.|
|payments|paid_at|timestamp||NO|current_timestamp()|false|||||No database comment; business meaning requires source/policy review.|
|payments|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|payments|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|payments|verified_by|bigint(20) unsigned|20,0|YES|NULL|false|payments_verified_by_foreign|users.id||payments_verified_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|payments|verified_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|payments|processed_by|bigint(20) unsigned|20,0|YES|NULL|false|payments_processed_by_foreign|users.id||payments_processed_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|payments|refunded_by|bigint(20) unsigned|20,0|YES|NULL|false|payments_refunded_by_foreign|users.id||payments_refunded_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|payments|refunded_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|permissions|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|permissions|name|varchar(255)|255|NO||false|||permissions_name_guard_name_unique|permissions_name_guard_name_unique[1]|No database comment; business meaning requires source/policy review.|
|permissions|guard_name|varchar(255)|255|NO||false|||permissions_name_guard_name_unique|permissions_name_guard_name_unique[2]|No database comment; business meaning requires source/policy review.|
|permissions|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|permissions|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|personal_access_tokens|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|personal_access_tokens|tokenable_type|varchar(255)|255|NO||false||||personal_access_tokens_tokenable_type_tokenable_id_index[1]|No database comment; business meaning requires source/policy review.|
|personal_access_tokens|tokenable_id|bigint(20) unsigned|20,0|NO||false||||personal_access_tokens_tokenable_type_tokenable_id_index[2]|No database comment; business meaning requires source/policy review.|
|personal_access_tokens|name|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|personal_access_tokens|token|varchar(64)|64|NO||false|||personal_access_tokens_token_unique|personal_access_tokens_token_unique[1]|No database comment; business meaning requires source/policy review.|
|personal_access_tokens|abilities|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|personal_access_tokens|last_used_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|personal_access_tokens|expires_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|personal_access_tokens|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|personal_access_tokens|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|portal_account_invitations|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|portal_account_invitations|student_profile_id|bigint(20) unsigned|20,0|NO||false|portal_account_invitations_student_profile_id_foreign|student_profiles.id|portal_account_invitations_student_profile_id_unique|portal_account_invitations_student_profile_id_unique[1]|No database comment; business meaning requires source/policy review.|
|portal_account_invitations|user_id|bigint(20) unsigned|20,0|NO||false|portal_account_invitations_user_id_foreign|users.id|portal_account_invitations_user_id_unique|portal_account_invitations_user_id_unique[1]|No database comment; business meaning requires source/policy review.|
|portal_account_invitations|invited_by|bigint(20) unsigned|20,0|NO||false|portal_account_invitations_invited_by_foreign|users.id||portal_account_invitations_invited_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|portal_account_invitations|token_hash|char(64)|64|YES|NULL|false||||portal_account_invitations_token_hash_index[1]|No database comment; business meaning requires source/policy review.|
|portal_account_invitations|status|varchar(24)|24|NO|'pending'|false|||||No database comment; business meaning requires source/policy review.|
|portal_account_invitations|failure_category|varchar(64)|64|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|portal_account_invitations|expires_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|portal_account_invitations|delivered_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|portal_account_invitations|consumed_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|portal_account_invitations|revoked_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|portal_account_invitations|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|portal_account_invitations|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|programs|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|programs|name|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|programs|code|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|programs|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|programs|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|roles|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|roles|name|varchar(255)|255|NO||false|||roles_name_guard_name_unique|roles_name_guard_name_unique[1]|No database comment; business meaning requires source/policy review.|
|roles|guard_name|varchar(255)|255|NO||false|||roles_name_guard_name_unique|roles_name_guard_name_unique[2]|No database comment; business meaning requires source/policy review.|
|roles|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|roles|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|role_has_permissions|permission_id|bigint(20) unsigned|20,0|NO||true|role_has_permissions_permission_id_foreign|permissions.id|PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|role_has_permissions|role_id|bigint(20) unsigned|20,0|NO||true|role_has_permissions_role_id_foreign|roles.id|PRIMARY|PRIMARY[2];role_has_permissions_role_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|settings|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|settings|key|varchar(255)|255|NO||false|||settings_key_unique|settings_key_unique[1]|No database comment; business meaning requires source/policy review.|
|settings|value|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|settings|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|settings|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|student_profiles|user_id|bigint(20) unsigned|20,0|YES|NULL|false|student_profiles_user_id_foreign|users.id|student_profiles_user_id_unique|student_profiles_user_id_unique[1]|No database comment; business meaning requires source/policy review.|
|student_profiles|student_number|varchar(255)|255|YES|NULL|false|||student_profiles_student_number_unique|student_profiles_student_number_index[1];student_profiles_student_number_unique[1]|No database comment; business meaning requires source/policy review.|
|student_profiles|lrn|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|admission_type|enum('new_student','transferee','shiftee','returnee','cross_enrollee','imported')|14|NO|'new_student'|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|gender|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|birthdate|date||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|phone|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|address|text|65535|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|program_id|bigint(20) unsigned|20,0|YES|NULL|false|student_profiles_program_id_foreign|programs.id||student_profiles_program_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|student_profiles|enrolled_ay|varchar(20)|20|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|graduation_year|smallint(5) unsigned|5,0|YES|NULL|false||||student_profiles_graduation_year_index[1]|No database comment; business meaning requires source/policy review.|
|student_profiles|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|first_name|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|middle_name|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|last_name|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|suffix|varchar(30)|30|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|email|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|year_level|tinyint(3) unsigned|3,0|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_profiles|academic_status|varchar(20)|20|NO|'active'|false||||student_profiles_academic_status_index[1]|No database comment; business meaning requires source/policy review.|
|student_profiles|graduation_date|date||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_welcomes|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|student_welcomes|user_id|bigint(20) unsigned|20,0|NO||false|student_welcomes_user_id_foreign|users.id|student_welcomes_user_id_unique|student_welcomes_user_id_unique[1]|No database comment; business meaning requires source/policy review.|
|student_welcomes|promoted_at|timestamp||NO|current_timestamp()|false|||||No database comment; business meaning requires source/policy review.|
|student_welcomes|acknowledged_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_welcomes|claim_token|char(36)|36|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|student_welcomes|claimed_until|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|timetable_drafts|program_id|bigint(20) unsigned|20,0|NO||false|timetable_drafts_program_id_foreign|programs.id||timetable_drafts_program_id_foreign[1]|No database comment; business meaning requires source/policy review.|
|timetable_drafts|year_level|tinyint(3) unsigned|3,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|group_code|varchar(30)|30|NO||false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|capacity|smallint(5) unsigned|5,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|school_year|varchar(20)|20|NO||false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|semester|tinyint(3) unsigned|3,0|NO||false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|is_demo|tinyint(1)|3,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|status|varchar(20)|20|NO|'draft'|false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|configuration|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|proposals|longtext|4294967295|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|created_by|bigint(20) unsigned|20,0|NO||false|timetable_drafts_created_by_foreign|users.id||timetable_drafts_created_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|timetable_drafts|published_by|bigint(20) unsigned|20,0|YES|NULL|false|timetable_drafts_published_by_foreign|users.id||timetable_drafts_published_by_foreign[1]|No database comment; business meaning requires source/policy review.|
|timetable_drafts|published_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|timetable_drafts|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|timetable_locks|id|int(10) unsigned|10,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|timetable_resources|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|timetable_resources|kind|varchar(20)|20|NO||false|||timetable_resources_kind_name_unique|timetable_resources_kind_name_unique[1]|No database comment; business meaning requires source/policy review.|
|timetable_resources|name|varchar(50)|50|NO||false|||timetable_resources_kind_name_unique|timetable_resources_kind_name_unique[2]|No database comment; business meaning requires source/policy review.|
|timetable_resources|configuration|longtext|4294967295|NO||false|||||No database comment; business meaning requires source/policy review.|
|timetable_resources|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|timetable_resources|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|users|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|users|name|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|users|email|varchar(255)|255|NO||false|||users_email_unique|users_email_unique[1]|No database comment; business meaning requires source/policy review.|
|users|preferred_language|varchar(3)|3|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|users|status|enum('active','pending','locked')|7|NO|'active'|false|||||No database comment; business meaning requires source/policy review.|
|users|avatar|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|users|email_verified_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|users|password|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|users|remember_token|varchar(100)|100|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|users|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|users|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|users|auth_session_token|varchar(64)|64|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|users|must_change_password|tinyint(1)|3,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|users|email_verification_required|tinyint(1)|3,0|NO|0|false|||||No database comment; business meaning requires source/policy review.|
|user_notifications|id|bigint(20) unsigned|20,0|NO||true|||PRIMARY|PRIMARY[1]|No database comment; business meaning requires source/policy review.|
|user_notifications|user_id|bigint(20) unsigned|20,0|NO||false|user_notifications_user_id_foreign|users.id|user_notifications_user_event_unique|user_notifications_user_event_unique[1]|No database comment; business meaning requires source/policy review.|
|user_notifications|title|varchar(255)|255|NO||false|||||No database comment; business meaning requires source/policy review.|
|user_notifications|message|text|65535|NO||false|||||No database comment; business meaning requires source/policy review.|
|user_notifications|type|varchar(255)|255|NO|'info'|false|||||No database comment; business meaning requires source/policy review.|
|user_notifications|link|varchar(255)|255|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|user_notifications|event_key|varchar(120)|120|YES|NULL|false|||user_notifications_user_event_unique|user_notifications_user_event_unique[2]|No database comment; business meaning requires source/policy review.|
|user_notifications|read_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|user_notifications|created_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|user_notifications|updated_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|user_notifications|email_status|varchar(32)|32|YES|NULL|false|||||No database comment; business meaning requires source/policy review.|
|user_notifications|email_sent_at|timestamp||YES|NULL|false|||||No database comment; business meaning requires source/policy review.|