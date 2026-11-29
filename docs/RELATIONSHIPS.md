# Relationships and ERD

All 18 business models use explicit foreign keys. User hasOne Company through owner_id; Company hasMany cars/documents/agreements and hasOne bank account. Car belongsTo Company and belongsToMany Feature through car_feature. Booking belongsTo customer, car and agreement and hasMany payments/history/inspections plus hasOne review. Payment hasMany refunds; Inspection hasMany images through inspection_id. Approver/reviewer/acceptor/creator/requester/actor keys are explicit. Soft-deleted User/Company/Car references remain available historically. ActivityLog morphTo subject; domain records morphMany activityLogs with stable aliases registered in AppServiceProvider.

```mermaid
erDiagram
 users ||--o| companies : owner_id
 users ||--o{ bookings : user_id
 companies ||--o{ company_documents : company_id
 companies ||--o{ company_agreements : company_id
 companies ||--o| company_bank_accounts : company_id
 companies ||--o{ cars : company_id
 cars ||--o{ car_images : car_id
 cars ||--o{ car_documents : car_id
 cars ||--o{ car_unavailabilities : car_id
 cars ||--o{ car_feature : car_id
 features ||--o{ car_feature : feature_id
 cars ||--o{ bookings : car_id
 company_agreements ||--o{ bookings : company_agreement_id
 bookings ||--o{ booking_status_histories : booking_id
 bookings ||--o{ payments : booking_id
 payments ||--o{ refunds : payment_id
 bookings ||--o| reviews : booking_id
 bookings ||--o{ booking_inspections : booking_id
 booking_inspections ||--o{ inspection_images : inspection_id
 users ||--o{ activity_logs : actor
 users ||--o{ personal_access_tokens : tokenable
```

activity_logs subject_type/subject_id is polymorphic (application morph map, not a SQL foreign key). stripe_webhook_events is an independent idempotency ledger keyed by Stripe event ID. Sessions, reset tokens, cache, jobs and migrations are Laravel system tables; the full column inventory includes them.
