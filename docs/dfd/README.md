# SeniorCare DFD (Data Flow Diagram)

`DFD.drawio` uses Gane-Sarson notation (updated 2026-12-29). `SeniorCare-DFD.pdf` is the same diagram ready to print. **Every sheet fits one Letter page (8.5 x 11 in, portrait).**

| Sheet | Contents |
|---|---|
| DFD 1 Level 0 - Context Diagram | The whole system as one process (0), with the 9 external entities and the data they send (In) and receive (Out) |
| DFD 2 to 9 Level 1 | One sheet per process (1.0 to 8.0): its external entities on the left, its data stores on the right |
| DFD 10 Legend | The shapes, and the database tables in each data store D1 to D11 |

## Shapes

- **Square box (thick border):** an external entity: a user of the system (Senior, OSCA Head, Encoder, Barangay Admin, Federation President, System Admin), the **Family Member** of a senior (approved by the Barangay; signs in for the senior and may apply), or the **SMS & Email Gateway** (IPROG SMS and the SMTP mail server) that delivers notices to seniors, or the **Funding Agency / DSWD** that receives the masterlist and gives the go signal, slots and approved pensioners.
- **Rounded box with a number:** a process.
- **Open-ended box with a D number:** a data store.
- **Arrow:** data flowing in the direction of the arrow.

## Level 1 processes

| No. | Process |
|---|---|
| 1.0 | Manage Registration & Senior Records (with the strict ID check: chosen ID type, name and birthday must match; family access) |
| 2.0 | Manage Services & Applications (the senior's Services page: Pending, Requirements Completed / Partial, Ready for Claim, Claimed; DSS priority order, responsible office and audit log; includes the chatbot's answers, the Status Check, the slip, the documents received and reminders, the pickup schedule and reminders, applications by staff or a family member, service ratings and discount complaints) |
| 3.0 | Manage Pension, Allowances & Incentives (incentives and the DSWD Social Pension by batch: Head opens, Encoder checks, Head submits, agency or DSWD answers; pension masterlist whose total must balance; the Barangay gives every payout; no-show follow-up with representative proof; saved representatives; What I Received) |
| 4.0 | Monitor Health & Referrals (with allergies and the Emergency Card) |
| 5.0 | Assess Beneficiary Priority (DSS; assistance only, never pension eligibility; also Budget Projection, Data Completeness, Home Visits, Not Yet Reached, Bottlenecks and the Barangay Scorecard) |
| 6.0 | Manage Announcements, Events & Messages (including SMS & email notices with the site link, Dadalo ako (RSVP), My Calendar and its phone calendar file) |
| 7.0 | Generate Reports |
| 8.0 | Manage Accounts, Help Desk & System |

## Data stores

| No. | Data store | Database tables |
|---|---|---|
| D1 | Senior Records | seniors, senior_documents, senior_status_logs, senior_account_claims, senior_archive_requests, senior_id_handoffs, senior_profile_change_requests, senior_unlock_requests, senior_validation_rounds, senior_validations, senior_family_accounts, senior_representatives, data_removal_logs |
| D2 | Accounts & Barangays | admins, barangay_admin_accounts, barangays, sitio_zones, osca_members, admin_device_sessions, senior_device_sessions |
| D3 | Health Records | senior_health_profiles, senior_illnesses, senior_health_updates, health_referrals (+ updates, files) |
| D4 | Service Catalog | service_classifications, service_subclasses, osca_services, osca_service_requirements, osca_service_tiers, printable_forms |
| D5 | Service Applications | service_applications (services and incentives), service_application_status_logs, incentive_application_batches, service_feedback, discount_reports, senior_assistances, office_visits |
| D6 | Pension & Allowances | allowance_releases, allowances, social_pension_roster_*, pension_no_show_*, pension_release_report_submissions, incentive_payout_batches, senior_birthday_incentives |
| D7 | DSS Data | beneficiary_priorities, beneficiary_selection_audits, dss_assessment_history, dss_policy_approvals, dss_ranking_runs |
| D8 | Announcements & Events | announcements, events, event_barangays, event_participants, senior_rsvps, federation_broadcasts (+ recipients) |
| D9 | Messages & Notifications | conversations, chat_messages, notifications, push_subscriptions |
| D10 | Help Desk Tickets | support_tickets, support_ticket_messages |
| D11 | System Settings & Logs | system_settings (SMTP & SMS setup, message templates, site link, helpful links), system_activity_logs (audit log), activity_summaries, senior_import_logs, otp_codes, document_access_logs, document_print_layouts |

To open or export the file, follow the steps in `../flowcharts/README.md`.
