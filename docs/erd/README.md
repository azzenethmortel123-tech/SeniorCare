# SeniorCare ERD (Entity Relationship Diagram)

`ERD.drawio` was made from the system's actual database (updated 2026-12-23): 77 tables and 81 relationships. `SeniorCare-ERD.pdf` is the same diagram ready to print (one Letter page per sheet). Laravel's own tables (cache, jobs, sessions, migrations) are left out.

**Every sheet fits one Letter page (8.5 x 11 in, portrait).** A module with many tables uses two sheets, and the `seniors` table (90 columns) is split into part 1 and part 2 side by side.

| Sheet | Contents |
|---|---|
| ERD 1 Overview | Every table, grouped into 7 modules. Lines show the links between modules. |
| ERD 2-3 People & Accounts (1 and 2 of 2) | Seniors (with the OSCA ID Date Issued), barangays, sitio/zones, admin accounts, OSCA members, account claims, archive requests, OSCA ID handoffs, yearly validation, senior signed-in devices, data removal log |
| ERD 4 Health | Health profiles, illnesses, health updates, health referrals |
| ERD 5 Services | Service catalog (classifications, services, requirements, tiers), service applications, office visits, printable forms |
| ERD 6-7 Pension & Allowances (1 and 2 of 2) | Allowance releases, social pension roster, no-show schedules and follow-ups, incentive application batches and payout batches |
| ERD 8 Decision Support (DSS) | Beneficiary priorities, selection audits, DSS assessments, policy approvals, ranking runs |
| ERD 9 Community & Communication | Announcements, events, federation broadcasts, messages, notifications, push subscriptions, help desk tickets |
| ERD 10 System | System settings (SMTP & SMS setup, message templates, site link, helpful links), activity (audit) logs, admin signed-in devices, one-time codes (OTP), document access log, document print layouts |

## How to read it

- **PK** is the primary key, **FK** is a foreign key, **UQ** means the value is unique, and **NN** means the value is required (not null).
- Lines use crow's foot notation. The "many" end touches the table that holds the foreign key. A circle on the "one" end means the link is optional (the column can be empty).
- A **solid line** is a foreign key in the database. A **dashed line** is a link the system code relies on without a database constraint.
- A column with **&rarr; table** (for example `senior_id &rarr; seniors`) links to a table on another sheet, or one too far away on the same sheet to draw a line without crossing other tables.
- Columns ending in `_by` (created_by, reviewed_by, and so on) store the `admins.id` of the person who did the action. They are not drawn as lines, so the diagram stays readable.

To open or export the file, follow the steps in `../flowcharts/README.md`.
