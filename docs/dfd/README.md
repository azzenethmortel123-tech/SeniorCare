# SeniorCare DFD (Data Flow Diagram)

`DFD.drawio` uses Gane-Sarson notation.

| Page | Contents |
|---|---|
| Level 0 - Context Diagram | The whole system as one process (0), with the 6 external entities and the data they send and receive |
| Level 1 | The system broken down into processes 1.0 to 8.0, with their data flows and data stores D1 to D11 |

## Shapes

- **Square box (thick border):** an external entity, meaning a user of the system: Senior, OSCA Head, Encoder, Barangay Admin, Federation President, System Admin.
- **Rounded box with a number:** a process.
- **Open-ended box with a D number:** a data store.
- **Arrow:** data flowing in the direction of the arrow.

## Level 1 processes

| No. | Process |
|---|---|
| 1.0 | Manage Registration & Senior Records |
| 2.0 | Manage Services & Applications (includes the chatbot's requirements and status answers) |
| 3.0 | Manage Pension, Allowances & Incentives |
| 4.0 | Monitor Health & Referrals |
| 5.0 | Assess Beneficiary Priority (DSS) |
| 6.0 | Manage Announcements, Events & Messages |
| 7.0 | Generate Reports |
| 8.0 | Manage Accounts, Help Desk & System |

## Data stores

| No. | Data store | Database tables |
|---|---|---|
| D1 | Senior Records | seniors, senior_documents, senior_status_logs, senior_account_claims, senior_archive_requests, senior_id_handoffs, senior_profile_change_requests, senior_unlock_requests |
| D2 | Accounts & Barangays | admins, barangay_admin_accounts, barangays, sitio_zones, osca_members |
| D3 | Health Records | senior_health_profiles, senior_illnesses, senior_health_updates, health_referrals (+ updates, files) |
| D4 | Service Catalog | service_classifications, service_subclasses, osca_services, osca_service_requirements, osca_service_tiers, printable_forms |
| D5 | Service Applications | service_applications, service_application_status_logs, senior_assistances, office_visits |
| D6 | Pension & Allowances | allowance_releases, allowances, social_pension_roster_*, pension_no_show_*, pension_release_report_submissions, incentive_payout_batches, senior_birthday_incentives |
| D7 | DSS Data | beneficiary_priorities, beneficiary_selection_audits, dss_assessment_history, dss_policy_approvals, dss_ranking_runs |
| D8 | Announcements & Events | announcements, events, event_barangays, event_participants, federation_broadcasts (+ recipients) |
| D9 | Messages & Notifications | conversations, chat_messages, notifications |
| D10 | Help Desk Tickets | support_tickets, support_ticket_messages |
| D11 | System Settings & Logs | system_settings, system_activity_logs, activity_summaries, senior_import_logs |

On Level 1, an entity or data store marked with **\*** is drawn again only to avoid crossing lines. It is the same entity or data store.

To open or export the file, follow the steps in `../flowcharts/README.md`.
