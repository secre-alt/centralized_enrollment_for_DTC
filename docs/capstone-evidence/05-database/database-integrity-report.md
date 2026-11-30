# Schema integrity scope

This extraction describes the actual migrated disposable testing schema, not the operational schema. Metadata was read after the regression/browser tests; the extractor refuses any database other than dtc_testing or cached configuration.

Physical edges are exclusively information_schema foreign keys. JSON subject IDs, lifecycle JSON record lists and polymorphic Spatie associations are logical/application associations unless independently represented by a real FK. They are not drawn as invented physical constraints. Historical appointment/document/payment links remain exactly as migrated.

The export includes tables, columns, defaults, indexes and CREATE TABLE statements; it contains no INSERTs or student records. 51 tables, 581 columns. Full unique/FK definitions are in database-schema.sql and metadata.json. Composite unique index membership must not be interpreted as per-column uniqueness.

This is schema verification, not an operational orphan-count audit, backup, migration rehearsal or proof of every possible cross-record invariant. Regression evidence establishes only tested cases.
