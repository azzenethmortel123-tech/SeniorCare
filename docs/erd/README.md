# SeniorCare ERD (Entity Relationship Diagram)

`ERD.drawio` was made from the system's actual database: 67 tables and 73 relationships. Laravel's own tables (cache, jobs, sessions, migrations) are left out.

| Page | Contents |
|---|---|
| Overview | Every table, grouped into 7 modules. Shows the relationships between tables. |
| 1 People & Accounts | Seniors, barangays, sitio/zones, admin accounts, OSCA members, account claims, archive requests, OSCA ID handoffs |
| 2 Health | Health profiles, illnesses, health updates, health referrals |
| 3 Services | Service catalog (classifications, services, requirements, tiers), service applications, office visits, printable forms |
| 4 Pension & Allowances | Allowance releases, social pension roster, no-show schedules and follow-ups, incentives and payout batches |
| 5 Decision Support (DSS) | Beneficiary priorities, selection audits, DSS assessments, policy approvals, ranking runs |
| 6 Community & Communication | Announcements, events, federation broadcasts, messages, notifications, help desk tickets |
| 7 System | System settings, activity logs |

## How to read it

- **PK** is the primary key, **FK** is a foreign key, **UQ** means the value is unique, and **NN** means the value is required (not null).
- Lines use crow's foot notation. The "many" end touches the table that holds the foreign key. A circle on the "one" end means the link is optional (the column can be empty).
- A **solid line** is a foreign key in the database. A **dashed line** is a link the system code relies on without a database constraint.
- **Dashed tables** on a module page belong to another module. See that module's page for their columns.
- Columns ending in `_by` (created_by, reviewed_by, and so on) store the `admins.id` of the person who did the action. They are not drawn as lines, so the diagram stays readable.

To open or export the file, follow the steps in `../flowcharts/README.md`.
