# Integration verification

Fourteen requested workflows are listed in the matrix. Passing tests establish only their explicit assertions and synthetic database effects. See the JUnit case inventory for all independently executed tests, including concurrency.

Consultations and document processing use separate services. Consultation creation is checked for absent document and payment rows by AppointmentServiceWorkflowTest. Walk-in release checks the exact released documents without booking an appointment. DocumentPaymentIdentity and TransactionHistory retain explicit bundle identity. Notification failure rollback/retry behavior is covered by methods in DocumentAssessmentTest, WalkInDocumentReleaseTest and SecurityAuditRemediationTest; no external delivery was exercised. No real GCash payment or refund was executed.

Missing exact mappings are not recorded as passing even if their candidate test classes passed. Browser journeys provide additional HTTP evidence in the separate browser report.
