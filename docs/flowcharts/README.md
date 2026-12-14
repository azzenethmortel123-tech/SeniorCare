# SeniorCare flowcharts

The flowcharts follow the format of `FINAL FLOW_SENIORCARE.drawio`: black and white, process boxes, decisions, input/display shapes, lettered off-page connectors, and X end points. They cover the final roles only.

**Every sheet fits one Letter page (8.5 x 11 in, portrait), and every menu group has its own sheet.** The sheets (pages/tabs in draw.io) are joined by off-page connectors:

- A letter (A, B, C, ...) starts a user's flow from the Main Flow.
- A numbered connector (B1, B2, ...) leads from the dashboard to one menu group. The group is on the sheet whose title shows its name, for example "Head Admin - Sheet 2 (Senior Records)".

| File | Sheets | Connector |
|---|---|---|
| `00-main-flow.drawio` | 2: start and login, registration (R) | start |
| `A-senior.drawio` | 5: login and menu, then A1 Main (Home, Services, Announcements), A2 My Health, A3 My Account, A4 Other (Notifications, Assistant) | A |
| `B-head-admin.drawio` | 6: login and menu, then B1 to B4 (B2 continues as B2-2) | B |
| `C-barangay-admin.drawio` | 5: login and menu, then C1 to C4 | C |
| `D-encoder.drawio` | 9: login and menu, then D1 to D8 | D |
| `E-federation-president.drawio` | 5: login and menu, then E1 to E4 | E |
| `F-system-admin.drawio` | 4: login and menu, then F1 to F3 | F |
| `ALL-PAGES.drawio` | All 36 sheets above in one file | |
| `SeniorCare-Flowchart.pdf` | All 36 sheets printed on Letter paper | |

The senior **Services** item shows the whole service flow on one sheet: apply (requirements checked against the senior's documents), then the statuses the senior sees: **Pending, Requirements Completed / Partial, Ready for Claim, Claimed**. The Social Pension roster is uploaded by the **OSCA Head** (Head Admin, Roster & Release Setup): the system counts the seniors and matches them per Barangay, the total must balance (seniors x amount, for example P3,000 each per quarter), and the payout goes straight to the Federation and the Barangays. Bulk-imported records come from the OSCA database and are saved as Approved; seniors already in the system are skipped, never doubled. The registration sheet shows the strict ID check: the ID must be the chosen ID type, and the name and birthday must both match. After 3 failed tries the senior is told to register in person.

Connector **N** is the SeniorCare Assistant (chatbot) flow, shown on the senior sheets.

**Updated 2026-12-14 to match the current system:** admin login picks the role first (and the barangay for a Barangay Admin), then asks for the PIN (set on first sign-in; idle lock after 5 minutes); the lockout limit comes from Settings > Security (default 3). Registration and the senior's new phone/email use a code (OTP); forgot password sends a code by email or SMS. Every upload asks for the document/ID type first: a card ID takes front and back, a paper document takes one whole page. Applications get a tracking number and an expected completion date; Head, Barangay, Encoder and Federation have **Track Application**, and lists show urgent/overdue first. Also added: Install the App (Android APK / Add to Home Screen), push notifications on the bell, Yearly Validation, Barangay Health Follow-up and Payout Day, Document Access Log, and senior incentive labels (Claimed / In Progress / Not Eligible). The senior Home no longer has a To-Do list.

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
