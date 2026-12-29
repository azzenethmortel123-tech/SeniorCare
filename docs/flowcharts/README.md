# SeniorCare flowcharts

The flowcharts follow the format of `FINAL FLOW_SENIORCARE.drawio`: black and white, process boxes, decisions, input/display shapes, lettered off-page connectors, and X end points. They cover the final roles only.

**Every sheet fits one Letter page (8.5 x 11 in, portrait), and every menu group has its own sheet.** The sheets (pages/tabs in draw.io) are joined by off-page connectors:

- A letter (A, B, C, ...) starts a user's flow from the Main Flow.
- A numbered connector (B1, B2, ...) leads from the dashboard to one menu group. The group is on the sheet whose title shows its name, for example "Head Admin - Sheet 2 (Senior Records)".

| File | Sheets | Connector |
|---|---|---|
| `00-main-flow.drawio` | 2: start and login (with the Family Login and the Status Check), registration (R) | start |
| `A-senior.drawio` | 8: login and menu, then A1 Main (Home, My Calendar, Financial Incentives; continues as A1-2 with Services, What I Received and Announcements, and A1-3 with Discount Complaint), A2 My Health (with the Emergency Card), A3 My Account, A4 Other (Notifications, Install, Read Aloud, Family Member; continues as A4-2 with the Assistant) | A |
| `B-head-admin.drawio` | 9: login and menu, then B1 to B4 (B2 continues as B2-2, B2-3 and B2-4; B4 as B4-2) | B |
| `C-barangay-admin.drawio` | 6: login and menu, then C1 to C4 (C1 continues as C1-2) | C |
| `D-encoder.drawio` | 6: login and menu, then D1 to D5 (same groups as the Encoder sidebar) | D |
| `E-federation-president.drawio` | 5: login and menu, then E1 to E4 | E |
| `F-system-admin.drawio` | 5: login and menu, then F1 to F3 (F3 continues as F3-2) | F |
| `ALL-PAGES.drawio` | All 41 sheets above in one file | |
| `SeniorCare-Flowchart.pdf` | All 41 sheets printed on Letter paper | |

The senior **Services** item shows the whole service flow on one sheet: apply (requirements checked against the senior's documents), then the statuses the senior sees: **Pending, Requirements Completed / Partial, Ready for Claim, Claimed**. The Social Pension roster is uploaded by the **OSCA Head** (Head Admin, Roster & Release Setup): the system counts the seniors and matches them per Barangay, the total must balance (seniors x amount, for example P3,000 each per quarter), and the payout goes straight to the Federation and the Barangays. Bulk-imported records come from the OSCA database and are saved as Approved; seniors already in the system are skipped, never doubled. The registration sheet shows the strict ID check: the ID must be the chosen ID type, and the name and birthday must both match. After 3 failed tries the senior is told to register in person.

Connector **N** is the SeniorCare Assistant (chatbot) flow, shown on the senior sheets.

**Updated 2026-12-14 to match the current system:** admin login picks the role first (and the barangay for a Barangay Admin), then asks for the PIN (set on first sign-in; idle lock after 5 minutes); the lockout limit comes from Settings > Security (default 3). Registration and the senior's new phone/email use a code (OTP); forgot password sends a code by email or SMS. Every upload asks for the document/ID type first: a card ID takes front and back, a paper document takes one whole page. Applications get a tracking number and an expected completion date; Head, Barangay, Encoder and Federation have **Track Application**, and lists show urgent/overdue first. Also added: Install the App (Android APK / Add to Home Screen), push notifications on the bell, Yearly Validation, Barangay Health Follow-up and Payout Day, Document Access Log, and senior incentive labels (Claimed / In Progress / Not Eligible). The senior Home no longer has a To-Do list.

**Updated 2026-12-17:** Log In and Register open as a pop-up on the website; seniors sign in with a username **or OSCA ID**; the admin PIN is set on the first sign-in and asked only on the idle lock screen. Service Applications (Head, Barangay, Federation) list applicants in **DSS priority order** (verified IP first, then oldest, then score) with the basis, the responsible office and who has the application now; the tracking number opens its history (Track Application stays only for the Encoder). The senior Services page has two tabs (Services / My Applications). The Social Pension list is the **official LGU masterlist** (OSCA and the DSS never decide eligibility), with masterlist history, no-show reports and the representative authorization form; late claims by a representative need the relation and the signed authorization. The OSCA ID **Date Issued** is set when the ID is marked ready, given by the senior with a copy of an older card, and corrected by the Encoder or Barangay. The senior pop-up opens the health profile inside it and lets the admin pick which documents to arrange. The Encoder no longer assesses Social Pension eligibility. System Admin has Signed-in Devices.

**Updated 2026-12-19:** Financial Incentives is its own menu for every role except the System Admin: the OSCA Head opens a **batch** (age brackets and deadline), the senior or the Barangay applies, the Encoder verifies or returns, the Head submits the masterlist and sets the payout after the go signal. The **DSWD Social Pension** uses the same batches with a number of slots, the four conditions answered by the Barangay, a ranking (age, disability or serious illness, waiting time) and a waiting list; the DSWD decides. The **Barangay gives every payout**, with the same no-show steps for all; what is still unclaimed is held at the office and recorded by the Encoder. The Encoder also processes services handled by the OSCA Office. Health referrals go to the senior, who prints them. The admin PIN is asked again only on a new device or the lock screen. System Admin has Permissions and Data Privacy.

**Updated 2026-12-23:** The senior's digital OSCA ID has a **QR code**. Anyone who scans it sees only whether the ID is valid or not active; signed-in OSCA staff also see the record. On Payout Day the Barangay can **search the senior or scan the ID QR**. For an incentive batch, the OSCA Head gets a reminder before the deadline, sees a live table of applicants (filter, sort and budget total), and seniors who died or moved are flagged and left out; when the agency answers, the Head ticks the seniors it approved and sets the payout date and venue. System Admin: SMS delivery is checked every 10 minutes, and Backup has **Unused Uploads** (check and delete files that no record uses).

**Updated 2026-12-29:** The Main Flow has the **Family Login** (a family member registers with the senior's OSCA ID and birthday, the Barangay approves, then the family member signs in to the same portal without the Account Settings) and the public **Status Check** (tracking number from the slip and the senior's birthday; steps and initials only). Senior: My Calendar (with the phone calendar file), What I Received, Dadalo ako for events and payouts, saved representatives, Discount Complaint, Emergency Card, Read Aloud, and the pickup day and reminders in Services. Barangay and Encoder can **apply for a senior without an account** (with Take a photo) and print the slip; the Barangay has Family Access and Not Yet Reached; the Encoder and the Federation tick the papers received, remind the senior of missing ones, and give each ready service a pickup day and half-day. The OSCA Head and the Encoder have Discount Reports; the OSCA Head's Reports & Analysis has Budget Projection, Data Completeness, Home Visits, Not Yet Reached, Bottlenecks, Barangay Scorecard and the Performance Report. Every admin dashboard has My Profile (own birthday; from age 60, the link to their own senior account). The Encoder sheets now follow the Encoder sidebar groups.

The roles, responsibilities and step-by-step processes (who does what) are in `../SeniorCare-Roles-and-Processes.docx`.

## Print or export on Letter paper

1. Open the file in draw.io (see below). Each sheet is a tab at the bottom.
2. Choose **File > Print** (or **File > Export as > PDF**).
3. Set the paper size to **Letter**, orientation to **Portrait**, and choose **Fit: 1 page** (or zoom 100%).
4. To print every sheet, choose **All pages** (for PDF, select **All pages** under "Include").

## Open in draw.io

1. Go to https://app.diagrams.net (or use the draw.io desktop app).
2. Choose **File > Open from > Device** and pick a `.drawio` file. You can also drag the file onto the page.
3. Press **Ctrl+Shift+H** to fit the whole chart on screen.
4. To export, choose **File > Export as > PNG** (or PDF). Set Zoom to 200% for a sharp image.

## Paste instead of uploading

1. Open the `.drawio` file as text. In VS Code: right-click the file, then **Open With > Text Editor**. Press Ctrl+A, then Ctrl+C.
2. In draw.io, choose **Create New Diagram > Blank Diagram**, then **Extras > Edit Diagram**.
3. Press Ctrl+A, then Ctrl+V, then **OK**.

The ERD is in `../erd/` and the DFD is in `../dfd/`.
